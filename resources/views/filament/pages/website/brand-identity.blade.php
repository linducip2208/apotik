<x-filament-panels::page>
    <form wire:submit="save">
        <div class="space-y-6">
            @if(count($this->missingItems) > 0)
                <div class="rounded-xl bg-amber-50 ring-1 ring-amber-200 p-6 dark:bg-amber-950 dark:ring-amber-800">
                    <h3 class="text-base font-semibold text-amber-900 dark:text-amber-100">Checklist buyer — masih ada yang belum diisi</h3>
                    <ul class="mt-2 list-disc pl-5 text-sm text-amber-800 dark:text-amber-200 space-y-1">
                        @foreach($this->missingItems as $item)
                            <li>{{ $item }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="fi-section rounded-xl bg-white shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10">
                <div class="fi-section-header px-6 py-4">
                    <h3 class="text-base font-semibold leading-6 text-gray-950 dark:text-white">Identitas Bisnis</h3>
                    <p class="text-sm text-gray-500">Satu brand untuk seluruh instalasi ini (semua outlet ikut).</p>
                </div>
                <div class="fi-section-content p-6 pt-0 grid gap-4 md:grid-cols-2">
                    <div>
                        <label class="text-sm font-medium text-gray-700 dark:text-gray-300">Nama Bisnis *</label>
                        <input type="text" wire:model="business_name" required maxlength="255" class="mt-1 block w-full rounded-lg border-gray-300 shadow-sm px-4 py-2.5 border dark:bg-gray-800 dark:border-gray-600 dark:text-white">
                    </div>
                    <div>
                        <label class="text-sm font-medium text-gray-700 dark:text-gray-300">Nama Perusahaan / Badan Hukum</label>
                        <input type="text" wire:model="legal_name" maxlength="255" class="mt-1 block w-full rounded-lg border-gray-300 shadow-sm px-4 py-2.5 border dark:bg-gray-800 dark:border-gray-600 dark:text-white">
                    </div>
                    <div class="md:col-span-2">
                        <label class="text-sm font-medium text-gray-700 dark:text-gray-300">Alamat Bisnis</label>
                        <input type="text" wire:model="address" maxlength="500" class="mt-1 block w-full rounded-lg border-gray-300 shadow-sm px-4 py-2.5 border dark:bg-gray-800 dark:border-gray-600 dark:text-white">
                    </div>
                </div>
            </div>

            <div class="fi-section rounded-xl bg-white shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10">
                <div class="fi-section-header px-6 py-4">
                    <h3 class="text-base font-semibold leading-6 text-gray-950 dark:text-white">Logo &amp; Favicon</h3>
                    @if($this->logoUrl)
                        <img src="{{ $this->logoUrl }}" alt="Logo aktif" class="mt-2 h-10 rounded">
                    @endif
                </div>
                <div class="fi-section-content p-6 pt-0 grid gap-4 md:grid-cols-3">
                    <div>
                        <label class="text-sm font-medium text-gray-700 dark:text-gray-300">Logo Utama</label>
                        <input type="file" wire:model="logo" accept="image/*" class="mt-1 block w-full text-sm">
                        @error('logo') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="text-sm font-medium text-gray-700 dark:text-gray-300">Logo Sekunder</label>
                        <input type="file" wire:model="secondary_logo" accept="image/*" class="mt-1 block w-full text-sm">
                        @error('secondary_logo') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="text-sm font-medium text-gray-700 dark:text-gray-300">Favicon</label>
                        <input type="file" wire:model="favicon" accept="image/*" class="mt-1 block w-full text-sm">
                        @error('favicon') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                    </div>
                </div>
            </div>

            <div class="fi-section rounded-xl bg-white shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10">
                <div class="fi-section-header px-6 py-4">
                    <h3 class="text-base font-semibold leading-6 text-gray-950 dark:text-white">Warna Brand</h3>
                </div>
                <div class="fi-section-content p-6 pt-0 grid gap-4 md:grid-cols-3">
                    <div>
                        <label class="text-sm font-medium text-gray-700 dark:text-gray-300">Primer</label>
                        <div class="mt-1 flex items-center gap-2">
                            <input type="color" wire:model="primary_color" class="h-10 w-14 rounded border">
                            <input type="text" wire:model="primary_color" maxlength="7" class="block w-full rounded-lg border-gray-300 shadow-sm px-4 py-2.5 border dark:bg-gray-800 dark:border-gray-600 dark:text-white">
                        </div>
                    </div>
                    <div>
                        <label class="text-sm font-medium text-gray-700 dark:text-gray-300">Sekunder</label>
                        <div class="mt-1 flex items-center gap-2">
                            <input type="color" wire:model="secondary_color" class="h-10 w-14 rounded border">
                            <input type="text" wire:model="secondary_color" maxlength="7" class="block w-full rounded-lg border-gray-300 shadow-sm px-4 py-2.5 border dark:bg-gray-800 dark:border-gray-600 dark:text-white">
                        </div>
                    </div>
                    <div>
                        <label class="text-sm font-medium text-gray-700 dark:text-gray-300">Aksen</label>
                        <div class="mt-1 flex items-center gap-2">
                            <input type="color" wire:model="accent_color" class="h-10 w-14 rounded border">
                            <input type="text" wire:model="accent_color" maxlength="7" class="block w-full rounded-lg border-gray-300 shadow-sm px-4 py-2.5 border dark:bg-gray-800 dark:border-gray-600 dark:text-white">
                        </div>
                    </div>
                </div>
            </div>

            <div class="fi-section rounded-xl bg-white shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10">
                <div class="fi-section-header px-6 py-4">
                    <h3 class="text-base font-semibold leading-6 text-gray-950 dark:text-white">Kontak &amp; Media Sosial</h3>
                </div>
                <div class="fi-section-content p-6 pt-0 grid gap-4 md:grid-cols-2">
                    <div>
                        <label class="text-sm font-medium text-gray-700 dark:text-gray-300">Email Kontak</label>
                        <input type="email" wire:model="contact_email" maxlength="255" class="mt-1 block w-full rounded-lg border-gray-300 shadow-sm px-4 py-2.5 border dark:bg-gray-800 dark:border-gray-600 dark:text-white">
                    </div>
                    <div>
                        <label class="text-sm font-medium text-gray-700 dark:text-gray-300">Telepon</label>
                        <input type="text" wire:model="phone" maxlength="50" class="mt-1 block w-full rounded-lg border-gray-300 shadow-sm px-4 py-2.5 border dark:bg-gray-800 dark:border-gray-600 dark:text-white">
                    </div>
                    <div>
                        <label class="text-sm font-medium text-gray-700 dark:text-gray-300">WhatsApp (angka saja)</label>
                        <input type="text" wire:model="whatsapp" maxlength="30" class="mt-1 block w-full rounded-lg border-gray-300 shadow-sm px-4 py-2.5 border dark:bg-gray-800 dark:border-gray-600 dark:text-white">
                        <p class="text-xs text-gray-500 mt-1">Contoh: 6281234567890. Satu sumber untuk seluruh situs.</p>
                    </div>
                    <div>
                        <label class="text-sm font-medium text-gray-700 dark:text-gray-300">Media Sosial (satu per baris)</label>
                        <textarea wire:model="socials_text" rows="4" placeholder="Instagram|https://instagram.com/xxx&#10;TikTok|https://tiktok.com/@xxx" class="mt-1 block w-full rounded-lg border-gray-300 shadow-sm px-4 py-2.5 border dark:bg-gray-800 dark:border-gray-600 dark:text-white"></textarea>
                    </div>
                </div>
            </div>

            <div>
                <button type="submit" class="px-6 py-2.5 bg-indigo-600 text-white rounded-xl font-semibold hover:bg-indigo-700 transition">Simpan Identitas Brand</button>
            </div>
        </div>
    </form>
</x-filament-panels::page>
