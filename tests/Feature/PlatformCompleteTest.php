<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\CmsArticle;
use App\Models\CmsBanner;
use App\Models\CmsCampaign;
use App\Models\CmsCategory;
use App\Models\CmsLead;
use App\Models\CmsMedia;
use App\Models\CmsMenu;
use App\Models\Customer;
use App\Models\Expense;
use App\Models\Order;
use App\Models\PaymentMethod;
use App\Models\PharmacyStockOpname;
use App\Models\PosHeldCart;
use App\Models\PosShift;
use App\Models\Product;
use App\Models\ProductBatch;
use App\Models\PurchaseOrder;
use App\Models\Supplier;
use App\Models\SupplierPayable;
use App\Services\CheckoutService;
use App\Services\JournalService;
use App\Scopes\OutletScope;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\PharmacyTestHelpers;
use Tests\TestCase;

class PlatformCompleteTest extends TestCase
{
    use RefreshDatabase;
    use PharmacyTestHelpers;

    public function test_cms_media_menu_banner_campaign_lead_sitemap_feed_and_revisions(): void
    {
        Storage::fake('public');
        $owner = $this->staff('owner');

        // Media library
        $file = UploadedFile::fake()->image('hero-apotek.jpg', 1200, 630);
        $this->actingAs($owner)->post('/app/cms/media', [
            'file' => $file, 'alt' => 'Hero apotek', 'folder' => 'artikel',
        ])->assertRedirect();
        $media = CmsMedia::firstOrFail();
        $this->assertSame('hero-apotek.jpg', $media->filename);
        Storage::disk('public')->assertExists($media->path);
        $this->actingAs($owner)->get('/app/cms/media')->assertOk()->assertSee('Media Library');

        // Menu builder
        $menu = CmsMenu::where('location', 'header')->firstOrFail();
        $this->actingAs($owner)->post('/app/cms/menus/items', [
            'menu_id' => $menu->id, 'label' => 'Campaign', 'url' => '/campaign/cek-sehat',
            'target' => '_self', 'sort_order' => 9, 'is_active' => 1,
        ])->assertRedirect();
        $this->assertDatabaseHas('cms_menu_items', ['label' => 'Campaign', 'url' => '/campaign/cek-sehat']);

        // Banner aktif + expired
        $this->actingAs($owner)->post('/app/cms/banners', [
            'title' => 'Buka Layanan Cek Gula Darah', 'subtitle' => 'Setiap Sabtu',
            'position' => 'announcement', 'is_active' => 1, 'sort_order' => 1,
        ])->assertRedirect('/app/cms/banners');
        $banner = CmsBanner::where('title', 'Buka Layanan Cek Gula Darah')->firstOrFail();
        $this->actingAs($owner)->post('/app/cms/banners', [
            'title' => 'Banner Kedaluwarsa', 'position' => 'announcement', 'is_active' => 1,
            'starts_at' => now()->subDays(3)->toDateTimeString(), 'ends_at' => now()->subDay()->toDateTimeString(),
        ])->assertRedirect();
        $this->get('/')->assertOk()->assertSee('Buka Layanan Cek Gula Darah')->assertDontSee('Banner Kedaluwarsa');

        // Campaign + lead
        $this->actingAs($owner)->post('/app/cms/campaigns', [
            'title' => 'Cek Gula Darah Gratis', 'subtitle' => 'Program layanan apotek',
            'content' => '<p>Daftar sekarang.</p>', 'is_active' => 1,
        ])->assertRedirect('/app/cms/campaigns');
        $campaign = CmsCampaign::where('title', 'Cek Gula Darah Gratis')->firstOrFail();
        $this->get('/campaign/'.$campaign->slug)->assertOk()->assertSee('Cek Gula Darah Gratis');
        $this->post('/kontak', [
            'campaign_id' => $campaign->id, 'name' => 'Budi', 'phone' => '081234', 'message' => 'Saya ingin daftar.',
        ])->assertRedirect('/campaign/'.$campaign->slug);
        $lead = CmsLead::firstOrFail();
        $this->assertSame('campaign', $lead->source);
        $this->actingAs($owner)->get('/app/cms/leads')->assertOk()->assertSee('Budi');
        $this->actingAs($owner)->put('/app/cms/leads/'.$lead->id, ['status' => 'contacted', 'admin_notes' => 'Sudah dihubungi'])->assertRedirect();
        $this->assertSame('contacted', $lead->fresh()->status);

        // Revisi + preview + restore artikel
        $article = CmsArticle::firstOrFail();
        $this->actingAs($owner)->get('/app/cms/articles/'.$article->slug.'/preview')->assertOk()->assertSee('Mode pratinjau CMS');
        $oldContent = $article->content;
        $this->actingAs($owner)->put('/app/cms/articles/'.$article->slug, [
            'title' => $article->title, 'slug' => $article->slug, 'content' => '<p>Konten versi baru.</p>',
            'status' => 'published', 'excerpt' => 'Baru',
        ])->assertRedirect('/app/cms/articles');
        $article->refresh();
        $this->assertSame('<p>Konten versi baru.</p>', $article->content);
        $rev = $article->revisions()->where('action', 'before_update')->latest('id')->firstOrFail();
        $this->actingAs($owner)->post('/app/cms/articles/'.$article->slug.'/revisions/'.$rev->id.'/restore')->assertRedirect();
        $this->assertSame($oldContent, $article->fresh()->content);
        $this->actingAs($owner)->get('/app/cms/articles/'.$article->slug.'/edit')->assertOk()->assertSee('Riwayat revisi');

        // Sitemap & feed + landing metadata
        $this->get('/sitemap.xml')->assertOk()->assertSee('/campaign/'.$campaign->slug, false);
        $this->get('/feed.xml')->assertOk()->assertSee('<rss', false);
        $this->get('/')->assertOk()->assertSee('application/ld+json', false);
    }

