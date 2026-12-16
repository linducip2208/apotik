@extends('landing.layout')

@section('title', $outlet->name.' - '.($settings['site_name'] ?? 'Pharma POS'))
@section('meta_description', $outlet->description ?: ($outlet->address ?: 'Informasi apotek '.$outlet->name))

@push('head')
<script type="application/ld+json">
{!! json_encode([
    '@context' => 'https://schema.org',
    '@type' => 'Pharmacy',
    'name' => $outlet->name,
    'address' => $outlet->address,
    'telephone' => $outlet->phone,
    'url' => route('branches.show', $outlet->slug),
    'openingHours' => $outlet->opening_hours,
], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}
</script>
@endpush

@section('content')
<section class="border-b border-[#dbe8e3] bg-white">
    <div class="mx-auto max-w-[980px] px-5 py-12 sm:px-8 sm:py-16">
        <a href="{{ url('/') }}" class="inline-flex items-center gap-2 text-sm font-medium text-[#52645f] hover:text-[#0f766e]"><x-ti name="arrow-left" class="h-4 w-4" /> Beranda</a>
        <p class="mt-6 text-sm font-semibold text-[#0f766e]">Cabang Apotek</p>
        <h1 class="mt-2 font-display text-3xl font-semibold tracking-[-0.035em] text-[#0b2a25] sm:text-5xl">{{ $outlet->name }}</h1>
        @if($outlet->description)<p class="mt-4 max-w-2xl text-lg leading-8 text-[#52645f]">{{ $outlet->description }}</p>@endif
        @if($outlet->image)<img src="{{ $outlet->image }}" alt="{{ $outlet->name }}" class="mt-8 max-h-[380px] w-full rounded-2xl border border-[#dbe8e3] object-cover">@endif
        <div class="mt-8 grid gap-4 sm:grid-cols-3">
            <div class="rounded-2xl border border-[#dbe8e3] bg-[#f8fbfa] p-4">
                <div class="text-xs font-medium text-[#6b827c]">Alamat</div>
                <div class="mt-1 text-sm font-semibold text-[#12312c]">{{ $outlet->address ?: '-' }}</div>
                @if($outlet->map_url)<a href="{{ $outlet->map_url }}" target="_blank" rel="noopener" class="mt-1 inline-block text-xs font-medium text-[#0f766e]">Buka peta</a>@endif
            </div>
            <div class="rounded-2xl border border-[#dbe8e3] bg-[#f8fbfa] p-4">
                <div class="text-xs font-medium text-[#6b827c]">Telepon</div>
                <div class="mt-1 text-sm font-semibold text-[#12312c]">{{ $outlet->phone ?: '-' }}</div>
            </div>
            <div class="rounded-2xl border border-[#dbe8e3] bg-[#f8fbfa] p-4">
                <div class="text-xs font-medium text-[#6b827c]">Jam buka</div>
                <div class="mt-1 text-sm font-semibold text-[#12312c]">{{ $outlet->opening_hours ?: '-' }}</div>
            </div>
        </div>
    </div>
</section>

<section class="bg-[#f6faf8] py-14">
    <div class="mx-auto max-w-[980px] px-5 sm:px-8">
        <div class="grid gap-10 lg:grid-cols-2">
            <div>
                <h2 class="font-display text-2xl font-semibold tracking-[-0.03em] text-[#0b2a25]">Program di cabang ini</h2>
                <div class="mt-5 space-y-3">
                    @forelse($branchCampaigns as $campaign)
                    <a href="{{ route('campaigns.show', $campaign->slug) }}" class="block rounded-2xl border border-[#dbe8e3] bg-white p-4 transition hover:border-[#0f766e]">
                        <div class="font-semibold text-[#12312c]">{{ $campaign->title }}</div>
                        @if($campaign->subtitle)<div class="mt-1 text-sm text-[#52645f]">{{ \Illuminate\Support\Str::limit($campaign->subtitle, 110) }}</div>@endif
                    </a>
                    @empty
                    <p class="text-sm text-[#52645f]">Belum ada program aktif.</p>
                    @endforelse
                </div>
            </div>
            <div>
                <h2 class="font-display text-2xl font-semibold tracking-[-0.03em] text-[#0b2a25]">Artikel terbaru</h2>
                <div class="mt-5 space-y-3">
                    @forelse($branchArticles as $article)
                    <a href="{{ route('articles.show', $article->slug) }}" class="block rounded-2xl border border-[#dbe8e3] bg-white p-4 transition hover:border-[#0f766e]">
                        <div class="font-semibold text-[#12312c]">{{ $article->title }}</div>
                        <div class="mt-1 text-xs text-[#6b827c]">{{ $article->published_at?->translatedFormat('d M Y') }}</div>
                    </a>
                    @empty
                    <p class="text-sm text-[#52645f]">Belum ada artikel.</p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</section>
@endsection
