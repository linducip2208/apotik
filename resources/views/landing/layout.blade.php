@php
    $settings = $settings ?? [];
    $publishedPages = $publishedPages ?? collect();
    $announcements = $announcements ?? collect();
    $headerMenu = $headerMenu ?? collect();
    $footerMenu = $footerMenu ?? collect();
    $branches = $branches ?? collect();
    $navItems = $headerMenu->isNotEmpty()
        ? $headerMenu
        : collect([
            (object) ['label' => 'Beranda', 'url' => '/', 'target' => '_self'],
            (object) ['label' => 'Fitur', 'url' => '/#fitur', 'target' => '_self'],
            (object) ['label' => 'Artikel', 'url' => '/artikel', 'target' => '_self'],
            (object) ['label' => 'FAQ', 'url' => '/#faq', 'target' => '_self'],
        ]);
    $footerItems = $footerMenu->isNotEmpty()
        ? $footerMenu
        : collect([
            (object) ['label' => 'Beranda', 'url' => '/', 'target' => '_self'],
            (object) ['label' => 'Artikel', 'url' => '/artikel', 'target' => '_self'],
            (object) ['label' => 'Kontak', 'url' => '/#kontak', 'target' => '_self'],
        ]);
    $siteName = $settings['site_name'] ?? 'Pharma POS';
    $ctaLabel = auth()->check() ? 'Buka Dashboard Apotek' : ($settings['hero_primary_label'] ?? 'Masuk ke POS Apotek');
    $ctaUrl = \App\Services\Cms\CmsContentService::resolveCtaUrl($settings['hero_primary_url'] ?? '/login');
    $metaDescription = $settings['meta_description'] ?? '';
    $whatsapp = preg_replace('/\D+/', '', (string) ($settings['contact_whatsapp'] ?? ''));
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', $settings['meta_title'] ?? $siteName)</title>
    <meta name="description" content="@yield('meta_description', $metaDescription)">
    <meta name="theme-color" content="#0f766e">
    <link rel="icon" href="{{ asset('favicon.svg') }}">
    <script>document.documentElement.classList.add('js');</script>
    @fonts
    @vite(['resources/css/portal.css', 'resources/js/portal.js'])
    @stack('head')
