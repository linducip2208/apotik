@extends('landing.layout', ['settings' => $settings, 'publishedPages' => $publishedPages])

@section('title', 'Artikel & Panduan Apotek - '.($settings['site_name'] ?? 'Pharma POS'))
@section('meta_description', $settings['articles_subtitle'] ?? 'Artikel seputar manajemen stok obat, resep, dan operasional apotek.')

@section('content')
<section class="border-b border-[#dbe8e3] bg-white">
    <div class="mx-auto max-w-[1180px] px-5 py-14 sm:px-8 sm:py-16">
        <p class="text-sm font-semibold text-[#0f766e]">Jurnal Apotek</p>
        <h1 class="mt-3 max-w-2xl font-display text-4xl font-semibold leading-[1.06] tracking-[-0.04em] text-[#0b2a25] sm:text-5xl">{{ $settings['articles_title'] ?? 'Wawasan & panduan apotek' }}</h1>
        <p class="mt-4 max-w-2xl text-base leading-7 text-[#52645f]">{{ $settings['articles_subtitle'] ?? '' }}</p>

        <form method="GET" action="{{ route('articles.index') }}" class="mt-8 flex flex-col gap-3 sm:flex-row sm:items-center">
            <div class="flex w-full max-w-md items-center gap-2 rounded-xl border border-[#cfe0da] bg-[#f8fbfa] px-3.5 py-2.5 focus-within:border-[#0f766e]">
                <x-ti name="search" class="h-4 w-4 shrink-0 text-[#6b827c]" />
                <input type="search" name="q" value="{{ $q ?? '' }}" placeholder="Cari judul artikel..." class="w-full bg-transparent text-sm text-[#12312c] outline-none placeholder:text-[#7a908a]">
            </div>
            @if($activeCategory)
                <input type="hidden" name="category" value="{{ $activeCategory }}">
            @endif
            <button type="submit" class="min-h-11 rounded-xl bg-[#0f766e] px-5 text-sm font-semibold text-white transition hover:bg-[#0b5f59]">Cari</button>
            @if(($q ?? '') !== '')
                <a href="{{ route('articles.index') }}" class="inline-flex min-h-11 items-center text-sm font-medium text-[#52645f] hover:text-[#0f766e]">Reset</a>
            @endif
        </form>

        @if($categories->isNotEmpty())
        <div class="mt-6 flex flex-wrap gap-2">
            <a href="{{ route('articles.index', array_filter(['q' => $q ?? null])) }}" class="rounded-full border px-3.5 py-1.5 text-xs font-semibold transition {{ $activeCategory === '' ? 'border-[#0f766e] bg-[#0f766e] text-white' : 'border-[#cfe0da] bg-white text-[#3f5e57] hover:border-[#0f766e]' }}">Semua</a>
            @foreach($categories as $category)
                <a href="{{ route('articles.index', array_filter(['category' => $category->slug, 'q' => $q ?? null])) }}" class="rounded-full border px-3.5 py-1.5 text-xs font-semibold transition {{ $activeCategory === $category->slug ? 'border-[#0f766e] bg-[#0f766e] text-white' : 'border-[#cfe0da] bg-white text-[#3f5e57] hover:border-[#0f766e]' }}">
                    {{ $category->name }} <span class="opacity-70">({{ $category->articles_count }})</span>
                </a>
            @endforeach
        </div>
        @endif
    </div>
</section>

<section class="bg-[#f6faf8] py-14 sm:py-16">
    <div class="mx-auto max-w-[1180px] px-5 sm:px-8">
        @if($articles->isEmpty())
            <div class="rounded-2xl border border-dashed border-[#bfd5cc] bg-white px-6 py-16 text-center">
                <span class="mx-auto grid h-12 w-12 place-items-center rounded-xl bg-[#e4f4ee] text-[#0f766e]"><x-ti name="book" class="h-5 w-5" /></span>
                <h2 class="mt-4 font-display text-xl font-semibold text-[#0b2a25]">Belum ada artikel</h2>
                <p class="mx-auto mt-2 max-w-md text-sm leading-6 text-[#52645f]">Artikel yang dipublikasikan lewat CMS akan tampil di halaman ini.</p>
                <a href="{{ url('/') }}" class="mt-5 inline-flex items-center gap-2 text-sm font-semibold text-[#0f766e]">Kembali ke beranda</a>
            </div>
        @else
            <div class="grid gap-6 md:grid-cols-2 lg:grid-cols-3">
                @foreach($articles as $article)
                <article class="group flex flex-col overflow-hidden rounded-2xl border border-[#dbe8e3] bg-white transition duration-300 hover:-translate-y-0.5 hover:border-[#b9d5cb]">
                    <a href="{{ route('articles.show', $article->slug) }}" class="block">
                        @if($article->cover)
                            <img src="{{ $article->cover }}" alt="{{ $article->title }}" class="h-48 w-full object-cover" loading="lazy">
                        @else
                            <div class="flex h-48 items-center justify-between bg-[#e4f4ee] px-6">
                                <span class="grid h-11 w-11 place-items-center rounded-xl bg-white text-[#0f766e]"><x-ti name="book" class="h-5 w-5" /></span>
                                <span class="font-mono text-xs text-[#7a9a91]">Jurnal Apotek</span>
                            </div>
                        @endif
                    </a>
                    <div class="flex flex-1 flex-col p-6">
                        <div class="flex items-center gap-2 text-xs font-medium text-[#0f766e]">
                            @if($article->category)<span>{{ $article->category->name }}</span><span class="text-[#b9cec7]">•</span>@endif
                            <time datetime="{{ $article->published_at?->toDateString() }}">{{ $article->published_at?->translatedFormat('d M Y') }}</time>
                        </div>
                        <h2 class="mt-3 font-display text-xl font-semibold leading-snug tracking-[-0.02em] text-[#0b2a25]">
                            <a class="transition hover:text-[#0f766e]" href="{{ route('articles.show', $article->slug) }}">{{ $article->title }}</a>
                        </h2>
                        @if($article->excerpt)
                        <p class="mt-3 text-sm leading-6 text-[#52645f]">{{ \Illuminate\Support\Str::limit($article->excerpt, 150) }}</p>
                        @endif
                        <a href="{{ route('articles.show', $article->slug) }}" class="mt-auto inline-flex items-center gap-2 pt-5 text-sm font-semibold text-[#0f766e] transition group-hover:gap-3">
                            Baca artikel
                            <x-ti name="arrow-right" class="h-4 w-4" />
                        </a>
                    </div>
                </article>
                @endforeach
            </div>

            <div class="mt-10">
                {{ $articles->links() }}
            </div>
        @endif
    </div>
</section>
@endsection
