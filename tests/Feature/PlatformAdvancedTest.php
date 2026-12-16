<?php

namespace Tests\Feature;

use App\Models\CmsArticle;
use App\Models\CmsCampaign;
use App\Models\CmsMedia;
use App\Models\CmsPage;
use App\Models\CmsPageView;
use App\Models\Customer;
use App\Models\Outlet;
use App\Models\PatientDeposit;
use App\Models\PosShift;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\PharmacyTestHelpers;
use Tests\TestCase;

class PlatformAdvancedTest extends TestCase
{
    use RefreshDatabase;
    use PharmacyTestHelpers;

    public function test_article_and_page_review_workflow_preview_and_publication(): void
    {
        $owner = $this->staff('owner');

        // Artikel draft -> review -> published -> reject flow
        $this->actingAs($owner)->post('/app/cms/articles', [
            'title' => 'Artikel Workflow Review',
            'excerpt' => 'Ringkasan',
            'content' => '<p>Konten workflow.</p>',
            'status' => 'draft',
        ])->assertRedirect('/app/cms/articles');
        $article = CmsArticle::where('title', 'Artikel Workflow Review')->firstOrFail();
        $this->get('/artikel/'.$article->slug)->assertNotFound();

        $this->actingAs($owner)->post('/app/cms/articles/'.$article->slug.'/submit')->assertRedirect();
        $article->refresh();
        $this->assertSame('review', $article->status);
        $this->assertNotNull($article->submitted_at);
        $this->get('/artikel/'.$article->slug)->assertNotFound();
        $this->actingAs($owner)->get('/app/cms/articles/'.$article->slug.'/preview')->assertOk()->assertSee('Artikel Workflow Review');

        $this->actingAs($owner)->post('/app/cms/articles/'.$article->slug.'/approve', ['review_note' => 'Sesuai panduan'])->assertRedirect();
        $article->refresh();
        $this->assertSame('published', $article->status);
        $this->assertSame($owner->id, $article->reviewed_by);
        $this->assertNotNull($article->reviewed_at);
        $this->get('/artikel/'.$article->slug)->assertOk()->assertSee('Artikel Workflow Review');

        // Artikel kedua: submit -> reject
        $this->actingAs($owner)->post('/app/cms/articles', [
            'title' => 'Artikel Akan Ditolak', 'content' => '<p>Isi.</p>', 'status' => 'draft',
        ])->assertRedirect();
        $second = CmsArticle::where('title', 'Artikel Akan Ditolak')->firstOrFail();
        $this->actingAs($owner)->post('/app/cms/articles/'.$second->slug.'/submit')->assertRedirect();
        $this->actingAs($owner)->post('/app/cms/articles/'.$second->slug.'/reject', ['review_note' => 'Perlu sumber referensi'])->assertRedirect();
        $second->refresh();
        $this->assertSame('draft', $second->status);
        $this->assertSame('Perlu sumber referensi', $second->review_note);
        $this->assertTrue($second->revisions()->where('action', 'rejected')->exists());

        // Halaman juga punya workflow review
        $this->actingAs($owner)->post('/app/cms/pages', [
            'title' => 'Halaman Review', 'content' => '<p>Konten halaman.</p>', 'status' => 'draft',
        ])->assertRedirect('/app/cms/pages');
        $page = CmsPage::where('title', 'Halaman Review')->firstOrFail();
        $this->actingAs($owner)->post('/app/cms/pages/'.$page->slug.'/submit')->assertRedirect();
        $this->assertSame('review', $page->fresh()->status);
        $this->assertNull(\App\Models\CmsPage::published()->where('id', $page->id)->first());
        $this->actingAs($owner)->post('/app/cms/pages/'.$page->slug.'/approve')->assertRedirect();
        $this->assertSame('published', $page->fresh()->status);
        $this->get('/halaman/'.$page->slug)->assertOk();
        $this->actingAs($owner)->get('/app/cms/analytics')->assertOk()->assertSee('Analytics Landing');
    }