    public function test_pos_full_checkout_split_payment_hold_shift_void_and_offline_sw(): void
    {
        $outlet = $this->outlet('POSF', 'Apotek POS Full');
        $owner = $this->owner();
        auth('web')->login($owner);
        $medicine = $this->medicine(['outlet_id' => $outlet->id, 'selling_price' => 15000, 'cost_price' => 10000]);
        $batch = $this->receive($medicine, 10, 'POS-LOT', today()->addMonths(6)->toDateString(), 10000);
        $cash = $this->paymentMethod();
        $qris = PaymentMethod::firstOrCreate(['code' => 'QRIS'], ['name' => 'QRIS', 'active' => true]);
        $customer = Customer::create(['name' => 'Pasien POS', 'phone' => '0812', 'active' => true]);

        $this->actingAs($owner)->get('/pos?outlet_id='.$outlet->id)->assertOk()->assertSee('POS Apotek');
        $this->actingAs($owner)->getJson('/pos/products?outlet_id='.$outlet->id)->assertOk()->assertJsonPath('data.0.id', $medicine->id);
        $this->actingAs($owner)->getJson('/pos/barcode/'.$medicine->barcode.'?outlet_id='.$outlet->id)->assertOk()->assertJsonPath('data.name', $medicine->name);

        // Shift buka
        $this->actingAs($owner)->post('/pos/shifts/open', ['outlet_id' => $outlet->id, 'opening_cash' => 100000])->assertRedirect();
        $shift = PosShift::where('status', 'open')->firstOrFail();
        $this->assertSame('open', $shift->status);

        // Hold cart
        $this->actingAs($owner)->postJson('/pos/holds', [
            'outlet_id' => $outlet->id, 'label' => 'Pasien menunggu',
            'payload' => ['cart' => [['product_id' => $medicine->id, 'qty' => 1, 'price' => 15000, 'name' => $medicine->name, 'max' => 10, 'discount_percent' => 0]]],
        ])->assertCreated();
        $hold = PosHeldCart::firstOrFail();
        $this->actingAs($owner)->getJson('/pos/holds?outlet_id='.$outlet->id)->assertOk()->assertJsonPath('data.0.id', $hold->id);
        $this->actingAs($owner)->deleteJson('/pos/holds/'.$hold->id)->assertOk();
        $this->assertDatabaseMissing('pos_held_carts', ['id' => $hold->id]);

        // Checkout split payment + idempotensi client_uuid
        $payload = [
            'outlet_id' => $outlet->id, 'customer_id' => $customer->id,
            'client_uuid' => 'pos-uuid-001', 'use_tax' => 0,
            'items' => [['product_id' => $medicine->id, 'quantity' => 2, 'discount_percent' => 0]],
            'payments' => [
                ['payment_method_id' => $cash->id, 'amount' => 10000],
                ['payment_method_id' => $qris->id, 'amount' => 20000],
            ],
        ];
        $res = $this->actingAs($owner)->postJson('/pos/checkout', $payload)->assertCreated();
        $orderId = $res->json('data.id');
        $order = Order::withoutGlobalScope(OutletScope::class)->with('payments')->findOrFail($orderId);
        $this->assertCount(2, $order->payments);
        $this->assertEquals(30000, (float) $order->total_amount);
        $this->assertSame(8, (int) $medicine->fresh()->current_stock);
        $this->assertEquals(8, (float) $batch->fresh()->quantity_available);

        // Retry idempotent tidak potong stok dua kali
        $retry = $this->actingAs($owner)->postJson('/pos/checkout', $payload)->assertCreated();
        $this->assertSame($orderId, $retry->json('data.id'));
        $this->assertSame(1, Order::withoutGlobalScope(OutletScope::class)->where('client_uuid', 'pos-uuid-001')->count());
        $this->assertSame(8, (int) $medicine->fresh()->current_stock);

        // Tutup shift: kas awal 100.000 + cash 10.000 = 110.000
        $this->actingAs($owner)->post('/pos/shifts/'.$shift->id.'/close', ['closing_cash' => 110000])->assertRedirect();
        $shift->refresh();
        $this->assertSame('closed', $shift->status);
        $this->assertEquals(110000, (float) $shift->expected_cash);
        $this->assertEquals(0, (float) $shift->difference);

        // Display pelanggan
        $this->actingAs($owner)->get('/pos/display?outlet_id='.$outlet->id)->assertOk()->assertSee($order->order_number);

        // Void memulihkan stok
        $this->actingAs($owner)->post('/pos/orders/'.$order->id.'/void')->assertRedirect();
        $this->assertSame('cancelled', $order->fresh()->order_status);
        $this->assertSame(10, (int) $medicine->fresh()->current_stock);

        // Service worker offline cache versi baru
        $sw = file_get_contents(public_path('sw.js'));
        $this->assertStringContainsString('pos-apotek-v8', $sw);
        $this->assertStringContainsString("'/pos'", $sw);
    }

