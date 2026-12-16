@extends('landing.layout', ['settings' => $settings, 'publishedPages' => $publishedPages])

@section('title', ($page->seo_title ?: $page->title).' - '.($settings['site_name'] ?? 'Pharma POS'))
@section('meta_description', $page->seo_description ?: ($page->excerpt ?: ''))

@section('content')
@if(!empty($preview))
<div class="border-b border-amber-200 bg-amber-50 px-4 py-3 text-center text-sm font-medium text-amber-800">Mode pratinjau CMS — halaman ini belum tentu tampil di publik.</div>
@endif
<section class="bg-white">
    <div class="mx-auto max-w-[820px] px-5 py-12 sm:px-8 sm:py-16">
        <a href="{{ url('/') }}" class="inline-flex items-center gap-2 text-sm font-medium text-[#52645f] transition hover:text-[#0f766e]">
            <x-ti name="arrow-left" class="h-4 w-4" />
            Beranda
        </a>
        <h1 class="mt-6 font-display text-3xl font-semibold leading-[1.1] tracking-[-0.035em] text-[#0b2a25] sm:text-[2.75rem]">{{ $page->title }}</h1>
        @if($page->excerpt)
        <p class="mt-4 text-lg leading-8 text-[#52645f]">{{ $page->excerpt }}</p>
        @endif
        <div class="cms-prose mt-8 border-t border-[#dbe8e3] pt-8">
            {!! $page->content !!}
        </div>
    </div>
</section>
@endsection
