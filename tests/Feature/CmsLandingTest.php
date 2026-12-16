<?php

namespace Tests\Feature;

use App\Models\CmsArticle;
use App\Models\CmsCategory;
use App\Models\CmsFaq;
use App\Models\CmsFeature;
use App\Models\CmsPage;
use App\Models\CmsSetting;
use App\Models\CmsTestimonial;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\PharmacyTestHelpers;
use Tests\TestCase;

class CmsLandingTest extends TestCase
{
    use RefreshDatabase;
    use PharmacyTestHelpers;

    public function test_landing_and_public_cms_pages_render_default_content(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('Pharma POS')
            ->assertSee('Kelola apotek tanpa ribet.')
            ->assertSee('Batch &amp; FEFO', false)
            ->assertSee('Wawasan &amp; panduan apotek', false);

        $this->get('/artikel')
            ->assertOk()
            ->assertSee('Cara Menjaga Stok Obat Tetap Sesuai Prinsip FEFO');

        $this->get('/artikel/cara-menjaga-stok-obat-tetap-sesuai-prinsip-fefo')
            ->assertOk()
            ->assertSee('Prinsip FEFO');

        $this->get('/halaman/tentang-pharma-pos')
            ->assertOk()
            ->assertSee('Tentang Pharma POS');
    }

    public function test_cms_requires_login_and_permission(): void
    {
        $this->get('/app/cms')->assertRedirect('/login');

        $kasir = $this->staff('kasir');
        $this->actingAs($kasir)->get('/app/cms')->assertForbidden();

        $admin = $this->staff('admin', [], ['view-website']);
        $this->actingAs($admin)->get('/app/cms')->assertOk()->assertSee('CMS Website');
        $this->actingAs($admin)->post('/app/cms/features', [
            'icon' => 'package',
            'title' => 'Tidak boleh',
            'description' => 'Tanpa izin buat.',
        ])->assertForbidden();
    }

    public function test_cms_admin_pages_render_for_owner(): void
    {
        $owner = $this->staff('owner');

        foreach ([
            '/app/cms' => 'CMS Website',
            '/app/cms/landing' => 'Konten Landing Page',
            '/app/cms/features' => 'Fitur Landing Page',
            '/app/cms/testimonials' => 'Testimoni Landing Page',
            '/app/cms/faqs' => 'FAQ Landing Page',
            '/app/cms/categories' => 'Kategori Artikel',
            '/app/cms/articles' => 'Artikel Apotek',
            '/app/cms/articles/create' => 'Tulis Artikel Baru',
            '/app/cms/pages' => 'Halaman Statis',
            '/app/cms/pages/create' => 'Buat Halaman Statis',
        ] as $url => $needle) {
            $this->actingAs($owner)->get($url)->assertOk()->assertSee($needle);
        }

        $article = CmsArticle::firstOrFail();
        $page = CmsPage::firstOrFail();
        $this->actingAs($owner)->get('/app/cms/articles/'.$article->slug.'/edit')->assertOk()->assertSee('Ubah Artikel');
        $this->actingAs($owner)->get('/app/cms/pages/'.$page->slug.'/edit')->assertOk()->assertSee('Ubah Halaman');
    }

    public function test_owner_can_update_landing_settings(): void
    {
        $owner = $this->staff('owner');

        $this->actingAs($owner)->get('/app/cms/landing')
            ->assertOk()
            ->assertSee('Konten Landing Page');

        $this->actingAs($owner)->put('/app/cms/landing', [
            'site_name' => 'Apotek Sehat',
            'hero_title' => 'Apotek lebih tertata.',
            'hero_subtitle' => 'Kelola obat, resep, dan laporan dengan tenang.',
            'features_title' => 'Fitur Andalan Apotek',
            'contact_email' => 'halo@apoteksehat.id',
            'cta_title' => 'Mulai hari ini',
        ])->assertRedirect('/app/cms/landing');

        $this->assertDatabaseHas('cms_settings', ['key' => 'hero_title', 'value' => 'Apotek lebih tertata.']);

        $this->get('/')
            ->assertOk()
            ->assertSee('Apotek Sehat')
            ->assertSee('Apotek lebih tertata.')
            ->assertSee('Fitur Andalan Apotek');
    }