    public function test_stock_opname_expense_accounts_journals_and_payable_flow(): void
    {
        JournalService::seedDefaultCOA();
        $outlet = $this->outlet('OPS', 'Apotek Operasional');
        $owner = $this->owner();
        auth('web')->login($owner);
        $medicine = $this->medicine(['outlet_id' => $outlet->id]);
        $batch = $this->receive($medicine, 10, 'OPN-LOT', today()->addMonths(5)->toDateString(), 8000);

        // Stock opname draft -> update -> approve
        $this->actingAs($owner)->post('/app/pharmacy/stock-opnames', ['outlet_id' => $outlet->id, 'notes' => 'Opname uji'])->assertRedirect();
        $opname = PharmacyStockOpname::with('items')->firstOrFail();
        $item = $opname->items->firstOrFail();
        $this->actingAs($owner)->put('/app/pharmacy/stock-opnames/'.$opname->id, [
            'items' => [$item->id => ['actual_qty' => 7, 'notes' => '2 rusak, 1 selisih']],
        ])->assertRedirect();
        $this->assertEquals(-3, (float) $item->fresh()->difference);
        $this->actingAs($owner)->post('/app/pharmacy/stock-opnames/'.$opname->id.'/approve')->assertRedirect();
        $this->assertSame('approved', $opname->fresh()->status);
        $this->assertEquals(7, (float) $batch->fresh()->quantity_available);
        $this->assertSame(7, (int) $medicine->fresh()->current_stock);

        // Pengeluaran + jurnal otomatis
        $this->actingAs($owner)->post('/app/pharmacy/expenses', [
            'outlet_id' => $outlet->id, 'category' => 'listrik', 'amount' => 250000,
            'description' => 'Tagihan listrik', 'expense_date' => now()->toDateString(),
        ])->assertRedirect();
        $this->assertDatabaseHas('expenses', ['outlet_id' => $outlet->id, 'amount' => 250000]);
        $this->assertGreaterThan(0, Expense::count());
        $this->actingAs($owner)->get('/app/pharmacy/expenses?outlet_id='.$outlet->id)->assertOk()->assertSee('Tagihan listrik');
        $this->actingAs($owner)->get('/app/pharmacy/accounts')->assertOk();
        $this->actingAs($owner)->get('/app/pharmacy/journals')->assertOk();
        $this->assertGreaterThan(0, Account::count());

        // Hutang supplier + bayar
        $supplier = Supplier::create(['name' => 'PT Obat Sehat', 'active' => true]);
        $po = PurchaseOrder::create([
            'po_number' => PurchaseOrder::generateNumber(), 'supplier_id' => $supplier->id,
            'outlet_id' => $outlet->id, 'user_id' => $owner->id, 'total_amount' => 500000, 'status' => 'received',
        ]);
        $payable = SupplierPayable::create([
            'supplier_id' => $supplier->id, 'purchase_order_id' => $po->id,
            'invoice_number' => 'INV-001', 'total_amount' => 500000, 'paid_amount' => 0, 'status' => 'unpaid',
        ]);
        $this->actingAs($owner)->get('/app/pharmacy/payables')->assertOk()->assertSee('PT Obat Sehat');
        $this->actingAs($owner)->post('/app/pharmacy/payables/'.$payable->id.'/pay', ['amount' => 200000, 'reference_number' => 'TRF-1'])->assertRedirect();
        $this->assertEquals(200000, (float) $payable->fresh()->paid_amount);
        $this->assertSame('partial', $payable->fresh()->status);
        $this->actingAs($owner)->post('/app/pharmacy/payables/'.$payable->id.'/pay', ['amount' => 300000])->assertRedirect();
        $this->assertSame('paid', $payable->fresh()->status);

        // Pasien: field baru + halaman detail
        $this->actingAs($owner)->post('/app/store/customer', [
            'name' => 'Pasien Sehat', 'phone' => '08123', 'gender' => 'P', 'allergies' => 'Penisilin',
        ])->assertRedirect();
        $customer = Customer::where('name', 'Pasien Sehat')->firstOrFail();
        $this->assertNotEmpty($customer->patient_code);
        $this->assertSame('Penisilin', $customer->allergies);
        $this->actingAs($owner)->get('/app/customer-details?id='.$customer->id)->assertOk()->assertSee('Profil Pasien');
    }