</head>
<body class="landing-body bg-[#f6faf8] font-sans text-[#12312c] antialiased selection:bg-[#cdebe2] selection:text-[#0b2a25]">
    <a href="#konten" class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-50 focus:rounded-lg focus:bg-[#0b2a25] focus:px-4 focus:py-2 focus:text-sm focus:font-semibold focus:text-white">Lewati navigasi</a>

    @foreach($announcements as $announcement)
    <div class="bg-[#0b2a25] px-4 py-2 text-center text-xs font-medium text-[#d8ede6]">
        @if($announcement->link_url)
        <a href="{{ $announcement->link_url }}" class="underline decoration-[#6fb8a8] underline-offset-2 hover:text-white">{{ $announcement->title }}</a>
        @else
        <span>{{ $announcement->title }}</span>
        @endif
        @if($announcement->subtitle)<span class="mx-2 text-[#8fbcb0]">·</span><span>{{ $announcement->subtitle }}</span>@endif
    </div>
    @endforeach

    <header class="sticky top-0 z-40 border-b border-[#dbe8e3]/80 bg-[#f6faf8]/90 backdrop-blur-lg">
        <div class="mx-auto flex h-16 max-w-[1180px] items-center justify-between gap-6 px-5 sm:px-8">
            <a href="{{ url('/') }}" class="flex min-w-0 items-center gap-2.5" aria-label="{{ $siteName }} - Beranda">
                <span class="grid h-9 w-9 shrink-0 place-items-center rounded-xl bg-[#0f766e] text-white shadow-sm">
                    <x-ti name="heart" class="h-5 w-5" />
                </span>
                <span class="truncate font-display text-[1.05rem] font-semibold tracking-[-0.02em] text-[#0b2a25]">{{ $siteName }}</span>
            </a>

            <nav class="hidden items-center gap-7 text-sm font-medium text-[#3f5e57] lg:flex" aria-label="Navigasi utama">
                @foreach($navItems as $item)
                    @php($href = str_starts_with((string) $item->url, 'http') ? $item->url : url($item->url))
                    <a class="transition hover:text-[#0f766e]" href="{{ $href }}" @if(($item->target ?? '_self') === '_blank') target="_blank" rel="noopener" @endif>{{ $item->label }}</a>
                @endforeach
            </nav>

            <div class="flex items-center gap-2">
                <a href="{{ $ctaUrl }}" class="hidden items-center gap-2 rounded-lg bg-[#0f766e] px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-[#0b5f59] active:translate-y-px sm:inline-flex">
                    {{ $ctaLabel }}
                    <x-ti name="arrow-right" class="h-4 w-4" />
                </a>
                <details class="relative lg:hidden">
                    <summary class="grid h-10 w-10 cursor-pointer list-none place-items-center rounded-lg border border-[#cfe0da] bg-white text-[#12312c]" aria-label="Buka menu">
                        <x-ti name="menu" class="h-5 w-5" />
                    </summary>
                    <div class="absolute right-0 mt-2 w-56 rounded-xl border border-[#dbe8e3] bg-white p-2 shadow-xl">
                        @foreach($navItems as $item)
                            @php($href = str_starts_with((string) $item->url, 'http') ? $item->url : url($item->url))
                            <a class="block rounded-lg px-3 py-2 text-sm font-medium text-[#12312c] hover:bg-[#eef7f3]" href="{{ $href }}" @if(($item->target ?? '_self') === '_blank') target="_blank" rel="noopener" @endif>{{ $item->label }}</a>
                        @endforeach
                        <a class="mt-1 flex items-center justify-between rounded-lg bg-[#0f766e] px-3 py-2 text-sm font-semibold text-white" href="{{ $ctaUrl }}">
                            {{ $ctaLabel }}
                            <x-ti name="arrow-right" class="h-4 w-4" />
                        </a>
                    </div>
                </details>
            </div>
        </div>
    </header>

    <main id="konten">
        @yield('content')
    </main>

    <footer class="border-t border-[#dbe8e3] bg-[#f6faf8]">
        <div class="mx-auto grid max-w-[1180px] gap-10 px-5 py-14 sm:px-8 lg:grid-cols-[1.3fr_.7fr_.7fr_1fr]">
            <div>
                <a href="{{ url('/') }}" class="inline-flex items-center gap-2.5">
                    <span class="grid h-9 w-9 place-items-center rounded-xl bg-[#0f766e] text-white">
                        <x-ti name="heart" class="h-5 w-5" />
                    </span>
                    <span class="font-display text-lg font-semibold tracking-[-0.02em] text-[#0b2a25]">{{ $siteName }}</span>
                </a>
                <p class="mt-4 max-w-sm text-sm leading-6 text-[#52645f]">{{ $settings['footer_description'] ?? '' }}</p>
                @if(!empty($settings['contact_address']))
                <p class="mt-4 flex items-start gap-2 text-sm leading-6 text-[#52645f]">
                    <x-ti name="map-pin" class="mt-0.5 h-4 w-4 shrink-0 text-[#0f766e]" />
                    <span>{{ $settings['contact_address'] }}</span>
                </p>
                @endif
            </div>

            <div>
                <h2 class="text-sm font-semibold text-[#0b2a25]">Navigasi</h2>
                <ul class="mt-4 space-y-2.5 text-sm text-[#52645f]">
                    @foreach($footerItems as $item)
                        @php($href = str_starts_with((string) $item->url, 'http') ? $item->url : url($item->url))
                        <li><a class="transition hover:text-[#0f766e]" href="{{ $href }}" @if(($item->target ?? '_self') === '_blank') target="_blank" rel="noopener" @endif>{{ $item->label }}</a></li>
                    @endforeach
                </ul>
            </div>

            <div>
                <h2 class="text-sm font-semibold text-[#0b2a25]">Halaman</h2>
                <ul class="mt-4 space-y-2.5 text-sm text-[#52645f]">
                    @forelse($publishedPages as $page)
                        <li><a class="transition hover:text-[#0f766e]" href="{{ route('pages.show', $page->slug) }}">{{ $page->title }}</a></li>
                    @empty
                        <li class="text-[#7a908a]">Belum ada halaman.</li>
                    @endforelse
                    @foreach($branches as $branch)
                        <li><a class="transition hover:text-[#0f766e]" href="{{ route('branches.show', $branch->slug) }}">{{ $branch->name }}</a></li>
                    @endforeach
                </ul>
            </div>

            <div>
                <h2 class="text-sm font-semibold text-[#0b2a25]">Kontak</h2>
                <ul class="mt-4 space-y-2.5 text-sm text-[#52645f]">
                    @if(!empty($settings['contact_email']))
                    <li><a class="inline-flex items-center gap-2 transition hover:text-[#0f766e]" href="mailto:{{ $settings['contact_email'] }}"><x-ti name="mail" class="h-4 w-4 text-[#0f766e]" />{{ $settings['contact_email'] }}</a></li>
                    @endif
                    @if(!empty($settings['contact_phone']))
                    <li><span class="inline-flex items-center gap-2"><x-ti name="phone" class="h-4 w-4 text-[#0f766e]" />{{ $settings['contact_phone'] }}</span></li>
                    @endif
                    @if($whatsapp !== '')
                    <li><a class="inline-flex items-center gap-2 transition hover:text-[#0f766e]" href="https://wa.me/{{ $whatsapp }}" target="_blank" rel="noopener"><x-ti name="brand-whatsapp" class="h-4 w-4 text-[#0f766e]" />WhatsApp</a></li>
                    @endif
                </ul>
                @if(!empty($settings['social_instagram']) || !empty($settings['social_facebook']))
                <div class="mt-4 flex items-center gap-2">
                    @if(!empty($settings['social_instagram']))
                    <a class="grid h-9 w-9 place-items-center rounded-lg border border-[#cfe0da] text-[#0f766e] transition hover:bg-white" href="{{ $settings['social_instagram'] }}" target="_blank" rel="noopener" aria-label="Instagram"><x-ti name="brand-instagram" class="h-4 w-4" /></a>
                    @endif
                    @if(!empty($settings['social_facebook']))
                    <a class="grid h-9 w-9 place-items-center rounded-lg border border-[#cfe0da] text-[#0f766e] transition hover:bg-white" href="{{ $settings['social_facebook'] }}" target="_blank" rel="noopener" aria-label="Facebook"><x-ti name="brand-facebook" class="h-4 w-4" /></a>
                    @endif
                </div>
                @endif
            </div>
        </div>
        <div class="border-t border-[#dbe8e3]">
            <div class="mx-auto flex max-w-[1180px] flex-wrap items-center justify-between gap-2 px-5 py-5 text-xs text-[#6b827c] sm:px-8">
                <span>&copy; {{ date('Y') }} {{ $siteName }}. Aplikasi apotek.</span>
                <span class="inline-flex items-center gap-1.5"><span class="h-1.5 w-1.5 rounded-full bg-[#0f766e]"></span>Konten dikelola dengan CMS Pharma POS</span>
            </div>
        </div>
    </footer>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            var items = document.querySelectorAll('.landing-reveal');
            var reduced = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
            if (reduced || !('IntersectionObserver' in window)) {
                items.forEach(function (item) { item.classList.add('is-visible'); });
                return;
            }
            var observer = new IntersectionObserver(function (entries) {
                entries.forEach(function (entry) {
                    if (entry.isIntersecting) {
                        entry.target.classList.add('is-visible');
                        observer.unobserve(entry.target);
                    }
                });
            }, { threshold: 0.1, rootMargin: '0px 0px -30px 0px' });
            items.forEach(function (item) { observer.observe(item); });
        });
    </script>
    @stack('scripts')
</body>
</html>
