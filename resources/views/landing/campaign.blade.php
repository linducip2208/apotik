@extends('landing.layout')

@section('title', $campaign->title.' - '.($settings['site_name'] ?? 'Pharma POS'))
@section('meta_description', $campaign->subtitle ?: ($settings['meta_description'] ?? ''))

@section('content')
<section class="bg-white">
    <div class="mx-auto max-w-[980px] px-5 py-12 sm:px-8 sm:py-16">
        <a href="{{ url('/') }}" class="inline-flex items-center gap-2 text-sm font-medium text-[#52645f] hover:text-[#0f766e]"><x-ti name="arrow-left" class="h-4 w-4" /> Beranda</a>
        <h1 class="mt-6 font-display text-3xl font-semibold leading-[1.1] tracking-[-0.035em] text-[#0b2a25] sm:text-5xl">{{ $campaign->title }}</h1>
        @if($campaign->subtitle)<p class="mt-4 text-lg leading-8 text-[#52645f]">{{ $campaign->subtitle }}</p>@endif
        @if($campaign->starts_at || $campaign->ends_at)
        <p class="mt-3 text-sm font-medium text-[#0f766e]">Periode: {{ $campaign->starts_at?->translatedFormat('d M Y') ?? 'sekarang' }} – {{ $campaign->ends_at?->translatedFormat('d M Y') ?? 'selesai' }}</p>
        @endif
        @if($campaign->image)
        <img src="{{ $campaign->image }}" alt="{{ $campaign->title }}" class="mt-8 max-h-[420px] w-full rounded-2xl border border-[#dbe8e3] object-cover">
        @endif
        @if($campaign->content)
        <div class="cms-prose mt-8 border-t border-[#dbe8e3] pt-8">{!! $campaign->content !!}</div>
        @endif

        <div id="daftar" class="mt-12 rounded-2xl border border-[#cfe7de] bg-[#f6faf8] p-6 sm:p-8">
            <h2 class="font-display text-2xl font-semibold tracking-[-0.03em] text-[#0b2a25]">Daftar / Hubungi Kami</h2>
            <p class="mt-2 text-sm text-[#52645f]">Isi form berikut, tim apotek akan menghubungi Anda terkait program ini.</p>
            @if(session('success'))
            <div class="mt-4 rounded-xl border border-[#b9ddcf] bg-[#e6f4ee] px-4 py-3 text-sm font-medium text-[#0b5f59]">{{ session('success') }}</div>
            @endif
            @if($errors->any())
            <div class="mt-4 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">{{ $errors->first() }}</div>
            @endif
            <form method="POST" action="{{ route('contact.submit') }}" class="mt-6">
                @csrf
                <input type="hidden" name="campaign_id" value="{{ $campaign->id }}">
                <input type="text" name="website" value="" class="hidden" tabindex="-1" autocomplete="off" aria-hidden="true">
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="cName" class="mb-1.5 block text-sm font-medium text-[#12312c]">Nama *</label>
                        <input id="cName" name="name" value="{{ old('name') }}" required maxlength="120" class="w-full rounded-xl border border-[#cfe0da] bg-white px-3.5 py-2.5 text-sm outline-none focus:border-[#0f766e]">
                    </div>
                    <div>
                        <label for="cPhone" class="mb-1.5 block text-sm font-medium text-[#12312c]">Telepon / WhatsApp</label>
                        <input id="cPhone" name="phone" value="{{ old('phone') }}" maxlength="30" class="w-full rounded-xl border border-[#cfe0da] bg-white px-3.5 py-2.5 text-sm outline-none focus:border-[#0f766e]">
                    </div>
                    <div>
                        <label for="cEmail" class="mb-1.5 block text-sm font-medium text-[#12312c]">Email</label>
                        <input id="cEmail" type="email" name="email" value="{{ old('email') }}" maxlength="200" class="w-full rounded-xl border border-[#cfe0da] bg-white px-3.5 py-2.5 text-sm outline-none focus:border-[#0f766e]">
                    </div>
                    <div>
                        <label for="cOutlet" class="mb-1.5 block text-sm font-medium text-[#12312c]">Outlet pilihan</label>
                        <select id="cOutlet" name="outlet_id" class="w-full rounded-xl border border-[#cfe0da] bg-white px-3.5 py-2.5 text-sm outline-none focus:border-[#0f766e]">
                            <option value="">— Pilih outlet —</option>
                            @foreach($outlets as $outlet)
                            <option value="{{ $outlet->id }}" {{ (string) old('outlet_id') === (string) $outlet->id ? 'selected' : '' }}>{{ $outlet->name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="mt-4">
                    <label for="cMessage" class="mb-1.5 block text-sm font-medium text-[#12312c]">Pesan *</label>
                    <textarea id="cMessage" name="message" rows="3" required maxlength="3000" class="w-full rounded-xl border border-[#cfe0da] bg-white px-3.5 py-2.5 text-sm outline-none focus:border-[#0f766e]">{{ old('message', 'Saya ingin mengikuti program '.$campaign->title) }}</textarea>
                </div>
                <div class="mt-5 flex flex-wrap gap-3">
                    <button type="submit" class="inline-flex min-h-11 items-center gap-2 rounded-xl bg-[#0f766e] px-5 text-sm font-semibold text-white hover:bg-[#0b5f59]">Kirim Pendaftaran</button>
                    @if($campaign->cta_url)
                    <a href="{{ $campaign->cta_url }}" class="inline-flex min-h-11 items-center gap-2 rounded-xl border border-[#cfe0da] bg-white px-5 text-sm font-semibold text-[#12312c] hover:border-[#0f766e]">{{ $campaign->cta_label ?: 'Hubungi via WhatsApp' }}</a>
                    @endif
                </div>
            </form>
        </div>
    </div>
</section>
@endsection