    public function test_branch_local_seo_and_headless_cms_pos_api(): void
    {
        $outlet = $this->outlet('BR', 'Apotek Cabang Timur');
        $outlet->update(['slug' => 'cabang-timur', 'address' => 'Jl. Timur 1', 'opening_hours' => '08.00-21.00']);
        $owner = $this->owner();
        $this->get('/apotek/cabang-timur')->assertOk()->assertSee('Apotek Cabang Timur')->assertSee('08.00-21.00');
        $this->get('/sitemap.xml')->assertOk()->assertSee('/apotek/cabang-timur', false);

        $article = CmsArticle::firstOrFail();
        $page = \App\Models\CmsPage::firstOrFail();
        $campaign = CmsCampaign::create(['title' => 'Vaksin Influenza', 'subtitle' => 'Layanan vaksin', 'is_active' => true]);
        $this->getJson('/api/v1/cms/landing')->assertOk()->assertJsonStructure(['data' => ['settings', 'features', 'campaigns', 'branches']]);
        $this->getJson('/api/v1/cms/articles')->assertOk()->assertJsonPath('data.0.slug', CmsArticle::published()->latest('published_at')->first()->slug);
        $this->getJson('/api/v1/cms/articles/'.$article->slug)->assertOk()->assertJsonPath('data.slug', $article->slug);
        $this->getJson('/api/v1/cms/pages/'.$page->slug)->assertOk()->assertJsonPath('data.slug', $page->slug);
        $this->getJson('/api/v1/cms/campaigns/'.$campaign->slug)->assertOk()->assertJsonPath('data.title', 'Vaksin Influenza');
        $this->getJson('/api/v1/cms/branches/cabang-timur')->assertOk()->assertJsonPath('data.name', 'Apotek Cabang Timur');
        $this->getJson('/api/v1/cms/menus')->assertOk()->assertJsonStructure(['data' => ['header', 'footer']]);

        // API POS: catalog, holds, shift
        $medicine = $this->medicine(['outlet_id' => $outlet->id]);
        auth('web')->login($owner);
        $this->receive($medicine, 5, 'APILOT', today()->addMonths(4)->toDateString(), 5000);
        $this->actingAs($owner, 'api')->getJson('/api/v1/pos/catalog?outlet_id='.$outlet->id)->assertOk()->assertJsonPath('data.products.0.id', $medicine->id);
        $this->actingAs($owner, 'api')->postJson('/api/v1/pos/holds', ['outlet_id' => $outlet->id, 'label' => 'API Hold', 'payload' => ['cart' => []]])->assertCreated();
        $this->actingAs($owner, 'api')->getJson('/api/v1/pos/holds?outlet_id='.$outlet->id)->assertOk()->assertJsonPath('data.0.label', 'API Hold');
        $this->actingAs($owner, 'api')->postJson('/api/v1/pos/shifts/open', ['outlet_id' => $outlet->id, 'opening_cash' => 50000])->assertCreated();
        $this->actingAs($owner, 'api')->getJson('/api/v1/pos/shifts/current?outlet_id='.$outlet->id)->assertOk()->assertJsonPath('data.status', 'open');
    }
}