    public function test_media_upload_generates_webp_and_thumbnail(): void
    {
        Storage::fake('public');
        $owner = $this->staff('owner');
        $file = UploadedFile::fake()->image('produk-apotek.jpg', 1200, 800);

        $this->actingAs($owner)->post('/app/cms/media', ['file' => $file, 'alt' => 'Obat', 'folder' => 'produk'])->assertRedirect();
        $media = CmsMedia::firstOrFail();
        Storage::disk('public')->assertExists($media->path);
        if (function_exists('imagewebp')) {
            $this->assertNotEmpty($media->webp_path);
            Storage::disk('public')->assertExists($media->webp_path);
            $this->assertNotEmpty($media->thumb_path);
            Storage::disk('public')->assertExists($media->thumb_path);
            $this->assertStringContainsString('.webp', $media->webp_url);
            $this->assertStringContainsString('thumb-', $media->thumb_path);
        }

        $this->actingAs($owner)->delete('/app/cms/media/'.$media->id)->assertRedirect();
        $this->assertNull(CmsMedia::find($media->id));
    }

    public function test_public_page_views_are_recorded_and_analytics_dashboard_renders(): void
    {
        $owner = $this->staff('owner');
        $outlet = $this->outlet('ANA', 'Apotek Analytics');
        $outlet->update(['slug' => 'analytics-outlet']);
        $article = CmsArticle::published()->firstOrFail();
        $page = CmsPage::published()->firstOrFail();
        $campaign = CmsCampaign::create(['title' => 'Campaign Analytics', 'is_active' => true]);

        $this->get('/')->assertOk();
        $this->get('/')->assertOk();
        $this->get('/artikel')->assertOk();
        $this->get('/artikel/'.$article->slug)->assertOk();
        $this->get('/halaman/'.$page->slug)->assertOk();
        $this->get('/campaign/'.$campaign->slug)->assertOk();
        $this->get('/apotek/analytics-outlet')->assertOk();

        $this->assertGreaterThanOrEqual(7, CmsPageView::count());
        $this->assertDatabaseHas('cms_page_views', ['article_id' => $article->id]);
        $this->assertDatabaseHas('cms_page_views', ['page_id' => $page->id]);
        $this->assertDatabaseHas('cms_page_views', ['campaign_id' => $campaign->id]);
        $this->assertDatabaseHas('cms_page_views', ['outlet_id' => $outlet->id]);

        $this->actingAs($owner)->get('/app/cms/analytics')
            ->assertOk()
            ->assertSee('Analytics Landing')
            ->assertSee('Halaman terpopuler')
            ->assertSee('/artikel');
    }

    public function test_patient_deposit_topup_use_and_insufficient_balance(): void
    {
        $outlet = $this->outlet('DEP', 'Apotek Deposit');
        $owner = $this->staff('owner');
        $customer = Customer::create(['name' => 'Pasien Deposit', 'phone' => '0812', 'active' => true, 'deposit_balance' => 0]);

        $this->actingAs($owner)->get('/app/pharmacy/patient-deposits?outlet_id='.$outlet->id)->assertOk()->assertSee('Deposit Pasien');

        $this->actingAs($owner)->post('/app/pharmacy/patient-deposits', [
            'customer_id' => $customer->id, 'outlet_id' => $outlet->id, 'type' => 'topup',
            'amount' => 100000, 'reference_number' => 'TUNAI-1', 'notes' => 'Top up awal',
        ])->assertRedirect('/app/pharmacy/patient-deposits?outlet_id='.$outlet->id);

        $this->assertEquals(100000, (float) $customer->fresh()->deposit_balance);
        $this->assertDatabaseHas('patient_deposits', ['customer_id' => $customer->id, 'type' => 'topup', 'balance_after' => 100000]);

        $this->actingAs($owner)->post('/app/pharmacy/patient-deposits', [
            'customer_id' => $customer->id, 'outlet_id' => $outlet->id, 'type' => 'use', 'amount' => 40000,
        ])->assertRedirect();
        $this->assertEquals(60000, (float) $customer->fresh()->deposit_balance);
        $this->assertSame(2, PatientDeposit::count());
        $this->assertDatabaseHas('patient_deposits', ['customer_id' => $customer->id, 'type' => 'use', 'amount' => -40000, 'balance_after' => 60000]);

        // Melebihi saldo harus 422/redirect error dan saldo tidak berubah.
        $this->actingAs($owner)->post('/app/pharmacy/patient-deposits', [
            'customer_id' => $customer->id, 'outlet_id' => $outlet->id, 'type' => 'use', 'amount' => 70000,
        ])->assertSessionHasErrors('amount');
        $this->assertEquals(60000, (float) $customer->fresh()->deposit_balance);
        $this->assertSame(2, PatientDeposit::count());

        $this->actingAs($owner)->get('/app/customer-details?id='.$customer->id)->assertOk()->assertSee('Profil Pasien');
    }
}
