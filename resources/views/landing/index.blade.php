@extends('landing.layout', ['settings' => $settings, 'publishedPages' => $publishedPages])

@section('title', $settings['meta_title'] ?? $settings['site_name'])
@section('meta_description', $settings['meta_description'] ?? '')

@push('head')
<meta property="og:title" content="{{ $settings['meta_title'] ?? $settings['site_name'] }}">
<meta property="og:description" content="{{ $settings['meta_description'] ?? '' }}">
<meta property="og:type" content="website">
<script type="application/ld+json">
{!! json_encode([
    '@context' => 'https://schema.org',
    '@type' => 'Pharmacy',
    'name' => $settings['site_name'] ?? 'Pharma POS',
    'description' => $settings['meta_description'] ?? '',
    'email' => $settings['contact_email'] ?? null,
    'telephone' => $settings['contact_phone'] ?? null,
    'address' => $settings['contact_address'] ?? null,
    'url' => url('/'),
], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}
</script>
@endpush

@section('content')
@php
    $heroPrimaryUrl = \App\Services\Cms\CmsContentService::resolveCtaUrl($settings['hero_primary_url'] ?? '/login');
    $heroPrimaryLabel = auth()->check() ? 'Buka Dashboard Apotek' : ($settings['hero_primary_label'] ?? 'Masuk ke POS Apotek');
    $heroSecondaryUrl = $settings['hero_secondary_url'] ?? '#fitur';
    $heroSecondaryLabel = $settings['hero_secondary_label'] ?? 'Lihat Fitur';
    $ctaPrimaryUrl = \App\Services\Cms\CmsContentService::resolveCtaUrl($settings['cta_primary_url'] ?? '/login');
    $ctaPrimaryLabel = auth()->check() ? 'Buka Dashboard Apotek' : ($settings['cta_primary_label'] ?? $heroPrimaryLabel);
    $ab = $activeExperiment ?? null;
    $trackedHeroUrl = $ab ? route('ab.click', ['experiment' => $ab['key'], 'variant' => $ab['variant'], 'next' => $heroPrimaryUrl]) : $heroPrimaryUrl;
    $trackedCtaUrl = $ab ? route('ab.click', ['experiment' => $ab['key'], 'variant' => $ab['variant'], 'next' => $ctaPrimaryUrl]) : $ctaPrimaryUrl;
@endphp

<section class="relative overflow-hidden border-b border-[#dbe8e3]">
    <div class="landing-grid-bg pointer-events-none absolute inset-0"></div>
    <div class="pointer-events-none absolute -right-20 top-8 h-[420px] w-[420px] rounded-full bg-[#d9f3ea] opacity-70 blur-3xl"></div>
    <div class="pointer-events-none absolute -left-24 bottom-0 h-[280px] w-[280px] rounded-full bg-[#e7f4ef] opacity-80 blur-3xl"></div>

    <div class="relative mx-auto grid max-w-[1180px] items-center gap-12 px-5 pb-16 pt-12 sm:px-8 sm:pb-20 sm:pt-16 lg:grid-cols-[1.05fr_.95fr] lg:gap-16 lg:pb-24 lg:pt-20">
        <div>
            <span class="inline-flex items-center gap-2 rounded-full border border-[#c7e3da] bg-white/80 px-3 py-1.5 text-xs font-semibold text-[#0f766e] shadow-sm backdrop-blur">
                <span class="relative flex h-2 w-2">
                    <span class="absolute inline-flex h-full w-full animate-ping rounded-full bg-[#0f766e] opacity-40"></span>
                    <span class="relative inline-flex h-2 w-2 rounded-full bg-[#0f766e]"></span>
                </span>
                {{ $settings['hero_badge'] ?? 'POS Apotik' }}
            </span>

            <h1 class="mt-5 max-w-[12ch] font-display text-[2.65rem] font-semibold leading-[1.04] tracking-[-0.045em] text-[#0b2a25] sm:text-[3.35rem] lg:text-[3.85rem]">
                {{ $settings['hero_title'] ?? 'Kelola apotek tanpa ribet.' }}
            </h1>

            <p class="mt-5 max-w-xl text-base leading-7 text-[#4d665f] sm:text-[1.08rem]">
                {{ $settings['hero_subtitle'] ?? '' }}
            </p>

            <div class="mt-8 flex flex-wrap items-center gap-3">
                <a href="{{ $trackedHeroUrl }}" class="inline-flex min-h-12 items-center gap-2 rounded-xl bg-[#0f766e] px-5 text-sm font-semibold text-white shadow-[0_14px_30px_-16px_rgba(15,118,110,.9)] transition hover:bg-[#0b5f59] active:translate-y-px">
                    {{ $heroPrimaryLabel }}
                    <x-ti name="arrow-right" class="h-4 w-4" />
                </a>
                <a href="{{ $heroSecondaryUrl }}" class="inline-flex min-h-12 items-center gap-2 rounded-xl border border-[#c7ddd5] bg-white/80 px-5 text-sm font-semibold text-[#12312c] transition hover:border-[#0f766e] hover:bg-white active:translate-y-px">
                    {{ $heroSecondaryLabel }}
                </a>
            </div>
        </div>

        <div class="relative mx-auto w-full max-w-[500px] lg:ml-auto">
            <div class="absolute -inset-3 -rotate-2 rounded-[2rem] bg-[#dcefe8]"></div>
            <div class="relative rounded-[1.7rem] border border-[#cfe0da] bg-white p-5 shadow-[0_28px_70px_-38px_rgba(11,42,37,.45)] sm:p-6">
                <div class="flex items-center justify-between gap-3 border-b border-[#e4efea] pb-4">
                    <div class="flex min-w-0 items-center gap-3">
                        <span class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-[#0f766e] text-white">
                            <x-ti name="building-store" class="h-5 w-5" />
                        </span>
                        <div class="min-w-0">
                            <p class="truncate text-sm font-semibold text-[#0b2a25]">Apotek Pusat</p>
                            <p class="text-xs text-[#6b827c]">Pratinjau alur kerja hari ini</p>
                        </div>
                    </div>
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-[#e6f4ee] px-2.5 py-1 text-[11px] font-semibold text-[#0f766e]">
                        <span class="h-1.5 w-1.5 rounded-full bg-[#0f766e]"></span> Sinkron
                    </span>
                </div>

                <div class="mt-4 space-y-2.5">
                    <div class="flex items-center gap-3 rounded-2xl border border-[#e1eee8] bg-[#f8fcfb] p-3">
                        <span class="grid h-9 w-9 shrink-0 place-items-center rounded-xl bg-[#e2f2eb] text-[#0f766e]">
                            <x-ti name="package" class="h-4 w-4" />
                        </span>
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-sm font-semibold text-[#12312c]">Amoxicillin 500 mg</p>
                            <p class="truncate text-xs text-[#6b827c]">Batch A-204 · ED 30 hari</p>
                        </div>
                        <span class="rounded-full bg-[#0f766e] px-2.5 py-1 text-[10px] font-bold text-white">FEFO</span>
                    </div>

                    <div class="flex items-center gap-3 rounded-2xl border border-[#e1eee8] bg-white p-3">
                        <span class="grid h-9 w-9 shrink-0 place-items-center rounded-xl bg-[#eef7f3] text-[#0f766e]">
                            <x-ti name="file-description" class="h-4 w-4" />
                        </span>
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-sm font-semibold text-[#12312c]">Resep R-018 · dr. Anisa</p>
                            <p class="truncate text-xs text-[#6b827c]">Terverifikasi apoteker</p>
                        </div>
                        <span class="rounded-full bg-[#e6f4ee] px-2.5 py-1 text-[10px] font-bold text-[#0f766e]">SIAP</span>
                    </div>

                    <div class="flex items-center gap-3 rounded-2xl border border-[#e1eee8] bg-white p-3">
                        <span class="grid h-9 w-9 shrink-0 place-items-center rounded-xl bg-[#eef7f3] text-[#0f766e]">
                            <x-ti name="clipboard-list" class="h-4 w-4" />
                        </span>
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-sm font-semibold text-[#12312c]">Racikan puyer · 3 bahan</p>
                            <p class="truncate text-xs text-[#6b827c]">Bahan dikonsumsi FEFO</p>
                        </div>
                        <span class="rounded-full bg-[#e6f4ee] px-2.5 py-1 text-[10px] font-bold text-[#0f766e]">SIAP</span>
                    </div>
                </div>

                <div class="mt-4 flex items-center gap-2 rounded-2xl bg-[#0b2a25] px-4 py-3 text-xs font-medium text-[#d8ede6]">
                    <x-ti name="shield-check" class="h-4 w-4 shrink-0 text-[#8dd8c5]" />
                    Semua transaksi tercatat per batch dan outlet.
                </div>
            </div>

            <div class="landing-float absolute -bottom-5 -left-2 hidden items-center gap-2 rounded-2xl border border-[#cfe0da] bg-white px-3.5 py-3 shadow-xl sm:flex">
                <span class="grid h-8 w-8 place-items-center rounded-lg bg-[#e6f4ee] text-[#0f766e]">
                    <x-ti name="chart-bar" class="h-4 w-4" />
                </span>
                <div>
                    <p class="text-xs font-semibold text-[#0b2a25]">Laporan siap ekspor</p>
                    <p class="text-[11px] text-[#6b827c]">PDF &amp; Excel</p>
                </div>
            </div>
        </div>
    </div>

    <div class="relative mx-auto max-w-[1180px] px-5 pb-12 sm:px-8">
        <div class="grid grid-cols-2 gap-px overflow-hidden rounded-2xl border border-[#d6e7e1] bg-[#d6e7e1] md:grid-cols-4">
            @foreach ([
                ['package', 'Batch & FEFO', 'Alokasi kedaluwarsa terdekat'],
                ['file-description', 'Resep & apoteker', 'Verifikasi dan serah parsial'],
                ['building-store', 'Multi-outlet', 'Akses dan stok per cabang'],
                ['chart-bar', 'Laporan lengkap', 'HPP batch dan laba apotek'],
            ] as [$icon, $title, $sub])
            <div class="flex items-center gap-3 bg-[#f9fcfb] px-4 py-4">
                <span class="grid h-9 w-9 shrink-0 place-items-center rounded-lg bg-[#e4f3ed] text-[#0f766e]">
                    <x-ti :name="$icon" class="h-4 w-4" />
                </span>
                <div class="min-w-0">
                    <p class="truncate text-sm font-semibold text-[#12312c]">{{ $title }}</p>
                    <p class="truncate text-xs text-[#6b827c]">{{ $sub }}</p>
                </div>
            </div>
            @endforeach
        </div>
    </div>
</section>

@if($features->isNotEmpty())
<section id="fitur" class="py-20 sm:py-28">
    <div class="mx-auto max-w-[1180px] px-5 sm:px-8">
        <div class="max-w-2xl">
            <h2 class="font-display text-3xl font-semibold tracking-[-0.035em] text-[#0b2a25] sm:text-[2.55rem] sm:leading-[1.08]">{{ $settings['features_title'] ?? 'Fitur apotek' }}</h2>
            <p class="mt-4 text-base leading-7 text-[#52645f]">{{ $settings['features_subtitle'] ?? '' }}</p>
        </div>

        <div class="mt-12 grid gap-4 md:grid-cols-2 lg:grid-cols-3">
            @foreach($features as $feature)
                @php
                    $variant = $loop->index % 4;
                    $isDark = $variant === 0;
                    $cardClass = match ($variant) {
                        0 => 'border-[#0b2a25] bg-[#0b2a25] text-white',
                        1 => 'border-[#cfe7de] bg-[#e4f4ee] text-[#12312c]',
                        2 => 'border-[#dbe8e3] bg-white text-[#12312c]',
                        default => 'border-[#dbe8e3] bg-[#f8fbfa] text-[#12312c]',
                    };
                    $iconClass = $isDark ? 'bg-white/10 text-[#9de2d0]' : 'bg-white text-[#0f766e]';
                    $descClass = $isDark ? 'text-[#bdd8d0]' : 'text-[#52645f]';
                @endphp
                <article class="landing-reveal rounded-2xl border p-7 transition duration-300 hover:-translate-y-0.5 {{ $cardClass }}" style="--reveal-delay: {{ $loop->index * 55 }}ms">
                    <span class="grid h-11 w-11 place-items-center rounded-xl {{ $iconClass }}">
                        <x-ti :name="$feature->icon" class="h-5 w-5" />
                    </span>
                    <h3 class="mt-6 font-display text-xl font-semibold tracking-[-0.025em]">{{ $feature->title }}</h3>
                    <p class="mt-3 text-sm leading-6 {{ $descClass }}">{{ $feature->description }}</p>
                </article>
            @endforeach
        </div>
    </div>
</section>
@endif

<section class="border-y border-[#dbe8e3] bg-[#eef7f3] py-20 sm:py-24">
    <div class="mx-auto grid max-w-[1180px] gap-10 px-5 sm:px-8 lg:grid-cols-[.85fr_1.15fr] lg:gap-16">
        <div class="landing-reveal">
            <h2 class="font-display text-3xl font-semibold tracking-[-0.035em] text-[#0b2a25] sm:text-[2.4rem] sm:leading-[1.1]">{{ $settings['workflow_title'] ?? 'Alur kerja apotek' }}</h2>
            <p class="mt-4 max-w-md text-base leading-7 text-[#52645f]">{{ $settings['workflow_subtitle'] ?? '' }}</p>
            <a href="{{ route('articles.index') }}" class="mt-7 inline-flex items-center gap-2 text-sm font-semibold text-[#0f766e] transition hover:gap-3">
                Baca panduan apotek
                <x-ti name="arrow-right" class="h-4 w-4" />
            </a>
        </div>

        <div class="divide-y divide-[#cfe3dc] border-y border-[#cfe3dc]">
            @foreach ([
                ['01', 'Terima batch dengan benar', 'Catat nomor batch, tanggal kedaluwarsa, dan HPP saat barang masuk. Stok tersedia langsung terpisah per batch.'],
                ['02', 'Layani resep dan racikan', 'Apoteker memverifikasi resep atau racikan, sementara kasir tetap cepat memproses pembayaran.'],
                ['03', 'Serahkan FEFO, lihat laporan', 'Alokasi batch terdekat otomatis, HPP tercatat akurat, dan laporan siap diekspor kapan pun.'],
            ] as [$number, $title, $body])
            <div class="landing-reveal grid gap-4 py-6 sm:grid-cols-[64px_1fr] sm:gap-6" style="--reveal-delay: {{ $loop->index * 70 }}ms">
                <span class="font-mono text-sm font-semibold text-[#0f766e]">{{ $number }}</span>
                <div>
                    <h3 class="font-display text-xl font-semibold tracking-[-0.02em] text-[#0b2a25]">{{ $title }}</h3>
                    <p class="mt-2 max-w-xl text-sm leading-6 text-[#52645f]">{{ $body }}</p>
                </div>
            </div>
            @endforeach
        </div>
    </div>
</section>

@if($testimonials->isNotEmpty())
<section class="bg-white py-20 sm:py-24">
    <div class="mx-auto max-w-[1180px] px-5 sm:px-8">
        <div class="max-w-2xl">
            <h2 class="font-display text-3xl font-semibold tracking-[-0.035em] text-[#0b2a25] sm:text-[2.4rem] sm:leading-[1.1]">{{ $settings['testimonials_title'] ?? 'Testimoni' }}</h2>
            <p class="mt-4 text-base leading-7 text-[#52645f]">{{ $settings['testimonials_subtitle'] ?? '' }}</p>
        </div>
        <div class="mt-12 grid gap-8 md:grid-cols-3">
            @foreach($testimonials as $testimonial)
            <figure class="landing-reveal border-t-2 border-[#0f766e] pt-6" style="--reveal-delay: {{ $loop->index * 70 }}ms">
                <div class="flex gap-0.5 text-[#0f766e]" aria-label="Rating {{ $testimonial->rating }} dari 5">
                    @for($i = 1; $i <= 5; $i++)
                        <x-ti name="star-filled" class="h-3.5 w-3.5 {{ $i <= $testimonial->rating ? 'opacity-100' : 'opacity-20' }}" />
                    @endfor
                </div>
                <blockquote class="mt-4 text-[1.02rem] leading-7 text-[#25443d]">&ldquo;{{ $testimonial->quote }}&rdquo;</blockquote>
                <figcaption class="mt-6 flex items-center gap-3">
                    <span class="grid h-9 w-9 shrink-0 place-items-center rounded-full bg-[#e4f4ee] text-sm font-semibold text-[#0f766e]">{{ mb_substr($testimonial->name, 0, 1) }}</span>
                    <span class="min-w-0">
                        <strong class="block truncate text-sm font-semibold text-[#0b2a25]">{{ $testimonial->name }}</strong>
                        @if($testimonial->role)
                        <span class="block truncate text-xs text-[#6b827c]">{{ $testimonial->role }}</span>
                        @endif
                    </span>
                </figcaption>
            </figure>
            @endforeach
        </div>
    </div>
</section>
@endif

@if($latestArticles->isNotEmpty())
<section class="bg-[#f6faf8] py-20 sm:py-24">
    <div class="mx-auto max-w-[1180px] px-5 sm:px-8">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div class="max-w-xl">
                <h2 class="font-display text-3xl font-semibold tracking-[-0.035em] text-[#0b2a25] sm:text-[2.4rem] sm:leading-[1.1]">{{ $settings['articles_title'] ?? 'Artikel apotek' }}</h2>
                <p class="mt-4 text-base leading-7 text-[#52645f]">{{ $settings['articles_subtitle'] ?? '' }}</p>
            </div>
            <a href="{{ route('articles.index') }}" class="inline-flex items-center gap-2 text-sm font-semibold text-[#0f766e] transition hover:gap-3">
                Semua artikel
                <x-ti name="arrow-right" class="h-4 w-4" />
            </a>
        </div>

        <div class="mt-10 grid gap-6 md:grid-cols-3">
            @foreach($latestArticles as $article)
            <article class="landing-reveal group overflow-hidden rounded-2xl border border-[#dbe8e3] bg-white transition duration-300 hover:-translate-y-0.5 hover:border-[#b9d5cb]" style="--reveal-delay: {{ $loop->index * 70 }}ms">
                <a href="{{ route('articles.show', $article->slug) }}" class="block">
                    @if($article->cover)
                        <img src="{{ $article->cover }}" alt="{{ $article->title }}" class="h-44 w-full object-cover" loading="lazy">
                    @else
                        <div class="flex h-44 items-center justify-between bg-[#e4f4ee] px-6">
                            <span class="grid h-11 w-11 place-items-center rounded-xl bg-white text-[#0f766e]">
                                <x-ti name="book" class="h-5 w-5" />
                            </span>
                            <span class="font-mono text-xs text-[#7a9a91]">Jurnal Apotek</span>
                        </div>
                    @endif
                </a>
                <div class="p-6">
                    <div class="flex items-center gap-2 text-xs font-medium text-[#0f766e]">
                        @if($article->category)
                            <span>{{ $article->category->name }}</span>
                            <span class="text-[#b9cec7]">•</span>
                        @endif
                        <time datetime="{{ $article->published_at?->toDateString() }}">{{ $article->published_at?->translatedFormat('d M Y') }}</time>
                    </div>
                    <h3 class="mt-3 font-display text-xl font-semibold leading-snug tracking-[-0.02em] text-[#0b2a25]">
                        <a class="transition hover:text-[#0f766e]" href="{{ route('articles.show', $article->slug) }}">{{ $article->title }}</a>
                    </h3>
                    @if($article->excerpt)
                    <p class="mt-3 text-sm leading-6 text-[#52645f]">{{ \Illuminate\Support\Str::limit($article->excerpt, 135) }}</p>
                    @endif
                    <a href="{{ route('articles.show', $article->slug) }}" class="mt-5 inline-flex items-center gap-2 text-sm font-semibold text-[#0f766e] transition group-hover:gap-3">
                        Baca artikel
                        <x-ti name="arrow-right" class="h-4 w-4" />
                    </a>
                </div>
            </article>
            @endforeach
        </div>
    </div>
</section>
@endif

@if(isset($landingBanners) && $landingBanners->isNotEmpty())
<section class="bg-white py-8">
    <div class="mx-auto max-w-[1180px] px-5 sm:px-8">
        <div class="grid gap-4 {{ $landingBanners->count() > 1 ? 'md:grid-cols-2' : '' }}">
            @foreach($landingBanners as $banner)
            <div class="landing-reveal flex flex-col overflow-hidden rounded-2xl border border-[#cfe7de] bg-[#eef7f3] sm:flex-row">
                @if($banner->image)
                <img src="{{ $banner->image }}" alt="{{ $banner->title }}" class="h-40 w-full object-cover sm:h-auto sm:w-48" loading="lazy">
                @endif
                <div class="flex flex-1 flex-col justify-center p-6">
                    <h2 class="font-display text-xl font-semibold text-[#0b2a25]">{{ $banner->title }}</h2>
                    @if($banner->subtitle)<p class="mt-2 text-sm leading-6 text-[#52645f]">{{ $banner->subtitle }}</p>@endif
                    @if($banner->link_url)
                    <a href="{{ $banner->link_url }}" class="mt-4 inline-flex items-center gap-2 text-sm font-semibold text-[#0f766e]">Selengkapnya <x-ti name="arrow-right" class="h-4 w-4" /></a>
                    @endif
                </div>
            </div>
            @endforeach
        </div>
    </div>
</section>
@endif

@if(isset($campaigns) && $campaigns->isNotEmpty())
<section class="border-y border-[#dbe8e3] bg-white py-20 sm:py-24">
    <div class="mx-auto max-w-[1180px] px-5 sm:px-8">
        <div class="max-w-2xl">
            <h2 class="font-display text-3xl font-semibold tracking-[-0.035em] text-[#0b2a25] sm:text-[2.4rem] sm:leading-[1.1]">{{ $settings['campaigns_title'] ?? 'Program & layanan apotek' }}</h2>
            <p class="mt-4 text-base leading-7 text-[#52645f]">{{ $settings['campaigns_subtitle'] ?? '' }}</p>
        </div>
        <div class="mt-10 grid gap-5 md:grid-cols-2 lg:grid-cols-3">
            @foreach($campaigns->take(6) as $campaign)
            <article class="landing-reveal overflow-hidden rounded-2xl border border-[#dbe8e3] bg-[#f8fbfa] transition hover:-translate-y-0.5 hover:border-[#b9d5cb]">
                @if($campaign->image)<img src="{{ $campaign->image }}" alt="{{ $campaign->title }}" class="h-40 w-full object-cover" loading="lazy">@else<div class="flex h-40 items-center justify-center bg-[#e4f4ee]"><x-ti name="heart" class="h-10 w-10 text-[#0f766e]" /></div>@endif
                <div class="p-6">
                    <h3 class="font-display text-xl font-semibold tracking-[-0.02em] text-[#0b2a25]"><a class="hover:text-[#0f766e]" href="{{ route('campaigns.show', $campaign->slug) }}">{{ $campaign->title }}</a></h3>
                    @if($campaign->subtitle)<p class="mt-2 text-sm leading-6 text-[#52645f]">{{ \Illuminate\Support\Str::limit($campaign->subtitle, 120) }}</p>@endif
                    <a href="{{ route('campaigns.show', $campaign->slug) }}" class="mt-4 inline-flex items-center gap-2 text-sm font-semibold text-[#0f766e]">Lihat program <x-ti name="arrow-right" class="h-4 w-4" /></a>
                </div>
            </article>
            @endforeach
        </div>
    </div>
</section>
@endif

@if(isset($branches) && $branches->isNotEmpty())
<section class="bg-[#eef7f3] py-14">
    <div class="mx-auto max-w-[1180px] px-5 sm:px-8">
        <div class="flex flex-wrap items-end justify-between gap-3">
            <div>
                <h2 class="font-display text-2xl font-semibold tracking-[-0.03em] text-[#0b2a25]">Apotek kami</h2>
                <p class="mt-2 text-sm text-[#52645f]">Kunjungi cabang terdekat atau lihat informasi layanan tiap outlet.</p>
            </div>
        </div>
        <div class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            @foreach($branches as $branch)
            <a href="{{ route('branches.show', $branch->slug) }}" class="rounded-2xl border border-[#cfe3dc] bg-white p-5 transition hover:-translate-y-0.5 hover:border-[#0f766e]">
                <div class="flex items-start gap-3">
                    <span class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-[#e4f4ee] text-[#0f766e]"><x-ti name="building-store" class="h-5 w-5" /></span>
                    <div class="min-w-0">
                        <h3 class="font-display text-lg font-semibold text-[#0b2a25]">{{ $branch->name }}</h3>
                        @if($branch->address)<p class="mt-1 text-sm text-[#52645f]">{{ \Illuminate\Support\Str::limit($branch->address, 80) }}</p>@endif
                        @if($branch->opening_hours)<p class="mt-1 text-xs font-medium text-[#0f766e]">{{ $branch->opening_hours }}</p>@endif
                    </div>
                </div>
            </a>
            @endforeach
        </div>
    </div>
</section>
@endif

@if($faqs->isNotEmpty())
<section id="faq" class="bg-white py-20 sm:py-24">
    <div class="mx-auto grid max-w-[1180px] gap-10 px-5 sm:px-8 lg:grid-cols-[.8fr_1.2fr] lg:gap-16">
        <div class="landing-reveal">
            <h2 class="font-display text-3xl font-semibold tracking-[-0.035em] text-[#0b2a25] sm:text-[2.4rem] sm:leading-[1.1]">{{ $settings['faq_title'] ?? 'FAQ' }}</h2>
            <p class="mt-4 max-w-sm text-base leading-7 text-[#52645f]">{{ $settings['faq_subtitle'] ?? '' }}</p>
        </div>
        <div class="border-t border-[#dbe8e3]">
            @foreach($faqs as $faq)
            <details class="faq-item group border-b border-[#dbe8e3] py-5" @if($loop->first) open @endif>
                <summary class="faq-summary flex cursor-pointer items-center justify-between gap-4">
                    <span class="text-base font-semibold leading-6 text-[#12312c]">{{ $faq->question }}</span>
                    <span class="faq-plus grid h-7 w-7 shrink-0 place-items-center rounded-full border border-[#cfe0da] bg-[#f6faf8] text-[#0f766e]">
                        <x-ti name="plus" class="h-4 w-4" />
                    </span>
                </summary>
                <p class="mt-3 max-w-2xl pr-10 text-sm leading-7 text-[#52645f]">{{ $faq->answer }}</p>
            </details>
            @endforeach
        </div>
    </div>
</section>
@endif

<section id="kontak" class="border-t border-[#dbe8e3] bg-[#f6faf8] py-20 sm:py-24">
    <div class="mx-auto grid max-w-[1180px] gap-10 px-5 sm:px-8 lg:grid-cols-[.85fr_1.15fr] lg:gap-16">
        <div class="landing-reveal">
            <h2 class="font-display text-3xl font-semibold tracking-[-0.035em] text-[#0b2a25] sm:text-[2.3rem] sm:leading-[1.1]">{{ $settings['contact_title'] ?? 'Ada pertanyaan untuk apotek kami?' }}</h2>
            <p class="mt-4 max-w-sm text-base leading-7 text-[#52645f]">{{ $settings['contact_subtitle'] ?? '' }}</p>
            <ul class="mt-6 space-y-2.5 text-sm text-[#52645f]">
                @if(!empty($settings['contact_email']))<li><a class="inline-flex items-center gap-2 hover:text-[#0f766e]" href="mailto:{{ $settings['contact_email'] }}"><x-ti name="mail" class="h-4 w-4 text-[#0f766e]" />{{ $settings['contact_email'] }}</a></li>@endif
                @if(!empty($settings['contact_phone']))<li class="inline-flex items-center gap-2"><x-ti name="phone" class="h-4 w-4 text-[#0f766e]" />{{ $settings['contact_phone'] }}</li>@endif
                @if(!empty($settings['contact_address']))<li class="flex items-start gap-2"><x-ti name="map-pin" class="mt-0.5 h-4 w-4 shrink-0 text-[#0f766e]" /><span>{{ $settings['contact_address'] }}</span></li>@endif
            </ul>
        </div>
        <div class="landing-reveal">
            @if(session('success'))
            <div class="mb-4 rounded-xl border border-[#b9ddcf] bg-[#e6f4ee] px-4 py-3 text-sm font-medium text-[#0b5f59]">{{ session('success') }}</div>
            @endif
            @if($errors->any())
            <div class="mb-4 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">{{ $errors->first() }}</div>
            @endif
            <form method="POST" action="{{ route('contact.submit') }}" class="rounded-2xl border border-[#dbe8e3] bg-white p-6">
                @csrf
                <input type="text" name="website" value="" class="hidden" tabindex="-1" autocomplete="off" aria-hidden="true">
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="leadName" class="mb-1.5 block text-sm font-medium text-[#12312c]">Nama *</label>
                        <input id="leadName" name="name" value="{{ old('name') }}" required maxlength="120" class="w-full rounded-xl border border-[#cfe0da] bg-[#f8fbfa] px-3.5 py-2.5 text-sm text-[#12312c] outline-none focus:border-[#0f766e]">
                    </div>
                    <div>
                        <label for="leadPhone" class="mb-1.5 block text-sm font-medium text-[#12312c]">Telepon / WhatsApp</label>
                        <input id="leadPhone" name="phone" value="{{ old('phone') }}" maxlength="30" class="w-full rounded-xl border border-[#cfe0da] bg-[#f8fbfa] px-3.5 py-2.5 text-sm text-[#12312c] outline-none focus:border-[#0f766e]">
                    </div>
                </div>
                <div class="mt-4">
                    <label for="leadEmail" class="mb-1.5 block text-sm font-medium text-[#12312c]">Email</label>
                    <input id="leadEmail" type="email" name="email" value="{{ old('email') }}" maxlength="200" class="w-full rounded-xl border border-[#cfe0da] bg-[#f8fbfa] px-3.5 py-2.5 text-sm text-[#12312c] outline-none focus:border-[#0f766e]">
                </div>
                <div class="mt-4">
                    <label for="leadSubject" class="mb-1.5 block text-sm font-medium text-[#12312c]">Subjek</label>
                    <input id="leadSubject" name="subject" value="{{ old('subject') }}" maxlength="200" class="w-full rounded-xl border border-[#cfe0da] bg-[#f8fbfa] px-3.5 py-2.5 text-sm text-[#12312c] outline-none focus:border-[#0f766e]">
                </div>
                <div class="mt-4">
                    <label for="leadMessage" class="mb-1.5 block text-sm font-medium text-[#12312c]">Pesan *</label>
                    <textarea id="leadMessage" name="message" rows="4" required maxlength="3000" class="w-full rounded-xl border border-[#cfe0da] bg-[#f8fbfa] px-3.5 py-2.5 text-sm text-[#12312c] outline-none focus:border-[#0f766e]">{{ old('message') }}</textarea>
                </div>
                <button type="submit" class="mt-5 inline-flex min-h-12 items-center gap-2 rounded-xl bg-[#0f766e] px-5 text-sm font-semibold text-white transition hover:bg-[#0b5f59]">Kirim Pesan <x-ti name="send" class="h-4 w-4" /></button>
            </form>
        </div>
    </div>
</section>

<section class="relative overflow-hidden bg-[#0b2a25] py-16 text-white sm:py-20">
    <div class="pointer-events-none absolute -right-20 -top-24 h-[320px] w-[320px] rounded-full bg-[#0f766e]/50 blur-3xl"></div>
    <div class="pointer-events-none absolute -bottom-24 left-1/4 h-[260px] w-[260px] rounded-full bg-[#1b8f82]/30 blur-3xl"></div>
    <div class="relative mx-auto flex max-w-[1180px] flex-col items-start justify-between gap-8 px-5 sm:px-8 lg:flex-row lg:items-center">
        <div class="max-w-2xl">
            <h2 class="font-display text-3xl font-semibold tracking-[-0.035em] sm:text-[2.5rem] sm:leading-[1.08]">{{ $settings['cta_title'] ?? '' }}</h2>
            <p class="mt-4 max-w-xl text-base leading-7 text-[#bdd8d0]">{{ $settings['cta_subtitle'] ?? '' }}</p>
        </div>
        <a href="{{ $trackedCtaUrl }}" class="inline-flex min-h-12 shrink-0 items-center gap-2 rounded-xl bg-[#e4f4ee] px-6 text-sm font-semibold text-[#0b2a25] transition hover:bg-white active:translate-y-px">
            {{ $ctaPrimaryLabel }}
            <x-ti name="arrow-right" class="h-4 w-4" />
        </a>
    </div>
</section>
@endsection
