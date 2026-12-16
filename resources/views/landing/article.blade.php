@extends('landing.layout', ['settings' => $settings, 'publishedPages' => $publishedPages])

@section('title', ($article->seo_title ?: $article->title).' - '.($settings['site_name'] ?? 'Pharma POS'))
@section('meta_description', $article->seo_description ?: ($article->excerpt ?: ''))

@push('head')
<script type="application/ld+json">
{!! json_encode([
    '@context' => 'https://schema.org',
    '@type' => 'Article',
    'headline' => $article->title,
    'description' => $article->seo_description ?: $article->excerpt,
    'datePublished' => $article->published_at?->toIso8601String(),
    'dateModified' => $article->updated_at?->toIso8601String(),
    'mainEntityOfPage' => route('articles.show', $article->slug),
], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}
</script>
@endpush

@section('content')
@if(!empty($preview))
<div class="border-b border-amber-200 bg-amber-50 px-4 py-3 text-center text-sm font-medium text-amber-800">Mode pratinjau CMS — artikel ini belum tentu tampil di publik.</div>
@endif
<article class="bg-white">
    <div class="mx-auto max-w-[820px] px-5 pb-14 pt-10 sm:px-8 sm:pt-14">
        <a href="{{ route('articles.index') }}" class="inline-flex items-center gap-2 text-sm font-medium text-[#52645f] transition hover:text-[#0f766e]">
            <x-ti name="arrow-left" class="h-4 w-4" />
            Semua artikel
        </a>

        <div class="mt-8 flex flex-wrap items-center gap-2 text-xs font-medium text-[#0f766e]">
            @if($article->category)
                <a href="{{ route('articles.index', ['category' => $article->category->slug]) }}" class="rounded-full bg-[#e6f4ee] px-3 py-1">{{ $article->category->name }}</a>
            @endif
            <time datetime="{{ $article->published_at?->toDateString() }}" class="text-[#6b827c]">{{ $article->published_at?->translatedFormat('d F Y') }}</time>
        </div>

        <h1 class="mt-4 font-display text-3xl font-semibold leading-[1.1] tracking-[-0.035em] text-[#0b2a25] sm:text-[2.75rem]">{{ $article->title }}</h1>
        @if($article->excerpt)
        <p class="mt-4 text-lg leading-8 text-[#52645f]">{{ $article->excerpt }}</p>
        @endif
    </div>

    @if($article->cover)
    <div class="mx-auto max-w-[980px] px-5 sm:px-8">
        <img src="{{ $article->cover }}" alt="{{ $article->title }}" class="max-h-[460px] w-full rounded-2xl border border-[#dbe8e3] object-cover">
    </div>
    @endif

    <div class="mx-auto max-w-[820px] px-5 pb-16 pt-10 sm:px-8">
        <div class="cms-prose">
            {!! $article->content !!}
        </div>

        <div class="mt-12 flex flex-wrap items-center justify-between gap-3 border-t border-[#dbe8e3] pt-6">
            <a href="{{ route('articles.index') }}" class="inline-flex items-center gap-2 text-sm font-semibold text-[#0f766e]">
                <x-ti name="arrow-left" class="h-4 w-4" />
                Kembali ke artikel
            </a>
            <a href="{{ \App\Services\Cms\CmsContentService::resolveCtaUrl('/login') }}" class="inline-flex min-h-11 items-center gap-2 rounded-xl bg-[#0f766e] px-5 text-sm font-semibold text-white transition hover:bg-[#0b5f59]">
                {{ auth()->check() ? 'Buka Dashboard Apotek' : 'Masuk ke POS Apotek' }}
                <x-ti name="arrow-right" class="h-4 w-4" />
            </a>
        </div>
    </div>
</article>

@if($relatedArticles->isNotEmpty())
<section class="border-t border-[#dbe8e3] bg-[#f6faf8] py-14">
    <div class="mx-auto max-w-[1180px] px-5 sm:px-8">
        <h2 class="font-display text-2xl font-semibold tracking-[-0.03em] text-[#0b2a25]">Artikel lainnya</h2>
        <div class="mt-6 grid gap-5 md:grid-cols-3">
            @foreach($relatedArticles as $related)
            <a href="{{ route('articles.show', $related->slug) }}" class="group rounded-2xl border border-[#dbe8e3] bg-white p-5 transition hover:-translate-y-0.5 hover:border-[#b9d5cb]">
                <div class="text-xs font-medium text-[#0f766e]">{{ $related->category->name ?? 'Artikel' }}</div>
                <h3 class="mt-2 font-display text-lg font-semibold leading-snug text-[#0b2a25] group-hover:text-[#0f766e]">{{ $related->title }}</h3>
                <p class="mt-2 text-sm leading-6 text-[#52645f]">{{ \Illuminate\Support\Str::limit($related->excerpt, 100) }}</p>
            </a>
            @endforeach
        </div>
    </div>
</section>
@endif
@endsection