    public function test_owner_can_manage_landing_features_testimonials_faqs_and_categories(): void
    {
        $owner = $this->staff('owner');

        // Fitur
        $this->actingAs($owner)->post('/app/cms/features', [
            'icon' => 'shield-check',
            'title' => 'Audit Batch',
            'description' => 'Menelusuri batch dan kedaluwarsa.',
            'sort_order' => 3,
            'is_active' => 1,
        ])->assertRedirect('/app/cms/features');
        $feature = CmsFeature::where('title', 'Audit Batch')->firstOrFail();
        $this->assertSame('shield-check', $feature->icon);

        $this->actingAs($owner)->put("/app/cms/features/{$feature->id}", [
            'icon' => 'package',
            'title' => 'Audit Batch Diperbarui',
            'description' => 'Deskripsi baru.',
            'sort_order' => 4,
            'is_active' => 1,
        ])->assertRedirect('/app/cms/features');
        $this->assertDatabaseHas('cms_features', ['id' => $feature->id, 'title' => 'Audit Batch Diperbarui']);

        $this->get('/')->assertSee('Audit Batch Diperbarui');
        $this->actingAs($owner)->delete("/app/cms/features/{$feature->id}")->assertRedirect('/app/cms/features');
        $this->assertDatabaseMissing('cms_features', ['id' => $feature->id]);

        // Testimoni
        $this->actingAs($owner)->post('/app/cms/testimonials', [
            'name' => 'Apt. Uji',
            'role' => 'Apoteker',
            'quote' => 'Sistem mudah digunakan.',
            'rating' => 5,
            'is_active' => 1,
        ])->assertRedirect('/app/cms/testimonials');
        $testimonial = CmsTestimonial::where('name', 'Apt. Uji')->firstOrFail();
        $this->actingAs($owner)->put("/app/cms/testimonials/{$testimonial->id}", [
            'name' => 'Apt. Uji',
            'role' => 'Apoteker Penanggung Jawab',
            'quote' => 'Sistem mudah dan rapi.',
            'rating' => 4,
            'is_active' => 0,
        ])->assertRedirect('/app/cms/testimonials');
        $this->assertDatabaseHas('cms_testimonials', ['id' => $testimonial->id, 'is_active' => 0]);

        // FAQ
        $this->actingAs($owner)->post('/app/cms/faqs', [
            'question' => 'Apakah ada ekspor PDF?',
            'answer' => 'Ada, laporan dapat diekspor PDF dan Excel.',
            'is_active' => 1,
        ])->assertRedirect('/app/cms/faqs');
        $faq = CmsFaq::where('question', 'Apakah ada ekspor PDF?')->firstOrFail();
        $this->get('/')->assertSee('Apakah ada ekspor PDF?');
        $this->actingAs($owner)->delete("/app/cms/faqs/{$faq->id}")->assertRedirect('/app/cms/faqs');

        // Kategori
        $this->actingAs($owner)->post('/app/cms/categories', [
            'name' => 'Keuangan Apotek',
            'description' => 'Artikel laporan dan laba.',
        ])->assertRedirect('/app/cms/categories');
        $category = CmsCategory::where('name', 'Keuangan Apotek')->firstOrFail();
        $this->assertNotEmpty($category->slug);
        $this->actingAs($owner)->put("/app/cms/categories/{$category->id}", [
            'name' => 'Keuangan & Laporan',
            'slug' => $category->slug,
            'sort_order' => 5,
        ])->assertRedirect('/app/cms/categories');
        $this->assertDatabaseHas('cms_categories', ['id' => $category->id, 'name' => 'Keuangan & Laporan']);
    }

    public function test_owner_can_manage_articles_and_pages_with_publish_flow(): void
    {
        $owner = $this->staff('owner');

        $this->actingAs($owner)->post('/app/cms/categories', ['name' => 'Panduan Apotek'])->assertRedirect('/app/cms/categories');
        $category = CmsCategory::firstOrFail();

        // Artikel draft tidak tampil publik.
        $this->actingAs($owner)->post('/app/cms/articles', [
            'title' => 'Panduan Retur Obat',
            'category_id' => $category->id,
            'excerpt' => 'Langkah retur obat rusak.',
            'content' => '<p>Isi panduan retur.</p><script>alert("x")</script>',
            'status' => 'draft',
        ])->assertRedirect('/app/cms/articles');

        $article = CmsArticle::where('title', 'Panduan Retur Obat')->firstOrFail();
        $this->assertSame('draft', $article->status);
        $this->assertStringNotContainsString('<script', (string) $article->content);
        $this->get('/artikel/'.$article->slug)->assertNotFound();

        // Terbitkan artikel.
        $this->actingAs($owner)->put('/app/cms/articles/'.$article->slug, [
            'title' => 'Panduan Retur Obat',
            'slug' => $article->slug,
            'category_id' => $category->id,
            'excerpt' => 'Langkah retur obat rusak.',
            'content' => '<p>Isi panduan retur.</p>',
            'status' => 'published',
        ])->assertRedirect('/app/cms/articles');

        $this->assertSame('published', $article->fresh()->status);
        $this->get('/artikel/'.$article->slug)->assertOk()->assertSee('Panduan Retur Obat');
        $this->get('/')->assertSee('Panduan Retur Obat');
        $this->get('/artikel')->assertSee('Panduan Retur Obat');

        // Halaman statis draft -> terbit.
        $this->actingAs($owner)->post('/app/cms/pages', [
            'title' => 'Panduan Pasien',
            'content' => '<p>Informasi untuk pasien.</p>',
            'status' => 'draft',
        ])->assertRedirect('/app/cms/pages');
        $page = CmsPage::where('title', 'Panduan Pasien')->firstOrFail();
        $this->get('/halaman/'.$page->slug)->assertNotFound();

        $this->actingAs($owner)->put('/app/cms/pages/'.$page->slug, [
            'title' => 'Panduan Pasien',
            'slug' => $page->slug,
            'content' => '<p>Informasi untuk pasien.</p>',
            'status' => 'published',
        ])->assertRedirect('/app/cms/pages');
        $this->get('/halaman/'.$page->slug)->assertOk()->assertSee('Informasi untuk pasien', false);
        $this->get('/')->assertSee('Panduan Pasien');

        // Hapus artikel (soft delete).
        $this->actingAs($owner)->delete('/app/cms/articles/'.$article->slug)->assertRedirect('/app/cms/articles');
        $this->assertSoftDeleted('cms_articles', ['id' => $article->id]);
        $this->get('/artikel/'.$article->slug)->assertNotFound();
    }
}
