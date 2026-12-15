<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="color-scheme" content="light">
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <link rel="manifest" href="{{ asset('manifest.json') }}">
    <link rel="apple-touch-icon" href="{{ asset('pwa/apple-touch-icon.png') }}">
    <meta name="theme-color" content="{{ \App\Services\BrandService::color('primary_color') }}">
    <meta name="apple-mobile-web-app-capable" content="yes">
    @php
        $appName = \App\Models\SystemSetting::getAppName();
        $heroHeadline = \App\Models\SystemSetting::getValue('hero_headline', 'Solusi Kasir Modern untuk Toko Retail Anda');
        $heroSub = \App\Models\SystemSetting::getValue('hero_subheadline', 'Kelola produk, transaksi penjualan, inventori, pelanggan, dan laporan - semua dalam satu dashboard. Dukung multi-outlet, scan barcode, dan program loyalitas.');
        $wa = \App\Models\SystemSetting::getValue('whatsapp_number', '6281296052010');
        $logoUrl = \App\Models\SystemSetting::getLogoUrl();
        $brandColor = \App\Services\BrandService::color('primary_color');
        // Konten landing (Website & Brand → Pengaturan Website → Konten Landing).
        $landingBadge = \App\Models\SystemSetting::getValue('landing_hero_badge', 'POS Retail — Mudah • Cepat • Terpercaya');
        $landingTitle = \App\Models\SystemSetting::getValue('landing_hero_title', 'Kelola Toko Lebih Mudah,<br><span class="text-[#2563eb]">Lebih Cepat, Lebih Untung!</span>');
        $landingSubtitle = \App\Models\SystemSetting::getValue('landing_hero_subtitle', $heroSub);
        $landingCta1Label = \App\Models\SystemSetting::getValue('landing_cta_primary_label', 'Jelajahi Fitur');
        $landingCta1Url = \App\Models\SystemSetting::getValue('landing_cta_primary_url', '#fitur');
        $landingCta2Label = \App\Models\SystemSetting::getValue('landing_cta_secondary_label', 'Hubungi Kami');
        $landingCta2Url = \App\Models\SystemSetting::getValue('landing_cta_secondary_url', 'https://wa.me/' . $wa);
        $landingHeroImage = \App\Models\SystemSetting::getValue('landing_hero_image', '');
        $landingTagline = \App\Models\SystemSetting::getValue('landing_tagline', 'Satu Sistem Semua Kebutuhan Retail Anda!');
        $showStats = \App\Models\SystemSetting::getBool('landing_show_stats', true);
        $showTestimonials = \App\Models\SystemSetting::getBool('landing_show_testimonials', true);
        $showPress = \App\Models\SystemSetting::getBool('landing_show_press', true);
        $showFaq = \App\Models\SystemSetting::getBool('landing_show_faq', true);
        $showPricing = \App\Models\SystemSetting::getBool('landing_show_pricing', true);
        $stat1 = (int) \App\Models\SystemSetting::getValue('landing_stat_1', '5000');
        $stat2 = (int) \App\Models\SystemSetting::getValue('landing_stat_2', '100');
        $stat3 = (int) \App\Models\SystemSetting::getValue('landing_stat_3', '50');
        $stat4 = (int) \App\Models\SystemSetting::getValue('landing_stat_4', '99');
        $socialRaw = \App\Services\BrandService::get('socials');
        $socialLinks = is_string($socialRaw) ? (json_decode($socialRaw, true) ?: []) : [];
        $socialIcon = function (string $label): string {
            $l = strtolower($label);
            if (str_contains($l, 'instagram')) return 'brand-instagram';
            if (str_contains($l, 'facebook') || str_contains($l, 'fb')) return 'brand-facebook';
            if (str_contains($l, 'youtube') || str_contains($l, 'yt')) return 'brand-youtube';
            if (str_contains($l, 'whatsapp')) return 'brand-whatsapp';
            if (str_contains($l, 'twitter') || trim($l) === 'x') return 'brand-x';
            return 'link';
        };
        // Versi cache-buster untuk screenshot marketing (naikkan tiap ganti gambar).
        $shotV = '20261215a';
        $shotDashboard = is_file(public_path('marketing/revamp/dashboard.png')) ? 'marketing/revamp/dashboard.png' : 'marketing/screens/dashboard.png';
        $shotPos = is_file(public_path('marketing/revamp/pos.png')) ? 'marketing/revamp/pos.png' : 'marketing/screens/pos-web.png';
        $shotProducts = is_file(public_path('marketing/revamp/products.png')) ? 'marketing/revamp/products.png' : 'marketing/screens/products.png';
        $shotStock = is_file(public_path('marketing/revamp/stock.png')) ? 'marketing/revamp/stock.png' : 'marketing/screens/stock-opnames.png';
        $shotPurchase = is_file(public_path('marketing/revamp/purchase.png')) ? 'marketing/revamp/purchase.png' : 'marketing/screens/purchase-orders.png';
        $shotLoyalty = is_file(public_path('marketing/revamp/loyalty.png')) ? 'marketing/revamp/loyalty.png' : 'marketing/screens/loyalty-rewards.png';
        $shotReport = is_file(public_path('marketing/revamp/report.png')) ? 'marketing/revamp/report.png' : 'marketing/screens/laporan-penjualan.png';
    @endphp
    <title>{{ $appName }} - Solusi Kasir Modern untuk Toko Anda</title>
    <meta name="description" content="{{ $appName }} adalah sistem kasir modern untuk toko retail Indonesia. Kelola produk, transaksi, inventori, pelanggan, dan laporan dalam satu dashboard.">
    <meta name="robots" content="index, follow">
    <link rel="canonical" href="{{ config('app.url') }}/">
    <meta property="og:title" content="{{ $appName }} - Solusi Kasir Modern untuk Toko Anda">
    <meta property="og:description" content="Sistem kasir modern untuk toko retail Indonesia. Multi-outlet, inventori real-time, loyalitas pelanggan, laporan lengkap.">
    <meta property="og:url" content="{{ config('app.url') }}/">
    <meta property="og:type" content="website">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="{{ $appName }} - Solusi Kasir Modern untuk Toko Anda">
    <meta name="twitter:description" content="Sistem kasir modern untuk toko retail Indonesia. Multi-outlet, inventori real-time, loyalitas pelanggan, laporan lengkap.">
    <meta property="og:image" content="{{ asset('brand/logo-posretail.png') }}">
    <meta name="twitter:image" content="{{ asset('brand/logo-posretail.png') }}">
    @fonts
    @vite(['resources/css/portal.css', 'resources/js/portal.js'])
    <script type="application/ld+json">
    {
        "@@context": "https://schema.org",
        "@@type": "SoftwareApplication",
        "name": "{{ $appName }}",
        "applicationCategory": "PointOfSaleApplication",
        "operatingSystem": "Web",
        "description": "Sistem kasir modern untuk toko retail Indonesia",
        "offers": {
            "@@type": "AggregateOffer",
            "lowPrice": "0",
            "highPrice": "9900000",
            "priceCurrency": "IDR",
            "offerCount": "3"
        }
    }
    </script>
    <style>
        :root {
            --l-ink: #0A1428;
            --l-ink-2: #12203D;
            --l-body: #475569;
            --l-muted: #64748B;
            --l-line: #E3E8F1;
            --l-canvas: #F6F8FC;
            --l-surface: #FFFFFF;
            --l-brand: {{ $brandColor }};
            --l-brand-dark: color-mix(in srgb, var(--l-brand) 84%, #000);
            --l-brand-soft: color-mix(in srgb, var(--l-brand) 9%, #fff);
            --l-brand-line: color-mix(in srgb, var(--l-brand) 22%, #fff);
            --l-teal: #0D9488;
            --l-amber: #B45309;
            --l-radius-sm: 10px;
            --l-radius: 16px;
            --l-radius-lg: 24px;
            --l-shadow: 0 1px 2px rgba(10, 20, 40, .04), 0 18px 46px -28px rgba(10, 20, 40, .28);
            --l-shadow-lg: 0 2px 4px rgba(10, 20, 40, .04), 0 34px 80px -34px rgba(10, 20, 40, .38);
        }
        * { box-sizing: border-box; }
        html { scroll-behavior: smooth; }
        body {
            margin: 0;
            background: var(--l-surface);
            color: var(--l-body);
            font-family: 'Inter', ui-sans-serif, system-ui, -apple-system, 'Segoe UI', sans-serif;
            -webkit-font-smoothing: antialiased;
            text-rendering: optimizeLegibility;
        }
        [x-cloak] { display: none !important; }
        ::selection { background: var(--l-brand); color: #fff; }
        a { color: inherit; }
        img { max-width: 100%; display: block; }
        .l-skip {
            position: absolute; left: 1rem; top: -4rem; z-index: 100;
            padding: .65rem 1rem; border-radius: 10px; background: var(--l-ink); color: #fff;
            font-size: .85rem; font-weight: 600; text-decoration: none; transition: top .2s ease;
        }
        .l-skip:focus { top: 1rem; }
        .l-wrap { width: min(1180px, calc(100% - 2.5rem)); margin-inline: auto; }
        .l-display, h1, h2, h3, h4 {
            color: var(--l-ink);
            letter-spacing: -.03em;
            text-wrap: balance;
        }
        .l-display { font-size: clamp(2.1rem, 3.35vw, 3.05rem); line-height: 1.06; font-weight: 800; letter-spacing: -.04em; margin: 0 0 1.1rem; }
        .l-display span { color: var(--l-brand) !important; }
        .l-h2 { font-size: clamp(1.85rem, 3.1vw, 2.85rem); line-height: 1.08; font-weight: 800; margin: 0 0 .9rem; }
        .l-h3 { font-size: 1.28rem; line-height: 1.2; font-weight: 700; margin: 0 0 .55rem; letter-spacing: -.02em; }
        .l-lede { font-size: clamp(1rem, 1.35vw, 1.12rem); line-height: 1.68; max-width: 38rem; margin: 0 0 .9rem; }
        .l-kicker { display: inline-flex; align-items: center; gap: .55rem; padding: .38rem .8rem; border: 1px solid var(--l-brand-line); border-radius: 999px; background: var(--l-brand-soft); color: var(--l-brand-dark); font-size: .78rem; font-weight: 600; letter-spacing: .01em; }
        .l-kicker-dot { width: .45rem; height: .45rem; border-radius: 50%; background: var(--l-teal); box-shadow: 0 0 0 3px color-mix(in srgb, var(--l-teal) 20%, transparent); }
        .l-btn { display: inline-flex; align-items: center; justify-content: center; gap: .5rem; min-height: 3rem; padding: .75rem 1.35rem; border-radius: 12px; font-size: .93rem; font-weight: 650; text-decoration: none; white-space: nowrap; transition: transform .18s ease, background-color .18s ease, box-shadow .18s ease, border-color .18s ease; }
        .l-btn:active { transform: translateY(1px) scale(.99); }
        .l-btn:focus-visible, a:focus-visible, summary:focus-visible, button:focus-visible { outline: 3px solid color-mix(in srgb, var(--l-brand) 35%, transparent); outline-offset: 3px; }
        .l-btn-primary { background: var(--l-brand); color: #fff; box-shadow: 0 14px 26px -14px color-mix(in srgb, var(--l-brand) 70%, transparent); }
        .l-btn-primary:hover { background: var(--l-brand-dark); transform: translateY(-2px); }
        .l-btn-ghost { background: #fff; color: var(--l-ink); border: 1px solid var(--l-line); box-shadow: 0 1px 2px rgba(10,20,40,.04); }
        .l-btn-ghost:hover { border-color: var(--l-brand-line); background: var(--l-brand-soft); transform: translateY(-2px); }
        .l-btn-ink { background: var(--l-ink); color: #fff; }
        .l-btn-ink:hover { background: var(--l-ink-2); transform: translateY(-2px); }
        .l-btn-light { background: #fff; color: var(--l-ink); }
        .l-btn-light:hover { background: #EFF3FA; transform: translateY(-2px); }
        .l-btn-outline-light { background: rgba(255,255,255,.06); color: #fff; border: 1px solid rgba(255,255,255,.22); }
        .l-btn-outline-light:hover { background: rgba(255,255,255,.12); border-color: rgba(255,255,255,.4); transform: translateY(-2px); }

        /* ---------- NAV ---------- */
        .l-nav { position: sticky; top: 0; z-index: 50; background: rgba(255,255,255,.88); backdrop-filter: blur(18px) saturate(160%); -webkit-backdrop-filter: blur(18px) saturate(160%); border-bottom: 1px solid rgba(227,232,241,.85); }
        .l-nav-inner { height: 68px; display: flex; align-items: center; justify-content: space-between; gap: 1rem; }
        .l-brand { display: inline-flex; align-items: center; gap: .65rem; text-decoration: none; font-family: inherit; font-weight: 800; letter-spacing: -.02em; color: var(--l-ink); }
        .l-brand img { height: 34px; width: auto; }
        .l-brand-mark { display: grid; place-items: center; width: 34px; height: 34px; border-radius: 10px; background: var(--l-ink); color: #fff; }
        .l-nav-links { display: flex; align-items: center; gap: 1.85rem; font-size: .88rem; font-weight: 550; color: #42526B; }
        .l-nav-links a { text-decoration: none; transition: color .18s ease; }
        .l-nav-links a:hover { color: var(--l-brand); }
        .l-nav-actions { display: flex; align-items: center; gap: .85rem; }
        .l-nav-login { font-size: .88rem; font-weight: 600; color: var(--l-ink); text-decoration: none; padding: .55rem .35rem; }
        .l-nav-login:hover { color: var(--l-brand); }
        .l-nav-cta { min-height: 2.55rem; padding: .55rem 1.05rem; font-size: .86rem; border-radius: 10px; }
        .l-burger { display: none; width: 42px; height: 42px; align-items: center; justify-content: center; border: 1px solid var(--l-line); border-radius: 11px; background: #fff; color: var(--l-ink); cursor: pointer; }
        .l-mobile-menu { padding: .35rem 0 1rem; border-top: 1px solid var(--l-line); display: flex; flex-direction: column; gap: .15rem; }
        .l-mobile-menu a { padding: .72rem .25rem; text-decoration: none; font-size: .93rem; font-weight: 550; color: var(--l-ink); border-bottom: 1px solid #F1F4F9; }
        .l-mobile-menu .l-btn { margin-top: .6rem; border-bottom: 0; color: #fff; }
        @media (max-width: 900px) {
            .l-nav-links, .l-nav-login { display: none; }
            .l-burger { display: inline-flex; }
            .l-nav-cta { display: none; }
        }

        /* ---------- HERO ---------- */
        .l-hero { position: relative; overflow: hidden; background: linear-gradient(180deg, #F7F9FD 0%, #FFFFFF 88%); padding: clamp(3.5rem, 7vw, 6.25rem) 0 0; }
        .l-hero::before { content: ""; position: absolute; inset: 0; pointer-events: none; background-image: linear-gradient(rgba(10,20,40,.035) 1px, transparent 1px), linear-gradient(90deg, rgba(10,20,40,.035) 1px, transparent 1px); background-size: 44px 44px; mask-image: linear-gradient(180deg, rgba(0,0,0,.55), transparent 72%); }
        .l-hero::after { content: ""; position: absolute; width: 720px; height: 720px; right: -250px; top: -300px; border-radius: 50%; background: radial-gradient(circle, color-mix(in srgb, var(--l-brand) 16%, transparent) 0%, transparent 68%); pointer-events: none; }
        .l-hero-grid { position: relative; z-index: 1; display: grid; grid-template-columns: minmax(0, 1.02fr) minmax(0, .98fr); gap: clamp(2.5rem, 5vw, 4.5rem); align-items: center; }
        .l-hero-tagline { margin: 0 0 1.65rem; font-size: .86rem; font-weight: 550; color: var(--l-muted); display: flex; align-items: center; gap: .55rem; }
        .l-hero-tagline::before { content: ""; width: 1.5rem; height: 1px; background: var(--l-brand); opacity: .55; }
        .l-cta-row { display: flex; flex-wrap: wrap; gap: .75rem; margin-bottom: 1.35rem; }
        .l-hero-proof { display: flex; flex-wrap: wrap; gap: .4rem 1.25rem; font-size: .8rem; color: var(--l-muted); }
        .l-hero-proof span { display: inline-flex; align-items: center; gap: .4rem; }
        .l-hero-proof i { color: var(--l-teal); }
        .l-hero-visual { position: relative; }
        .l-showcase { position: relative; padding: .35rem 0 2.2rem; }
        .l-window { position: relative; z-index: 1; background: #fff; border: 1px solid var(--l-line); border-radius: var(--l-radius); box-shadow: var(--l-shadow-lg); overflow: hidden; transform: perspective(1600px) rotateY(-4deg) rotateX(1deg); transform-origin: right center; }
        .l-window-bar { display: flex; align-items: center; gap: .5rem; padding: .7rem .9rem; background: #F1F4F9; border-bottom: 1px solid var(--l-line); }
        .l-window-dots { display: inline-flex; gap: .3rem; }
        .l-window-dots span { width: 8px; height: 8px; border-radius: 50%; background: #CBD5E1; }
        .l-window-dots span:first-child { background: #FCA5A5; }
        .l-window-dots span:nth-child(2) { background: #FCD34D; }
        .l-window-dots span:nth-child(3) { background: #86EFAC; }
        .l-window-url { flex: 1; max-width: 15rem; margin-inline: auto; padding: .22rem .7rem; border-radius: 6px; background: #E6EBF3; color: var(--l-muted); font-family: 'JetBrains Mono', monospace; font-size: .62rem; text-align: center; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
        .l-window img { width: 100%; height: auto; aspect-ratio: 16 / 10; object-fit: cover; object-position: top left; }
        .l-float-shot { position: absolute; z-index: 2; left: -2.4rem; bottom: 0; width: 43%; max-width: 255px; background: #fff; border: 1px solid var(--l-line); border-radius: var(--l-radius); padding: .35rem; box-shadow: var(--l-shadow); }
        .l-float-shot img { width: 100%; border-radius: 11px; aspect-ratio: 16 / 10; object-fit: cover; object-position: top left; }
        .l-float-label { display: flex; align-items: center; gap: .4rem; padding: .5rem .45rem .25rem; font-size: .68rem; font-weight: 650; color: var(--l-ink); }
        .l-float-label i { color: var(--l-teal); }
        .l-float-chip { position: absolute; z-index: 3; right: -.4rem; top: -1.15rem; display: inline-flex; align-items: center; gap: .5rem; padding: .55rem .85rem; background: #fff; border: 1px solid var(--l-line); border-radius: 12px; box-shadow: var(--l-shadow); font-size: .74rem; font-weight: 650; color: var(--l-ink); white-space: nowrap; }
        .l-float-chip i { color: var(--l-brand); }
        .l-hero-custom { border-radius: var(--l-radius); border: 1px solid var(--l-line); box-shadow: var(--l-shadow-lg); width: 100%; }

        .l-cap-strip { position: relative; z-index: 1; margin-top: clamp(2.5rem, 5vw, 4.25rem); display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)) auto; border: 1px solid var(--l-line); border-bottom: 0; border-radius: var(--l-radius-lg) var(--l-radius-lg) 0 0; background: #fff; overflow: hidden; }
        .l-cap { display: flex; align-items: flex-start; gap: .75rem; padding: 1.25rem 1.35rem; border-right: 1px solid var(--l-line); }
        .l-cap-icon { flex: 0 0 auto; display: grid; place-items: center; width: 2.15rem; height: 2.15rem; border-radius: 10px; background: var(--l-brand-soft); color: var(--l-brand); }
        .l-cap strong { display: block; font-size: .84rem; font-weight: 700; color: var(--l-ink); letter-spacing: -.01em; }
        .l-cap span { display: block; margin-top: .15rem; font-size: .74rem; line-height: 1.45; color: var(--l-muted); }
        .l-play { display: inline-flex; align-items: center; gap: .65rem; padding: 1.15rem 1.35rem; text-decoration: none; background: var(--l-ink); color: #fff; transition: background-color .18s ease; }
        .l-play:hover { background: var(--l-ink-2); }
        .l-play i { font-size: 1.5rem; }
        .l-play strong { display: block; font-size: .82rem; font-weight: 650; }
        .l-play small { display: block; font-size: .68rem; color: rgba(255,255,255,.62); }
        @media (max-width: 980px) {
            .l-hero-grid { grid-template-columns: 1fr; }
            .l-hero-visual { max-width: 640px; margin-inline: auto; width: 100%; }
            .l-window { transform: none; }
            .l-float-shot { left: 0; width: 46%; }
            .l-cap-strip { grid-template-columns: repeat(2, minmax(0, 1fr)); border-radius: var(--l-radius); }
            .l-cap:nth-child(2n) { border-right: 0; }
            .l-cap:nth-child(-n+2) { border-bottom: 1px solid var(--l-line); }
            .l-play { grid-column: 1 / -1; border-top: 1px solid var(--l-line); }
        }
        @media (max-width: 560px) {
            .l-wrap { width: calc(100% - 2rem); }
            .l-float-shot { display: none; }
            .l-showcase { padding-bottom: 0; }
            .l-float-chip { right: .4rem; top: -.9rem; }
            .l-cap-strip { grid-template-columns: 1fr; }
            .l-cap { border-right: 0 !important; border-bottom: 1px solid var(--l-line); }
            .l-cap:last-of-type { border-bottom: 1px solid var(--l-line); }
            .l-play { grid-column: auto; border-top: 0; }
        }

        /* ---------- SECTIONS ---------- */
        .l-section { padding: clamp(4.25rem, 8vw, 7.25rem) 0; }
        .l-section-tint { background: var(--l-canvas); }
        .l-section-head { max-width: 44rem; margin-bottom: clamp(2rem, 4vw, 3.25rem); }
        .l-section-head.center { margin-inline: auto; text-align: center; }
        .l-section-head p { margin: 0; font-size: 1.02rem; line-height: 1.7; color: var(--l-muted); }
        .l-section-head.center p { margin-inline: auto; max-width: 36rem; }

        /* roles + payments */
        .l-roles { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 0; border-top: 1px solid var(--l-line); border-bottom: 1px solid var(--l-line); }
        .l-role { padding: 1.6rem 1.5rem 1.6rem 0; }
        .l-role + .l-role { padding-left: 1.5rem; border-left: 1px solid var(--l-line); }
        .l-role-icon { display: inline-grid; place-items: center; width: 2.35rem; height: 2.35rem; margin-bottom: .85rem; border-radius: 10px; background: var(--l-canvas); color: var(--l-brand); border: 1px solid var(--l-line); }
        .l-role h3 { margin: 0 0 .35rem; font-size: .98rem; font-weight: 700; }
        .l-role p { margin: 0; font-size: .82rem; line-height: 1.62; color: var(--l-muted); }
        .l-pay-row { display: flex; flex-wrap: wrap; align-items: center; gap: .55rem; margin-top: 2rem; }
        .l-pay-row span.label { font-size: .76rem; font-weight: 600; color: var(--l-muted); margin-right: .35rem; }
        .l-pay-chip { display: inline-flex; align-items: center; gap: .4rem; padding: .38rem .75rem; border: 1px solid var(--l-line); border-radius: 999px; background: #fff; font-size: .76rem; font-weight: 600; color: var(--l-ink); }
        .l-pay-chip::before { content: ""; width: .4rem; height: .4rem; border-radius: 50%; background: var(--l-teal); }
        @media (max-width: 820px) {
            .l-roles { grid-template-columns: repeat(2, minmax(0, 1fr)); }
            .l-role { padding: 1.35rem 1.1rem 1.35rem 0; }
            .l-role:nth-child(3) { padding-left: 0; border-left: 0; border-top: 1px solid var(--l-line); }
            .l-role:nth-child(4) { border-top: 1px solid var(--l-line); }
        }
        @media (max-width: 520px) {
            .l-roles { grid-template-columns: 1fr; }
            .l-role, .l-role + .l-role { padding: 1.2rem 0; border-left: 0; border-top: 1px solid var(--l-line); }
            .l-role:first-child { border-top: 0; }
        }

        /* ---------- BENTO FEATURES ---------- */
        .l-bento { display: grid; grid-template-columns: repeat(12, minmax(0, 1fr)); gap: 1rem; }
        .l-tile { position: relative; display: flex; flex-direction: column; min-width: 0; padding: 1.55rem; border: 1px solid var(--l-line); border-radius: var(--l-radius-lg); background: #fff; overflow: hidden; transition: border-color .22s ease, box-shadow .22s ease, transform .22s ease; }
        .l-tile:hover { border-color: var(--l-brand-line); box-shadow: var(--l-shadow); transform: translateY(-3px); }
        .l-tile.wide { grid-column: span 7; }
        .l-tile.mid { grid-column: span 5; }
        .l-tile.third { grid-column: span 4; }
        .l-tile.full { grid-column: span 12; }
        .l-tile.dark { background: var(--l-ink); border-color: rgba(255,255,255,.08); color: rgba(255,255,255,.68); }
        .l-tile.dark h3, .l-tile.dark .l-tile-icon { color: #fff; }
        .l-tile.dark .l-tile-icon { background: rgba(255,255,255,.08); border-color: rgba(255,255,255,.12); color: #fff; }
        .l-tile.dark p, .l-tile.dark li { color: rgba(255,255,255,.68); }
        .l-tile.dark .l-check { background: rgba(255,255,255,.1); color: #fff; border-color: transparent; }
        .l-tile.tint { background: linear-gradient(160deg, var(--l-brand-soft) 0%, #fff 70%); }
        .l-tile-head { display: flex; align-items: flex-start; justify-content: space-between; gap: 1rem; margin-bottom: .85rem; }
        .l-tile-icon { flex: 0 0 auto; display: grid; place-items: center; width: 2.35rem; height: 2.35rem; border-radius: 10px; background: var(--l-canvas); color: var(--l-brand); border: 1px solid var(--l-line); }
        .l-tile p { margin: 0 0 .9rem; font-size: .88rem; line-height: 1.65; color: var(--l-muted); max-width: 42rem; }
        .l-checks { list-style: none; margin: 0 0 1.15rem; padding: 0; display: grid; gap: .48rem; }
        .l-checks li { display: flex; align-items: flex-start; gap: .5rem; font-size: .8rem; line-height: 1.5; color: var(--l-body); }
        .l-check { flex: 0 0 auto; display: inline-grid; place-items: center; width: 1.1rem; height: 1.1rem; margin-top: .08rem; border-radius: 50%; background: var(--l-brand-soft); color: var(--l-brand); border: 1px solid var(--l-brand-line); }
        .l-tile-shot { margin-top: auto; border: 1px solid var(--l-line); border-radius: var(--l-radius); overflow: hidden; background: var(--l-canvas); box-shadow: 0 14px 34px -24px rgba(10,20,40,.4); }
        .l-tile.dark .l-tile-shot { border-color: rgba(255,255,255,.12); }
        .l-tile-shot img { width: 100%; aspect-ratio: 16 / 10; object-fit: cover; object-position: top left; transition: transform .5s cubic-bezier(.16,1,.3,1); }
        .l-tile:hover .l-tile-shot img { transform: scale(1.025); }
        .l-tile.third .l-tile-shot img, .l-tile.mid .l-tile-shot img { aspect-ratio: 16 / 9; }
        .l-tile.full .l-tile-inner { display: grid; grid-template-columns: .85fr 1.15fr; gap: 2rem; align-items: center; }
        @media (max-width: 980px) {
            .l-tile.wide, .l-tile.mid, .l-tile.third { grid-column: span 12; }
            .l-tile.full .l-tile-inner { grid-template-columns: 1fr; }
        }
        @media (max-width: 560px) {
            .l-tile { padding: 1.25rem; }
        }

        /* ---------- BEFORE / AFTER ---------- */
        .l-compare { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 1rem; }
        .l-compare-panel { padding: clamp(1.5rem, 2.4vw, 2.25rem); border-radius: var(--l-radius-lg); border: 1px solid var(--l-line); background: #fff; }
        .l-compare-panel.after { background: var(--l-ink); border-color: rgba(255,255,255,.1); color: rgba(255,255,255,.7); }
        .l-compare-title { display: flex; align-items: center; gap: .65rem; margin: 0 0 1.25rem; font-size: 1.05rem; font-weight: 700; color: var(--l-ink); }
        .l-compare-panel.after .l-compare-title { color: #fff; }
        .l-compare-badge { display: grid; place-items: center; width: 2rem; height: 2rem; border-radius: 9px; background: var(--l-canvas); color: var(--l-muted); border: 1px solid var(--l-line); }
        .l-compare-panel.after .l-compare-badge { background: rgba(255,255,255,.1); border-color: rgba(255,255,255,.12); color: #fff; }
        .l-compare-list { list-style: none; margin: 0; padding: 0; display: grid; gap: .75rem; }
        .l-compare-list li { display: flex; align-items: flex-start; gap: .7rem; font-size: .87rem; line-height: 1.58; }
        .l-compare-list li i { flex: 0 0 auto; margin-top: .2rem; }
        .l-compare-panel.before li { color: #64748B; }
        .l-compare-panel.before li i { color: #94A3B8; }
        .l-compare-panel.after li { color: rgba(255,255,255,.76); }
        .l-compare-panel.after li i { color: #5EEAD4; }
        @media (max-width: 760px) { .l-compare { grid-template-columns: 1fr; } }

        /* ---------- STATS ---------- */
        .l-stats { position: relative; overflow: hidden; padding: clamp(3.5rem, 6.5vw, 5.5rem) 0; background: var(--l-ink); color: #fff; }
        .l-stats::before { content: ""; position: absolute; inset: 0; background-image: linear-gradient(rgba(255,255,255,.045) 1px, transparent 1px), linear-gradient(90deg, rgba(255,255,255,.045) 1px, transparent 1px); background-size: 52px 52px; mask-image: radial-gradient(120% 100% at 50% 0%, rgba(0,0,0,.75), transparent 78%); pointer-events: none; }
        .l-stats::after { content: ""; position: absolute; width: 520px; height: 520px; left: -180px; bottom: -280px; border-radius: 50%; background: radial-gradient(circle, color-mix(in srgb, var(--l-brand) 34%, transparent) 0%, transparent 70%); pointer-events: none; }
        .l-stats-inner { position: relative; z-index: 1; }
        .l-stats-head { max-width: 38rem; margin-bottom: 2.4rem; }
        .l-stats-head h2 { color: #fff; }
        .l-stats-head p { margin: 0; color: rgba(255,255,255,.62); line-height: 1.7; }
        .l-stat-grid { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); border-top: 1px solid rgba(255,255,255,.14); }
        .l-stat { padding: 1.6rem 1.4rem 0 0; }
        .l-stat + .l-stat { padding-left: 1.4rem; border-left: 1px solid rgba(255,255,255,.14); }
        .l-stat-value { font-size: clamp(2.1rem, 4vw, 3.15rem); font-weight: 800; line-height: 1; letter-spacing: -.04em; color: #fff; font-variant-numeric: tabular-nums; }
        .l-stat-value small { font-size: .55em; font-weight: 700; color: rgba(255,255,255,.6); letter-spacing: -.02em; }
        .l-stat-label { margin-top: .65rem; font-size: .8rem; font-weight: 550; color: rgba(255,255,255,.58); }
        @media (max-width: 760px) {
            .l-stat-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
            .l-stat, .l-stat + .l-stat { padding: 1.3rem 1rem 1.3rem 0; border-left: 0; border-bottom: 1px solid rgba(255,255,255,.12); }
            .l-stat:nth-child(even) { padding-left: 1.1rem; border-left: 1px solid rgba(255,255,255,.12); }
        }

        /* ---------- TESTIMONIALS ---------- */
        .l-quotes { display: grid; grid-template-columns: 1.15fr .85fr; gap: 1rem; }
        .l-quote { padding: clamp(1.6rem, 2.5vw, 2.3rem); border: 1px solid var(--l-line); border-radius: var(--l-radius-lg); background: #fff; display: flex; flex-direction: column; }
        .l-quote.featured { grid-row: span 2; background: linear-gradient(165deg, var(--l-brand-soft), #fff 60%); border-color: var(--l-brand-line); }
        .l-stars { display: inline-flex; gap: .15rem; color: var(--l-amber); margin-bottom: 1.1rem; }
        .l-quote p { margin: 0 0 1.5rem; font-size: .96rem; line-height: 1.75; color: #334155; max-width: 40rem; }
        .l-quote.featured p { font-size: clamp(1.08rem, 1.6vw, 1.32rem); line-height: 1.6; letter-spacing: -.01em; color: var(--l-ink); font-weight: 550; }
        .l-person { display: flex; align-items: center; gap: .75rem; margin-top: auto; }
        .l-avatar { display: grid; place-items: center; width: 2.6rem; height: 2.6rem; border-radius: 10px; background: var(--l-ink); color: #fff; font-size: .75rem; font-weight: 700; letter-spacing: .02em; }
        .l-person strong { display: block; font-size: .84rem; color: var(--l-ink); }
        .l-person span { display: block; margin-top: .12rem; font-size: .75rem; color: var(--l-muted); }
        @media (max-width: 860px) {
            .l-quotes { grid-template-columns: 1fr; }
            .l-quote.featured { grid-row: auto; }
        }

        /* ---------- PRESS ---------- */
        .l-press-grid { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); border-top: 1px solid var(--l-line); }
        .l-press-item { padding: 1.5rem 1.35rem 0 0; }
        .l-press-item + .l-press-item { padding-left: 1.35rem; border-left: 1px solid var(--l-line); }
        .l-press-word { font-size: 1.12rem; font-weight: 800; letter-spacing: -.03em; color: var(--l-ink); margin-bottom: .7rem; }
        .l-press-word em { font-style: normal; color: var(--l-brand); }
        .l-press-item p { margin: 0 0 .75rem; font-size: .8rem; line-height: 1.65; color: var(--l-muted); }
        .l-press-item span { font-size: .7rem; color: #94A3B8; }
        @media (max-width: 820px) {
            .l-press-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); row-gap: 1.5rem; }
            .l-press-item:nth-child(3) { padding-left: 0; border-left: 0; }
        }
        @media (max-width: 520px) { .l-press-grid { grid-template-columns: 1fr; } .l-press-item { padding: 1.25rem 0 0; border-left: 0 !important; } }

        /* ---------- FAQ ---------- */
        .l-faq-grid { display: grid; grid-template-columns: .78fr 1.22fr; gap: clamp(2rem, 5vw, 4.5rem); align-items: start; }
        .l-faq-aside { position: sticky; top: 100px; }
        .l-faq-aside p { margin: 0 0 1.35rem; font-size: .95rem; line-height: 1.7; color: var(--l-muted); max-width: 24rem; }
        .l-faq-link { display: inline-flex; align-items: center; gap: .45rem; font-size: .86rem; font-weight: 650; color: var(--l-brand); text-decoration: none; }
        .l-faq-link:hover { text-decoration: underline; text-underline-offset: 3px; }
        .l-faq-list { border-top: 1px solid var(--l-line); }
        details.l-faq-item { border-bottom: 1px solid var(--l-line); }
        details.l-faq-item summary { list-style: none; display: flex; align-items: center; justify-content: space-between; gap: 1rem; padding: 1.15rem 0; cursor: pointer; font-size: .95rem; font-weight: 650; color: var(--l-ink); letter-spacing: -.01em; }
        details.l-faq-item summary::-webkit-details-marker { display: none; }
        details.l-faq-item summary i { flex: 0 0 auto; color: var(--l-muted); transition: transform .25s ease, color .2s ease; }
        details.l-faq-item[open] summary i { transform: rotate(180deg); color: var(--l-brand); }
        .l-faq-answer { padding: 0 2rem 1.25rem 0; font-size: .87rem; line-height: 1.75; color: var(--l-muted); }
        @media (max-width: 860px) { .l-faq-grid { grid-template-columns: 1fr; } .l-faq-aside { position: static; } }

        /* ---------- DEMO ---------- */
        .l-demo-table-wrap { border: 1px solid var(--l-line); border-radius: var(--l-radius); overflow-x: auto; background: #fff; }
        .l-demo-table { width: 100%; border-collapse: collapse; text-align: left; font-size: .82rem; }
        .l-demo-table th { padding: .85rem 1.1rem; background: var(--l-canvas); font-size: .68rem; font-weight: 700; letter-spacing: .07em; text-transform: uppercase; color: var(--l-muted); border-bottom: 1px solid var(--l-line); white-space: nowrap; }
        .l-demo-table td { padding: .85rem 1.1rem; border-bottom: 1px solid #EEF2F8; color: var(--l-body); vertical-align: middle; }
        .l-demo-table tr:last-child td { border-bottom: 0; }
        .l-demo-role { display: inline-flex; padding: .2rem .6rem; border-radius: 6px; background: var(--l-brand-soft); color: var(--l-brand-dark); font-size: .7rem; font-weight: 700; }
        .l-mono { font-family: 'JetBrains Mono', ui-monospace, monospace; font-size: .76rem; color: var(--l-ink); }

        /* ---------- PRICING ---------- */
        .l-pricing { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 1rem; align-items: stretch; }
        .l-plan { display: flex; flex-direction: column; padding: 1.7rem; border: 1px solid var(--l-line); border-radius: var(--l-radius-lg); background: #fff; }
        .l-plan.featured { background: var(--l-ink); border-color: var(--l-ink); color: rgba(255,255,255,.7); box-shadow: var(--l-shadow-lg); position: relative; }
        .l-plan-top { min-height: 7.6rem; }
        .l-plan-tag { display: inline-flex; align-items: center; gap: .35rem; margin-bottom: .75rem; padding: .2rem .55rem; border-radius: 6px; background: var(--l-brand); color: #fff; font-size: .66rem; font-weight: 700; letter-spacing: .04em; text-transform: uppercase; }
        .l-plan h3 { margin: 0 0 .3rem; font-size: 1.22rem; font-weight: 750; }
        .l-plan.featured h3 { color: #fff; }
        .l-plan .plan-desc { margin: 0 0 1.1rem; font-size: .82rem; line-height: 1.5; color: var(--l-muted); }
        .l-plan.featured .plan-desc { color: rgba(255,255,255,.62); }
        .l-price { display: flex; align-items: baseline; gap: .3rem; margin-bottom: 1.35rem; }
        .l-price strong { font-size: 2.15rem; line-height: 1; font-weight: 800; letter-spacing: -.04em; color: var(--l-ink); font-variant-numeric: tabular-nums; }
        .l-plan.featured .l-price strong { color: #fff; }
        .l-price span { font-size: .78rem; color: var(--l-muted); }
        .l-plan.featured .l-price span { color: rgba(255,255,255,.58); }
        .l-plan ul { list-style: none; margin: 0 0 1.6rem; padding: 1.25rem 0 0; border-top: 1px solid var(--l-line); display: grid; gap: .65rem; flex: 1; align-content: start; }
        .l-plan.featured ul { border-top-color: rgba(255,255,255,.14); }
        .l-plan li { display: flex; align-items: flex-start; gap: .55rem; font-size: .82rem; line-height: 1.5; color: var(--l-body); }
        .l-plan.featured li { color: rgba(255,255,255,.78); }
        .l-plan li.off { color: #A6B2C3; }
        .l-plan li i { flex: 0 0 auto; margin-top: .12rem; color: var(--l-teal); }
        .l-plan li.off i { color: #CBD5E1; }
        .l-plan.featured li i { color: #5EEAD4; }
        .l-plan .l-btn { width: 100%; }
        @media (max-width: 940px) {
            .l-pricing { grid-template-columns: 1fr; max-width: 34rem; margin-inline: auto; }
            .l-plan-top { min-height: 0; }
        }

        /* ---------- FINAL CTA ---------- */
        .l-final { position: relative; overflow: hidden; padding: clamp(3.75rem, 7vw, 6.25rem) 0; background: var(--l-ink); color: #fff; }
        .l-final::before { content: ""; position: absolute; inset: 0; background-image: linear-gradient(rgba(255,255,255,.04) 1px, transparent 1px), linear-gradient(90deg, rgba(255,255,255,.04) 1px, transparent 1px); background-size: 48px 48px; mask-image: radial-gradient(90% 100% at 50% 0%, rgba(0,0,0,.8), transparent 80%); }
        .l-final::after { content: ""; position: absolute; width: 560px; height: 560px; right: -180px; top: -260px; border-radius: 50%; background: radial-gradient(circle, color-mix(in srgb, var(--l-brand) 40%, transparent) 0%, transparent 68%); }
        .l-final-inner { position: relative; z-index: 1; max-width: 42rem; }
        .l-final h2 { color: #fff; font-size: clamp(2rem, 4vw, 3.25rem); line-height: 1.05; font-weight: 800; margin: 0 0 1rem; }
        .l-final p { margin: 0 0 1.85rem; font-size: 1.02rem; line-height: 1.7; color: rgba(255,255,255,.66); max-width: 34rem; }
        .l-final .l-cta-row { margin-bottom: 0; }

        /* ---------- FOOTER ---------- */
        .l-footer { background: #070F1F; color: #94A3B8; padding: 3.5rem 0 1.75rem; }
        .l-footer-grid { display: grid; grid-template-columns: 1.5fr 1fr 1fr 1fr; gap: 2.25rem; padding-bottom: 2.5rem; border-bottom: 1px solid rgba(255,255,255,.08); }
        .l-footer-brand { display: inline-flex; align-items: center; gap: .6rem; margin-bottom: .9rem; color: #fff; font-weight: 750; text-decoration: none; }
        .l-footer-brand img { height: 30px; width: auto; filter: brightness(0) invert(1); }
        .l-footer-brand-mark { display: grid; place-items: center; width: 30px; height: 30px; border-radius: 9px; background: var(--l-brand); color: #fff; }
        .l-footer p { margin: 0; font-size: .82rem; line-height: 1.7; max-width: 20rem; }
        .l-socials { display: flex; gap: .5rem; margin-top: 1.1rem; }
        .l-socials a { display: grid; place-items: center; width: 2.15rem; height: 2.15rem; border: 1px solid rgba(255,255,255,.1); border-radius: 9px; color: #CBD5E1; transition: background-color .18s ease, color .18s ease, border-color .18s ease; }
        .l-socials a:hover { background: rgba(255,255,255,.08); color: #fff; border-color: rgba(255,255,255,.22); }
        .l-footer h4 { margin: 0 0 .95rem; font-size: .72rem; font-weight: 700; letter-spacing: .09em; text-transform: uppercase; color: #E2E8F0; }
        .l-footer ul { list-style: none; margin: 0; padding: 0; display: grid; gap: .6rem; }
        .l-footer ul a { font-size: .82rem; color: #94A3B8; text-decoration: none; }
        .l-footer ul a:hover { color: #fff; }
        .l-footer-bottom { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: .75rem; padding-top: 1.5rem; font-size: .74rem; color: #64748B; }
        @media (max-width: 820px) { .l-footer-grid { grid-template-columns: 1fr 1fr; } }
        @media (max-width: 520px) { .l-footer-grid { grid-template-columns: 1fr; } }

        /* ---------- MOTION ---------- */
        .reveal { opacity: 0; transform: translateY(18px); transition: opacity .7s cubic-bezier(.16,1,.3,1), transform .7s cubic-bezier(.16,1,.3,1); }
        .reveal.is-visible { opacity: 1; transform: none; }
        .reveal-d1 { transition-delay: .08s; }
        .reveal-d2 { transition-delay: .16s; }
        .reveal-d3 { transition-delay: .24s; }
        @media (prefers-reduced-motion: reduce) {
            html { scroll-behavior: auto; }
            .reveal { opacity: 1; transform: none; transition: none; }
            *, *::before, *::after { transition-duration: .01ms !important; animation-duration: .01ms !important; }
        }
    </style>
</head>
<body class="antialiased">
<a class="l-skip" href="#konten">Lewati ke konten</a>

{{-- NAV --}}
<nav class="l-nav" x-data="{ open: false }" aria-label="Navigasi utama">
    <div class="l-wrap l-nav-inner">
        <a href="/" class="l-brand" aria-label="{{ $appName }} - Beranda">
            @if($logoUrl)
                <img src="{{ $logoUrl }}" alt="{{ $appName }}" onerror="this.onerror=null;this.src='{{ asset('assets/posretail/01-logo-posretail.png') }}'">
            @else
                <img src="{{ asset('assets/posretail/01-logo-posretail.png') }}" alt="{{ $appName }} - Mudah, Cepat, Terpercaya">
            @endif
        </a>
        <div class="l-nav-links">
            <x-cms-menu location="header" class="l-nav-links" link-class="">
                <a href="#fitur">Fitur</a>
                @if($showPricing)<a href="#harga">Harga</a>@endif
                <a href="/docs">Dokumentasi</a>
                <a href="/blog">Blog</a>
            </x-cms-menu>
        </div>
        <div class="l-nav-actions">
            <a href="/login" class="l-btn l-btn-primary l-nav-cta">Login Admin</a>
            <button type="button" class="l-burger" @click="open = !open" aria-label="Menu navigasi" :aria-expanded="open" aria-controls="mobileMenu">
                <svg x-show="!open" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M4 7h16M4 12h16M4 17h16"/></svg>
                <svg x-show="open" style="display:none" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M6 6l12 12M18 6L6 18"/></svg>
            </button>
        </div>
    </div>
    <div x-show="open" x-cloak id="mobileMenu" class="l-wrap l-mobile-menu" style="display:none">
        <x-cms-menu location="header" class="contents" link-class="">
            <a href="#fitur" @click="open = false">Fitur</a>
            @if($showPricing)<a href="#harga" @click="open = false">Harga</a>@endif
            <a href="/docs" @click="open = false">Dokumentasi</a>
            <a href="/blog" @click="open = false">Blog</a>
        </x-cms-menu>
        <a href="/login" class="l-btn l-btn-primary">Login Admin</a>
    </div>
</nav>

<main id="konten">
{{-- HERO --}}
<section class="l-hero">
    <div class="l-wrap l-hero-grid">
        <div class="l-hero-copy reveal">
            <div class="l-kicker"><span class="l-kicker-dot"></span>{{ $landingBadge }}</div>
            <h1 class="l-display">{!! $landingTitle !!}</h1>
            <p class="l-lede">{{ $landingSubtitle }}</p>
            <p class="l-hero-tagline">{{ $landingTagline }}</p>
            <div class="l-cta-row">
                <a href="{{ $landingCta1Url }}" class="l-btn l-btn-primary">
                    {{ $landingCta1Label }}
                    <x-ti name="arrow-right" class="w-4 h-4" />
                </a>
                <a href="{{ $landingCta2Url }}" target="_blank" rel="noopener" class="l-btn l-btn-ghost">
                    <x-ti name="brand-whatsapp" class="w-4 h-4" />
                    {{ $landingCta2Label }}
                </a>
            </div>
            <div class="l-hero-proof">
                <span><x-ti name="circle-check" class="w-4 h-4" /> Multi-outlet &amp; inventori real-time</span>
                <span><x-ti name="circle-check" class="w-4 h-4" /> Bisa dipakai di web &amp; Android</span>
            </div>
        </div>
        <div class="l-hero-visual reveal reveal-d2">
            <div class="l-showcase">
                @if($landingHeroImage)
                    <img src="{{ \Illuminate\Support\Facades\Storage::url($landingHeroImage) }}" alt="Hero {{ $appName }}" class="l-hero-custom" loading="eager">
                @else
                    <div class="l-float-chip"><x-ti name="bolt-filled" class="w-4 h-4" /> Satu dashboard untuk semua outlet</div>
                    <div class="l-window">
                        <div class="l-window-bar">
                            <span class="l-window-dots"><span></span><span></span><span></span></span>
                            <span class="l-window-url">{{ parse_url(config('app.url'), PHP_URL_HOST) ?: 'pos-retail' }}/app</span>
                        </div>
                        <img src="{{ asset($shotDashboard) }}?v={{ $shotV }}" alt="Dashboard POS Retail dengan ringkasan penjualan, stok, dan performa toko" loading="eager" fetchpriority="high">
                    </div>
                    <div class="l-float-shot">
                        <img src="{{ asset($shotPos) }}?v={{ $shotV }}" alt="Tampilan kasir POS Retail" loading="lazy">
                        <div class="l-float-label"><x-ti name="barcode" class="w-3.5 h-3.5" /> Kasir cepat, siap transaksi</div>
                    </div>
                @endif
            </div>
        </div>
    </div>
    <div class="l-wrap">
        <div class="l-cap-strip reveal">
            <div class="l-cap">
                <span class="l-cap-icon"><x-ti name="building" class="w-4 h-4" /></span>
                <div><strong>Multi-Outlet</strong><span>Banyak cabang dalam satu sistem.</span></div>
            </div>
            <div class="l-cap">
                <span class="l-cap-icon"><x-ti name="cloud" class="w-4 h-4" /></span>
                <div><strong>Akses Kapan Saja</strong><span>Web &amp; Android, online maupun offline.</span></div>
            </div>
            <div class="l-cap">
                <span class="l-cap-icon"><x-ti name="shield-check" class="w-4 h-4" /></span>
                <div><strong>Keamanan Data</strong><span>Akses berbasis peran, backup, audit trail.</span></div>
            </div>
            <div class="l-cap">
                <span class="l-cap-icon"><x-ti name="bolt" class="w-4 h-4" /></span>
                <div><strong>Efisiensi</strong><span>Transaksi lebih cepat dan akurat.</span></div>
            </div>
            @if(config('app.play_url'))
            <a href="{{ config('app.play_url') }}" target="_blank" rel="noopener" class="l-play">
                <x-ti name="brand-google-play" class="w-6 h-6" />
                <span><strong>Download di Play Store</strong><small>Aplikasi Android tersedia</small></span>
            </a>
            @endif
        </div>
    </div>
</section>

{{-- PERAN & PEMBAYARAN --}}
<section class="l-section" style="padding-top: clamp(3rem, 5vw, 4.5rem);">
    <div class="l-wrap">
        <div class="reveal">
            <div class="l-roles">
                <div class="l-role">
                    <span class="l-role-icon"><x-ti name="building" class="w-4 h-4" /></span>
                    <h3>Pemilik Toko</h3>
                    <p>Pantau semua outlet dalam satu dashboard, lengkap dengan laporan penjualan real-time.</p>
                </div>
                <div class="l-role">
                    <span class="l-role-icon"><x-ti name="shopping-bag" class="w-4 h-4" /></span>
                    <h3>Kasir</h3>
                    <p>Antarmuka POS cepat: scan barcode, hitung total, dan kembalian secara otomatis.</p>
                </div>
                <div class="l-role">
                    <span class="l-role-icon"><x-ti name="archive" class="w-4 h-4" /></span>
                    <h3>Admin Gudang</h3>
                    <p>Kelola stok multi-gudang, stock opname, dan transfer antar outlet dengan rapi.</p>
                </div>
                <div class="l-role">
                    <span class="l-role-icon"><x-ti name="chart-bar" class="w-4 h-4" /></span>
                    <h3>Manager</h3>
                    <p>Analisis penjualan, produk terlaris, laporan keuangan, dan alur approval.</p>
                </div>
            </div>
            <div class="l-pay-row">
                <span class="label">Mendukung pembayaran</span>
                <span class="l-pay-chip">GoPay</span>
                <span class="l-pay-chip">OVO</span>
                <span class="l-pay-chip">QRIS</span>
                <span class="l-pay-chip">Transfer Bank</span>
                <span class="l-pay-chip">Tunai</span>
                <span class="l-pay-chip">Debit / Kartu</span>
            </div>
        </div>
    </div>
</section>

{{-- FITUR --}}
<section id="fitur" class="l-section l-section-tint">
    <div class="l-wrap">
        <div class="l-section-head reveal">
            <h2 class="l-h2">Fitur lengkap untuk retail modern</h2>
            <p>Dari kasir hingga laporan, semua operasional toko tersambung dalam satu sistem yang mudah dipakai tim.</p>
        </div>

        <div class="l-bento">
            {{-- Feature 1: POS --}}
            <article class="l-tile wide reveal" id="kasir">
                <div class="l-tile-head">
                    <div>
                        <h3 class="l-h3">POS cepat &amp; akurat</h3>
                        <p>Antarmuka kasir intuitif: scan barcode, diskon, pajak, dan total terhitung otomatis. Pembayaran multi-metode dengan kembalian instan.</p>
                    </div>
                    <span class="l-tile-icon"><x-ti name="cash" class="w-5 h-5" /></span>
                </div>
                <ul class="l-checks">
                    <li><span class="l-check"><x-ti name="check" class="w-3 h-3" /></span> Scan barcode untuk tambah item instan</li>
                    <li><span class="l-check"><x-ti name="check" class="w-3 h-3" /></span> Diskon per item dan diskon total</li>
                    <li><span class="l-check"><x-ti name="check" class="w-3 h-3" /></span> Multi-payment: Tunai, Debit, QRIS, Transfer</li>
                    <li><span class="l-check"><x-ti name="check" class="w-3 h-3" /></span> Status pesanan dan cetak struk termal langsung</li>
                </ul>
                <div class="l-tile-shot">
                    <img src="{{ asset($shotPos) }}?v={{ $shotV }}" alt="Layar kasir POS Retail" loading="lazy">
                </div>
            </article>

            {{-- Feature 2: Inventori --}}
            <article class="l-tile mid dark reveal reveal-d1" id="inventori">
                <div class="l-tile-head">
                    <div>
                        <h3 class="l-h3">Kontrol stok real-time</h3>
                        <p>Stok selalu akurat dengan stock opname berkala, mutasi tercatat, dan transfer antar outlet. Peringatan otomatis saat stok di bawah minimum.</p>
                    </div>
                    <span class="l-tile-icon"><x-ti name="bell" class="w-5 h-5" /></span>
                </div>
                <ul class="l-checks">
                    <li><span class="l-check"><x-ti name="check" class="w-3 h-3" /></span> Stock opname dengan approval workflow</li>
                    <li><span class="l-check"><x-ti name="check" class="w-3 h-3" /></span> Mutasi stok lengkap dengan audit trail</li>
                    <li><span class="l-check"><x-ti name="check" class="w-3 h-3" /></span> Transfer stok antar outlet</li>
                    <li><span class="l-check"><x-ti name="check" class="w-3 h-3" /></span> Alert stok minimum dan overstock</li>
                </ul>
                <div class="l-tile-shot">
                    <img src="{{ asset($shotStock) }}?v={{ $shotV }}" alt="Halaman stok dan stock opname POS Retail" loading="lazy">
                </div>
            </article>

            {{-- Feature 3: Master Data --}}
            <article class="l-tile third tint reveal" id="master-data">
                <div class="l-tile-head">
                    <div>
                        <h3 class="l-h3">Kelola semua data master</h3>
                        <p>Outlet, kategori, brand, produk bervarian, pelanggan, supplier, dan metode pembayaran tersusun rapi dalam satu tempat.</p>
                    </div>
                    <span class="l-tile-icon"><x-ti name="package" class="w-5 h-5" /></span>
                </div>
                <ul class="l-checks">
                    <li><span class="l-check"><x-ti name="check" class="w-3 h-3" /></span> Produk dengan varian warna, ukuran, rasa</li>
                    <li><span class="l-check"><x-ti name="check" class="w-3 h-3" /></span> Multi-harga: eceran, grosir, member</li>
                    <li><span class="l-check"><x-ti name="check" class="w-3 h-3" /></span> Grup pelanggan dengan diskon otomatis</li>
                </ul>
                <div class="l-tile-shot">
                    <img src="{{ asset($shotProducts) }}?v={{ $shotV }}" alt="Manajemen produk POS Retail" loading="lazy">
                </div>
            </article>

            {{-- Feature 4: Purchase Order --}}
            <article class="l-tile third reveal reveal-d1" id="pembelian">
                <div class="l-tile-head">
                    <div>
                        <h3 class="l-h3">Purchase order terintegrasi</h3>
                        <p>Buat PO ke supplier dan lacak statusnya. Stok otomatis bertambah saat barang diterima.</p>
                    </div>
                    <span class="l-tile-icon"><x-ti name="clipboard-list" class="w-5 h-5" /></span>
                </div>
                <ul class="l-checks">
                    <li><span class="l-check"><x-ti name="check" class="w-3 h-3" /></span> Workflow PO: Draft → Diproses → Diterima</li>
                    <li><span class="l-check"><x-ti name="check" class="w-3 h-3" /></span> Auto-update stok saat PO diterima</li>
                    <li><span class="l-check"><x-ti name="check" class="w-3 h-3" /></span> Riwayat harga beli per produk &amp; supplier</li>
                </ul>
                <div class="l-tile-shot">
                    <img src="{{ asset($shotPurchase) }}?v={{ $shotV }}" alt="Purchase order POS Retail" loading="lazy">
                </div>
            </article>

            {{-- Feature 5: Loyalitas --}}
            <article class="l-tile third reveal reveal-d2" id="loyalitas">
                <div class="l-tile-head">
                    <div>
                        <h3 class="l-h3">Retensi pelanggan otomatis</h3>
                        <p>Setiap transaksi menghasilkan poin loyalitas. Pelanggan bisa menukar poin dengan reward dan naik grup otomatis.</p>
                    </div>
                    <span class="l-tile-icon"><x-ti name="heart" class="w-5 h-5" /></span>
                </div>
                <ul class="l-checks">
                    <li><span class="l-check"><x-ti name="check" class="w-3 h-3" /></span> Poin otomatis per transaksi</li>
                    <li><span class="l-check"><x-ti name="check" class="w-3 h-3" /></span> Katalog reward dengan harga poin</li>
                    <li><span class="l-check"><x-ti name="check" class="w-3 h-3" /></span> Auto-upgrade grup pelanggan</li>
                </ul>
                <div class="l-tile-shot">
                    <img src="{{ asset($shotLoyalty) }}?v={{ $shotV }}" alt="Program loyalitas POS Retail" loading="lazy">
                </div>
            </article>

            {{-- Feature 6: Laporan --}}
            <article class="l-tile full reveal" id="laporan">
                <div class="l-tile-inner">
                    <div>
                        <div class="l-tile-head">
                            <div>
                                <h3 class="l-h3">Laporan &amp; analisis lengkap</h3>
                                <p>Laporan penjualan, pembelian, inventori, dan loyalitas dengan chart interaktif, filter outlet, rentang tanggal, serta export PDF &amp; Excel.</p>
                            </div>
                            <span class="l-tile-icon"><x-ti name="chart-bar" class="w-5 h-5" /></span>
                        </div>
                        <ul class="l-checks">
                            <li><span class="l-check"><x-ti name="check" class="w-3 h-3" /></span> Chart penjualan harian, mingguan, bulanan</li>
                            <li><span class="l-check"><x-ti name="check" class="w-3 h-3" /></span> Top produk berdasarkan kuantitas &amp; omzet</li>
                            <li><span class="l-check"><x-ti name="check" class="w-3 h-3" /></span> Laporan stok: menipis, overstock, akurasi opname</li>
                            <li><span class="l-check"><x-ti name="check" class="w-3 h-3" /></span> Export PDF &amp; Excel</li>
                        </ul>
                    </div>
                    <div class="l-tile-shot" style="margin-top:0;">
                        <img src="{{ asset($shotReport) }}?v={{ $shotV }}" alt="Laporan penjualan POS Retail" loading="lazy">
                    </div>
                </div>
            </article>
        </div>
    </div>
</section>

{{-- PROBLEM / SOLUTION --}}
<section class="l-section">
    <div class="l-wrap">
        <div class="l-section-head reveal">
            <h2 class="l-h2">Dari catatan manual ke sistem terintegrasi</h2>
            <p>Beralih dari Excel, buku catatan, dan kalkulator ke sistem POS yang rapi dan otomatis.</p>
        </div>
        <div class="l-compare">
            <div class="l-compare-panel before reveal">
                <h3 class="l-compare-title"><span class="l-compare-badge"><x-ti name="circle-x" class="w-4 h-4" /></span> Sebelum POS Retail</h3>
                <ul class="l-compare-list">
                    <li><x-ti name="circle-x" class="w-4 h-4" /><span>Catat transaksi manual di buku, rawan hilang dan salah hitung</span></li>
                    <li><x-ti name="circle-x" class="w-4 h-4" /><span>Stok tidak real-time, sering kehabisan barang tanpa tahu</span></li>
                    <li><x-ti name="circle-x" class="w-4 h-4" /><span>Laporan dibuat manual dari tumpukan nota, butuh berjam-jam</span></li>
                    <li><x-ti name="circle-x" class="w-4 h-4" /><span>Tidak tahu produk mana yang paling laris</span></li>
                    <li><x-ti name="circle-x" class="w-4 h-4" /><span>Pelanggan loyal tidak tercatat, tidak ada program rewards</span></li>
                </ul>
            </div>
            <div class="l-compare-panel after reveal reveal-d1">
                <h3 class="l-compare-title"><span class="l-compare-badge"><x-ti name="check" class="w-4 h-4" /></span> Dengan POS Retail</h3>
                <ul class="l-compare-list">
                    <li><x-ti name="circle-check" class="w-4 h-4" /><span>Transaksi tercatat digital, akurat, cepat, dan tidak bisa hilang</span></li>
                    <li><x-ti name="circle-check" class="w-4 h-4" /><span>Stok real-time dengan alert otomatis saat di bawah minimum</span></li>
                    <li><x-ti name="circle-check" class="w-4 h-4" /><span>Laporan otomatis: revenue, top produk, mutasi stok siap kapan saja</span></li>
                    <li><x-ti name="circle-check" class="w-4 h-4" /><span>Analisis penjualan, tahu produk terlaris dan tren pembelian</span></li>
                    <li><x-ti name="circle-check" class="w-4 h-4" /><span>Program loyalitas otomatis dengan poin dan reward</span></li>
                </ul>
            </div>
        </div>
    </div>
</section>

{{-- STATS --}}
@if($showStats)
<section class="l-stats">
    <div class="l-wrap l-stats-inner">
        <div class="l-stats-head reveal">
            <h2 class="l-h2">Percaya Kami</h2>
            <p>Dibangun untuk skala retail: ribuan transaksi, data real-time, tanpa hambatan.</p>
        </div>
        <div class="l-stat-grid reveal reveal-d1">
            <div class="l-stat">
                <div class="l-stat-value"><span class="counter" data-target="{{ $stat1 }}">0</span>+</div>
                <div class="l-stat-label">Transaksi per Hari</div>
            </div>
            <div class="l-stat">
                <div class="l-stat-value"><span class="counter" data-target="{{ $stat2 }}">0</span>+</div>
                <div class="l-stat-label">Outlet Terhubung</div>
            </div>
            <div class="l-stat">
                <div class="l-stat-value"><span class="counter" data-target="{{ $stat3 }}" data-suffix="k">0</span>+</div>
                <div class="l-stat-label">Produk Terkelola</div>
            </div>
            <div class="l-stat">
                <div class="l-stat-value"><span class="counter" data-target="{{ $stat4 }}">0</span>.<small>9%</small></div>
                <div class="l-stat-label">Server Uptime</div>
            </div>
        </div>
    </div>
</section>
@endif

{{-- TESTIMONIALS --}}
@if($showTestimonials)
<section class="l-section">
    <div class="l-wrap">
        <div class="l-section-head reveal">
            <h2 class="l-h2">Apa Kata Mereka</h2>
            <p>Pemilik toko retail yang sudah merasakan kemudahan POS Retail.</p>
        </div>
        <div class="l-quotes">
            <div class="l-quote featured reveal">
                <div class="l-stars" aria-label="5 dari 5 bintang">
                    <x-ti name="star-filled" class="w-4 h-4" /><x-ti name="star-filled" class="w-4 h-4" /><x-ti name="star-filled" class="w-4 h-4" /><x-ti name="star-filled" class="w-4 h-4" /><x-ti name="star-filled" class="w-4 h-4" />
                </div>
                <p>&ldquo;Saya punya 4 outlet alat tulis. Dulu harus cek stok satu per satu lewat WhatsApp. Sekarang semua real-time di POS Retail. Laporan penjualan tinggal klik.&rdquo;</p>
                <div class="l-person">
                    <span class="l-avatar">BW</span>
                    <div><strong>Budi Widodo</strong><span>Pemilik, Toko ATK Lancar Jaya — Yogyakarta</span></div>
                </div>
            </div>
            <div class="l-quote reveal reveal-d1">
                <div class="l-stars" aria-label="5 dari 5 bintang">
                    <x-ti name="star-filled" class="w-4 h-4" /><x-ti name="star-filled" class="w-4 h-4" /><x-ti name="star-filled" class="w-4 h-4" /><x-ti name="star-filled" class="w-4 h-4" /><x-ti name="star-filled" class="w-4 h-4" />
                </div>
                <p>&ldquo;Fitur loyalitas poin bikin pelanggan saya balik terus. Sejak pakai POS Retail, repeat customer naik 40%. Anak kasir juga happy, transaksi jadi cepet.&rdquo;</p>
                <div class="l-person">
                    <span class="l-avatar" style="background: var(--l-teal);">SA</span>
                    <div><strong>Sari Anggraini</strong><span>Owner, Sari Kosmetik — Bandung</span></div>
                </div>
            </div>
            <div class="l-quote reveal reveal-d2">
                <div class="l-stars" aria-label="5 dari 5 bintang">
                    <x-ti name="star-filled" class="w-4 h-4" /><x-ti name="star-filled" class="w-4 h-4" /><x-ti name="star-filled" class="w-4 h-4" /><x-ti name="star-filled" class="w-4 h-4" /><x-ti name="star-filled" class="w-4 h-4" />
                </div>
                <p>&ldquo;Fitur multi-outlet-nya juara. Saya bisa pantau 6 toko HP sekaligus dari rumah. Purchase order langsung terintegrasi stok. Gak ada lagi human error.&rdquo;</p>
                <div class="l-person">
                    <span class="l-avatar" style="background: var(--l-amber);">RH</span>
                    <div><strong>Rizky Hermawan</strong><span>Owner, Rizky Cell — Surabaya</span></div>
                </div>
            </div>
        </div>
    </div>
</section>
@endif

{{-- PRESS --}}
@if($showPress)
<section class="l-section l-section-tint">
    <div class="l-wrap">
        <div class="l-section-head reveal">
            <h2 class="l-h2">Diliput Oleh</h2>
            <p>Kami bangga POS Retail diliput oleh media teknologi terkemuka di Indonesia.</p>
        </div>
        <div class="l-press-grid reveal">
            <div class="l-press-item">
                <div class="l-press-word">Daily<em>Social</em>.id</div>
                <p>&ldquo;Sistem POS buatan lokal yang layak diperhitungkan&rdquo;</p>
                <span>12 Maret 2025</span>
            </div>
            <div class="l-press-item">
                <div class="l-press-word">Tech<em>In</em>Asia</div>
                <p>&ldquo;Startup POS lokal yang membawa revolusi retail UMKM&rdquo;</p>
                <span>28 Januari 2025</span>
            </div>
            <div class="l-press-item">
                <div class="l-press-word">Deal<em>Street</em>Asia</div>
                <p>&ldquo;Solusi digital untuk warung dan toko di seluruh Indonesia&rdquo;</p>
                <span>5 November 2024</span>
            </div>
            <div class="l-press-item">
                <div class="l-press-word">Hybrid<em>.co.id</em></div>
                <p>&ldquo;POS gratis dengan fitur premium, apakah mungkin?&rdquo;</p>
                <span>19 September 2024</span>
            </div>
        </div>
    </div>
</section>
@endif

{{-- FAQ --}}
@if($showFaq)
<section class="l-section">
    <div class="l-wrap l-faq-grid">
        <div class="l-faq-aside reveal">
            <h2 class="l-h2">Pertanyaan Umum</h2>
            <p>Hal-hal yang sering ditanyakan tentang POS Retail. Tidak menemukan jawaban yang dicari?</p>
            <a class="l-faq-link" href="/contact">Hubungi tim kami <x-ti name="arrow-right" class="w-4 h-4" /></a>
        </div>
        <div class="l-faq-list reveal reveal-d1">
            <details class="l-faq-item" open>
                <summary>Apa bedanya POS Retail dengan aplikasi kasir lainnya? <x-ti name="chevron-down" class="w-4 h-4" /></summary>
                <div class="l-faq-answer">POS Retail dibangun khusus untuk toko retail Indonesia dengan fokus pada multi-outlet, inventori real-time, purchase order, dan program loyalitas. Bukan hanya mencatat transaksi, tetapi mengelola seluruh aspek bisnis retail: data master, stok, pembelian ke supplier, hingga analisis penjualan dan laporan keuangan.</div>
            </details>
            <details class="l-faq-item">
                <summary>Apakah POS Retail bisa digunakan untuk banyak outlet? <x-ti name="chevron-down" class="w-4 h-4" /></summary>
                <div class="l-faq-answer">Ya, POS Retail dirancang untuk multi-outlet. Setiap outlet memiliki data stok, transaksi, dan laporan yang terpisah namun bisa dipantau dari satu dashboard pusat. Transfer stok antar outlet juga didukung. Paket Growth mendukung hingga 5 outlet, dan paket Enterprise tanpa batas.</div>
            </details>
            <details class="l-faq-item">
                <summary>Metode pembayaran apa saja yang didukung? <x-ti name="chevron-down" class="w-4 h-4" /></summary>
                <div class="l-faq-answer">POS Retail mendukung multi-pembayaran dalam satu transaksi: Tunai, Debit/Kartu, QR, dan Transfer Bank. Anda juga bisa menambah metode pembayaran kustom seperti voucher atau kredit toko. Sistem otomatis menghitung total, diskon, pajak, dan kembalian.</div>
            </details>
            <details class="l-faq-item">
                <summary>Apakah data saya aman? Bagaimana backup datanya? <x-ti name="chevron-down" class="w-4 h-4" /></summary>
                <div class="l-faq-answer">Keamanan data adalah prioritas kami. POS Retail menggunakan Laravel dengan enkripsi data, audit trail untuk setiap perubahan, dan role-based access control. Backup database bisa dijadwalkan harian otomatis. Untuk deployment on-premise, data 100% di server Anda sendiri.</div>
            </details>
            <details class="l-faq-item">
                <summary>Apakah ada aplikasi mobile untuk kasir? <x-ti name="chevron-down" class="w-4 h-4" /></summary>
                <div class="l-faq-answer">Ya, POS Retail memiliki aplikasi mobile Android yang dibangun dengan Flutter. Aplikasi ini bisa digunakan untuk transaksi kasir mobile, scan barcode via kamera HP, cek stok cepat, dan approval purchase order. Cocok untuk outlet kecil yang tidak ingin investasi hardware PC.</div>
            </details>
        </div>
    </div>
</section>
@endif

{{-- DEMO ACCOUNTS --}}
@if(\App\Support\DemoMode::enabled())
<section id="demo" class="l-section l-section-tint">
    <div class="l-wrap">
        <div class="l-section-head center reveal">
            <h2 class="l-h2">Coba langsung — akun demo</h2>
            <p>Login ke panel admin dan eksplor semua fitur. Data demo siap untuk dicoba.</p>
        </div>
        <div class="l-demo-table-wrap reveal reveal-d1">
            <table class="l-demo-table">
                <thead>
                    <tr>
                        <th>Role</th>
                        <th>Email</th>
                        <th>Password</th>
                        <th>Cakupan</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td><span class="l-demo-role">Owner</span></td>
                        <td><span class="l-mono">owner@pos-retail.test</span></td>
                        <td><span class="l-mono">password</span></td>
                        <td>Akses penuh — semua outlet, laporan, pengaturan sistem</td>
                    </tr>
                    <tr>
                        <td><span class="l-demo-role">Admin</span></td>
                        <td><span class="l-mono">admin@pos-retail.test</span></td>
                        <td><span class="l-mono">password</span></td>
                        <td>Kelola data master, transaksi, inventori, laporan</td>
                    </tr>
                    <tr>
                        <td><span class="l-demo-role">Manager</span></td>
                        <td><span class="l-mono">manager@pos-retail.test</span></td>
                        <td><span class="l-mono">password</span></td>
                        <td>Kelola data master, laporan, approval transaksi, tim</td>
                    </tr>
                    <tr>
                        <td><span class="l-demo-role">Kasir</span></td>
                        <td><span class="l-mono">kasir@pos-retail.test</span></td>
                        <td><span class="l-mono">password</span></td>
                        <td>Transaksi penjualan, scan barcode, cetak struk</td>
                    </tr>
                    <tr>
                        <td><span class="l-demo-role">Gudang</span></td>
                        <td><span class="l-mono">gudang@pos-retail.test</span></td>
                        <td><span class="l-mono">password</span></td>
                        <td>Kelola stok, stock opname, PO, transfer stok</td>
                    </tr>
                </tbody>
            </table>
        </div>
        <div class="reveal reveal-d2" style="text-align: center; margin-top: 2.25rem;">
            <a href="/login" class="l-btn l-btn-primary">Login ke Admin Panel <x-ti name="arrow-right" class="w-4 h-4" /></a>
        </div>
    </div>
</section>
@endif

{{-- PRICING --}}
@if($showPricing)
<section id="harga" class="l-section l-section-tint">
    <div class="l-wrap">
        <div class="l-section-head center reveal">
            <h2 class="l-h2">Harga yang transparan</h2>
            <p>Pilih paket yang sesuai dengan skala bisnis Anda. Upgrade kapan saja.</p>
        </div>
        <div class="l-pricing">
            <div class="l-plan reveal">
                <div class="l-plan-top">
                    <h3>Starter</h3>
                    <p class="plan-desc">Untuk toko kecil dengan 1 outlet</p>
                </div>
                <div class="l-price"><strong>Rp 0</strong><span>/bulan</span></div>
                <ul>
                    <li><x-ti name="check" class="w-4 h-4" /> 1 Outlet</li>
                    <li><x-ti name="check" class="w-4 h-4" /> 3 User</li>
                    <li><x-ti name="check" class="w-4 h-4" /> 500 Produk</li>
                    <li><x-ti name="check" class="w-4 h-4" /> Transaksi Unlimited</li>
                    <li><x-ti name="check" class="w-4 h-4" /> Laporan Dasar</li>
                    <li class="off"><x-ti name="check" class="w-4 h-4" /> Loyalitas Poin</li>
                    <li class="off"><x-ti name="check" class="w-4 h-4" /> Multi-outlet</li>
                </ul>
                <a href="/docs" class="l-btn l-btn-ghost">Mulai Gratis</a>
            </div>
            <div class="l-plan featured reveal reveal-d1">
                <div class="l-plan-top">
                    <span class="l-plan-tag">Paling dipilih</span>
                    <h3>Growth</h3>
                    <p class="plan-desc">Untuk toko berkembang dengan multi-outlet</p>
                </div>
                <div class="l-price"><strong>Rp 299K</strong><span>/bulan</span></div>
                <ul>
                    <li><x-ti name="check" class="w-4 h-4" /> 5 Outlet</li>
                    <li><x-ti name="check" class="w-4 h-4" /> 10 User</li>
                    <li><x-ti name="check" class="w-4 h-4" /> 5.000 Produk</li>
                    <li><x-ti name="check" class="w-4 h-4" /> Laporan &amp; Chart Interaktif</li>
                    <li><x-ti name="check" class="w-4 h-4" /> Loyalitas Poin</li>
                    <li><x-ti name="check" class="w-4 h-4" /> Multi-outlet</li>
                    <li><x-ti name="check" class="w-4 h-4" /> Export PDF &amp; Excel</li>
                </ul>
                <a href="/docs" class="l-btn l-btn-primary">Coba 14 Hari Gratis</a>
            </div>
            <div class="l-plan reveal reveal-d2">
                <div class="l-plan-top">
                    <h3>Enterprise</h3>
                    <p class="plan-desc">Untuk jaringan retail besar</p>
                </div>
                <div class="l-price"><strong>Custom</strong></div>
                <ul>
                    <li><x-ti name="check" class="w-4 h-4" /> Outlet Unlimited</li>
                    <li><x-ti name="check" class="w-4 h-4" /> User Unlimited</li>
                    <li><x-ti name="check" class="w-4 h-4" /> Semua Fitur Growth</li>
                    <li><x-ti name="check" class="w-4 h-4" /> API Access</li>
                    <li><x-ti name="check" class="w-4 h-4" /> Whitelabel / Rebrand</li>
                    <li><x-ti name="check" class="w-4 h-4" /> Priority Support</li>
                    <li><x-ti name="check" class="w-4 h-4" /> Custom Development</li>
                </ul>
                <a href="/docs" class="l-btn l-btn-ghost">Hubungi Kami</a>
            </div>
        </div>
    </div>
</section>
@endif

{{-- FINAL CTA --}}
<section class="l-final">
    <div class="l-wrap l-final-inner reveal">
        <h2>Siap transformasi toko Anda?</h2>
        <p>Dari catatan manual ke sistem POS modern. Mulai gratis, upgrade sesuai kebutuhan.</p>
        <div class="l-cta-row">
            <a href="/docs" class="l-btn l-btn-light"><x-ti name="book" class="w-4 h-4" /> Lihat Dokumentasi</a>
            <a href="/login" class="l-btn l-btn-outline-light">Coba Demo Live <x-ti name="arrow-right" class="w-4 h-4" /></a>
        </div>
    </div>
</section>
</main>

{{-- FOOTER --}}
<footer class="l-footer">
    <div class="l-wrap">
        <div class="l-footer-grid">
            <div>
                <a href="/" class="l-footer-brand">
                    @if($logoUrl)
                        <img src="{{ $logoUrl }}" alt="{{ $appName }}">
                    @else
                        <span class="l-footer-brand-mark"><x-ti name="building-store" class="w-4 h-4" /></span>
                    @endif
                    {{ $appName }}
                </a>
                <p>Sistem kasir modern untuk toko retail Indonesia. Dibangun dengan Laravel.</p>
                @if(!empty($socialLinks))
                <div class="l-socials">
                    @foreach($socialLinks as $soc)
                        <a href="{{ $soc['url'] }}" target="_blank" rel="noopener" aria-label="{{ $soc['label'] ?? 'Sosial media' }}">
                            <x-ti :name="$socialIcon($soc['label'] ?? '')" class="w-4 h-4" />
                        </a>
                    @endforeach
                </div>
                @endif
            </div>
            <div>
                <h4>Menu</h4>
                <x-cms-menu location="footer" class="contents" link-class="">
                    <ul>
                        <li><a href="/">Beranda</a></li>
                        <li><a href="#fitur">Fitur</a></li>
                        @if($showPricing)<li><a href="#harga">Harga</a></li>@endif
                        <li><a href="/docs">Dokumentasi</a></li>
                    </ul>
                </x-cms-menu>
            </div>
            <div>
                <h4>Akses</h4>
                <ul>
                    <li><a href="/login">Login Admin</a></li>
                    <li><a href="/docs">Tutorial Lengkap</a></li>
                    <li><a href="/sitemap.xml">Sitemap</a></li>
                    @if(\App\Support\DemoMode::enabled())
                    <li><a href="#demo">Akun Demo</a></li>
                    @endif
                </ul>
            </div>
            <div>
                <h4>Legal</h4>
                <ul>
                    <li><a href="/privacy">Kebijakan Privasi</a></li>
                    <li><a href="/terms">Syarat &amp; Ketentuan</a></li>
                    <li><a href="/contact">Kontak</a></li>
                    <li><a href="/faq">FAQ</a></li>
                </ul>
            </div>
        </div>
        <div class="l-footer-bottom">
            <span>&copy; {{ date('Y') }} {{ $appName }}. Seluruh hak cipta dilindungi.</span>
            <span>Dibangun di Indonesia</span>
        </div>
    </div>
</footer>

@include('components.purchase-cta')

<script>
(function () {
    var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    // Reveal on scroll, sekali saja.
    var reveals = document.querySelectorAll('.reveal');
    if (reduce || !('IntersectionObserver' in window)) {
        reveals.forEach(function (el) { el.classList.add('is-visible'); });
    } else {
        var ro = new IntersectionObserver(function (entries) {
            entries.forEach(function (entry) {
                if (entry.isIntersecting) {
                    entry.target.classList.add('is-visible');
                    ro.unobserve(entry.target);
                }
            });
        }, { threshold: 0.12, rootMargin: '0px 0px -40px 0px' });
        reveals.forEach(function (el) { ro.observe(el); });
    }

    // Counter angka statistik.
    function runCounter(el) {
        if (el.dataset.done) return;
        el.dataset.done = '1';
        var target = parseInt(el.dataset.target || '0', 10);
        var suffix = el.dataset.suffix || '';
        if (reduce) { el.textContent = target.toLocaleString('id-ID') + suffix; return; }
        var start = performance.now();
        var duration = 1400;
        function frame(now) {
            var p = Math.min(1, (now - start) / duration);
            var eased = 1 - Math.pow(1 - p, 3);
            el.textContent = Math.round(target * eased).toLocaleString('id-ID') + suffix;
            if (p < 1) requestAnimationFrame(frame);
        }
        requestAnimationFrame(frame);
    }
    var counters = document.querySelectorAll('.counter');
    if ('IntersectionObserver' in window) {
        var co = new IntersectionObserver(function (entries) {
            entries.forEach(function (entry) {
                if (entry.isIntersecting) { runCounter(entry.target); co.unobserve(entry.target); }
            });
        }, { threshold: 0.4 });
        counters.forEach(function (el) { co.observe(el); });
    } else {
        counters.forEach(runCounter);
    }
})();
</script>
<script>
    if ('serviceWorker' in navigator) {
        navigator.serviceWorker.register('/sw.js').catch(function (err) {
            console.log('PWA Service Worker failed:', err);
        });
    }
</script>
</body>
</html>
