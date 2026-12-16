<?php

namespace Tests\Feature;

use App\Models\CmsArticle;
use App\Models\CmsExperiment;
use App\Models\CmsFeature;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\Concerns\PharmacyTestHelpers;
use Tests\TestCase;

class PlatformEnterpriseTest extends TestCase
{
    use RefreshDatabase;
    use PharmacyTestHelpers;

    public function test_approval_requires_approve_website_permission(): void
    {
        $editor = $this->staff('editor', [], ['view-website', 'create-website', 'edit-website']);
        $this->actingAs($editor)->post('/app/cms/articles', [
            'title' => 'Artikel Perlu Approval',
            'content' => '<p>Konten.</p>',
            'status' => 'draft',
        ])->assertRedirect('/app/cms/articles');
        $article = CmsArticle::where('title', 'Artikel Perlu Approval')->firstOrFail();

        $this->actingAs($editor)->post('/app/cms/articles/'.$article->slug.'/submit')->assertRedirect();
        $this->assertSame('review', $article->fresh()->status);

        // Editor tanpa approve-website tidak boleh menyetujui/menolak.
        $this->actingAs($editor)->post('/app/cms/articles/'.$article->slug.'/approve')->assertForbidden();
        $this->actingAs($editor)->post('/app/cms/articles/'.$article->slug.'/reject', ['review_note' => 'x'])->assertForbidden();
        $this->assertSame('review', $article->fresh()->status);

        // Owner (superadmin) dapat menyetujui.
        $owner = $this->staff('owner');
        $this->actingAs($owner)->post('/app/cms/articles/'.$article->slug.'/approve', ['review_note' => 'OK'])->assertRedirect();
        $this->assertSame('published', $article->fresh()->status);

        // Permission approve-website ada dan terpasang ke role manager (bila ada).
        $this->assertDatabaseHas('permissions', ['slug' => 'approve-website', 'group' => 'website']);
    }

    public function test_cms_export_and_import_backup_restores_content(): void
    {
        $owner = $this->staff('owner');
        $this->actingAs($owner)->post('/app/cms/features', [
            'icon' => 'package', 'title' => 'Fitur Backup Uji', 'description' => 'Akan dibackup lalu dipulihkan.', 'sort_order' => 7, 'is_active' => 1,
        ])->assertRedirect('/app/cms/features');
        $this->assertDatabaseHas('cms_features', ['title' => 'Fitur Backup Uji']);

        $export = $this->actingAs($owner)->get('/app/cms/export');
        $export->assertOk();
        $json = $export->getContent();
        $data = json_decode($json, true);
        $this->assertSame('pharma-cms-backup', $data['format']);
        $this->assertNotEmpty($data['features']);
        $this->assertArrayHasKey('settings', $data);

        // Hapus lalu import kembali.
        CmsFeature::where('title', 'Fitur Backup Uji')->delete();
        $this->assertDatabaseMissing('cms_features', ['title' => 'Fitur Backup Uji']);

        $upload = UploadedFile::fake()->createWithContent('cms-backup.json', $json);
        $this->actingAs($owner)->post('/app/cms/import', ['file' => $upload])->assertRedirect('/app/cms');
        $this->assertDatabaseHas('cms_features', ['title' => 'Fitur Backup Uji']);

        // File tidak valid ditolak.
        $bad = UploadedFile::fake()->createWithContent('bad.json', '{"format":"salah"}');
        $this->actingAs($owner)->post('/app/cms/import', ['file' => $bad])->assertSessionHasErrors('file');
    }

    public function test_ab_experiment_variant_impression_and_click_tracking(): void
    {
        $owner = $this->staff('owner');
        $this->actingAs($owner)->post('/app/cms/experiments', [
            'name' => 'Hero Test', 'variant_a' => 'Judul Varian A Apotek', 'variant_b' => 'Judul Varian B Apotek',
            'setting_key' => 'hero_title', 'is_active' => 1,
        ])->assertRedirect('/app/cms/experiments');
        $exp = CmsExperiment::where('name', 'Hero Test')->firstOrFail();
        $this->assertNotEmpty($exp->key);

        $this->actingAs($owner)->get('/app/cms/experiments')->assertOk()->assertSee('A/B Testing Landing');

        $this->withCookie('ab_'.$exp->key, 'a')->get('/')->assertOk()->assertSee('Judul Varian A Apotek');
        $exp->refresh();
        $this->assertSame(1, (int) $exp->impressions_a);
        $this->assertSame(0, (int) $exp->impressions_b);

        $this->withCookie('ab_'.$exp->key, 'b')->get('/')->assertOk()->assertSee('Judul Varian B Apotek');
        $exp->refresh();
        $this->assertSame(1, (int) $exp->impressions_b);

        $this->get('/ab/click/'.$exp->key.'/b?next=/login')->assertRedirect('/login');
        $exp->refresh();
        $this->assertSame(1, (int) $exp->clicks_b);
        $this->assertSame(0, (int) $exp->clicks_a);

        // Open redirect dicegah.
        $this->get('/ab/click/'.$exp->key.'/a?next=//evil.example')->assertRedirect('/');
        $this->assertSame(1, (int) $exp->fresh()->clicks_a);
    }
}
