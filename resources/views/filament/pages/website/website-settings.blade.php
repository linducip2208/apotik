<x-filament-panels::page>
    <form wire:submit="save">
        <div class="space-y-6">
            <div class="fi-section rounded-xl bg-white shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10">
                <div class="fi-section-header px-6 py-4">
                    <h3 class="text-base font-semibold leading-6 text-gray-950 dark:text-white">Website Publik &amp; CMS</h3>
                    <p class="text-sm text-gray-500">Matikan CMS bila hanya butuh POS — operasional kasir tidak terpengaruh.</p>
                </div>
                <div class="fi-section-content p-6 pt-0 grid gap-4">
                    <label class="inline-flex items-center gap-3 text-sm font-medium text-gray-700 dark:text-gray-300">
                        <input type="checkbox" wire:model="cms_enabled" class="h-5 w-5 rounded border-gray-300">
                        Aktifkan halaman CMS (/halaman, /artikel)
                    </label>
                </div>
            </div>

            <div class="fi-section rounded-xl bg-white shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10">
                <div class="fi-section-header px-6 py-4">
                    <h3 class="text-base font-semibold leading-6 text-gray-950 dark:text-white">Konten Landing Page</h3>
                    <p class="text-sm text-gray-500">Teks hero &amp; section mana yang tampil di halaman depan.</p>
                </div>
                <div class="fi-section-content p-6 pt-0 grid gap-4">
                    <div>
                        <label class="text-sm font-medium text-gray-700 dark:text-gray-300">Badge Hero</label>
                        <input type="text" wire:model="landing_hero_badge" maxlength="200" class="mt-1 block w-full rounded-lg border-gray-300 shadow-sm px-4 py-2.5 border dark:bg-gray-800 dark:border-gray-600 dark:text-white">
                    </div>
                    <div>
                        <label class="text-sm font-medium text-gray-700 dark:text-gray-300">Judul Hero (boleh pakai &lt;br&gt; untuk baris baru)</label>
                        <input type="text" wire:model="landing_hero_title" maxlength="500" class="mt-1 block w-full rounded-lg border-gray-300 shadow-sm px-4 py-2.5 border dark:bg-gray-800 dark:border-gray-600 dark:text-white">
                    </div>
                    <div>
                        <label class="text-sm font-medium text-gray-700 dark:text-gray-300">Sub-judul Hero</label>
                        <textarea wire:model="landing_hero_subtitle" rows="3" maxlength="500" class="mt-1 block w-full rounded-lg border-gray-300 shadow-sm px-4 py-2.5 border dark:bg-gray-800 dark:border-gray-600 dark:text-white"></textarea>
                    </div>
                    <div>
                        <label class="text-sm font-medium text-gray-700 dark:text-gray-300">Tagline</label>
                        <input type="text" wire:model="landing_tagline" maxlength="200" class="mt-1 block w-full rounded-lg border-gray-300 shadow-sm px-4 py-2.5 border dark:bg-gray-800 dark:border-gray-600 dark:text-white">
                    </div>
                    <div class="grid gap-3 md:grid-cols-3">
                        <label class="inline-flex items-center gap-2 text-sm font-medium text-gray-700 dark:text-gray-300">
                            <input type="checkbox" wire:model="landing_show_stats" class="h-5 w-5 rounded border-gray-300"> Statistik
                        </label>
                        <label class="inline-flex items-center gap-2 text-sm font-medium text-gray-700 dark:text-gray-300">
                            <input type="checkbox" wire:model="landing_show_testimonials" class="h-5 w-5 rounded border-gray-300"> Testimoni
                        </label>
                        <label class="inline-flex items-center gap-2 text-sm font-medium text-gray-700 dark:text-gray-300">
                            <input type="checkbox" wire:model="landing_show_press" class="h-5 w-5 rounded border-gray-300"> Liputan media
                        </label>
                        <label class="inline-flex items-center gap-2 text-sm font-medium text-gray-700 dark:text-gray-300">
                            <input type="checkbox" wire:model="landing_show_faq" class="h-5 w-5 rounded border-gray-300"> FAQ
                        </label>
                        <label class="inline-flex items-center gap-2 text-sm font-medium text-gray-700 dark:text-gray-300">
                            <input type="checkbox" wire:model="landing_show_pricing" class="h-5 w-5 rounded border-gray-300"> Harga
                        </label>
                    </div>
                    <div class="grid gap-4 md:grid-cols-4">
                        <div>
                            <label class="text-sm font-medium text-gray-700 dark:text-gray-300">Statistik 1</label>
                            <input type="number" wire:model="landing_stat_1" min="0" class="mt-1 block w-full rounded-lg border-gray-300 shadow-sm px-4 py-2.5 border dark:bg-gray-800 dark:border-gray-600 dark:text-white">
                        </div>
                        <div>
                            <label class="text-sm font-medium text-gray-700 dark:text-gray-300">Statistik 2</label>
                            <input type="number" wire:model="landing_stat_2" min="0" class="mt-1 block w-full rounded-lg border-gray-300 shadow-sm px-4 py-2.5 border dark:bg-gray-800 dark:border-gray-600 dark:text-white">
                        </div>
                        <div>
                            <label class="text-sm font-medium text-gray-700 dark:text-gray-300">Statistik 3 (ribuan)</label>
                            <input type="number" wire:model="landing_stat_3" min="0" class="mt-1 block w-full rounded-lg border-gray-300 shadow-sm px-4 py-2.5 border dark:bg-gray-800 dark:border-gray-600 dark:text-white">
                        </div>
                        <div>
                            <label class="text-sm font-medium text-gray-700 dark:text-gray-300">Statistik 4 (%)</label>
                            <input type="number" wire:model="landing_stat_4" min="0" max="100" class="mt-1 block w-full rounded-lg border-gray-300 shadow-sm px-4 py-2.5 border dark:bg-gray-800 dark:border-gray-600 dark:text-white">
                        </div>
                    </div>
                </div>
            </div>

            <div class="fi-section rounded-xl bg-white shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10">
                <div class="fi-section-header px-6 py-4">
                    <h3 class="text-base font-semibold leading-6 text-gray-950 dark:text-white">SEO &amp; Footer</h3>
                </div>
                <div class="fi-section-content p-6 pt-0 grid gap-4">
                    <div>
                        <label class="text-sm font-medium text-gray-700 dark:text-gray-300">Deskripsi Situs Default</label>
                        <textarea wire:model="site_description" rows="3" maxlength="300" class="mt-1 block w-full rounded-lg border-gray-300 shadow-sm px-4 py-2.5 border dark:bg-gray-800 dark:border-gray-600 dark:text-white"></textarea>
                    </div>
                    <div>
                        <label class="text-sm font-medium text-gray-700 dark:text-gray-300">OG Image Default (path)</label>
                        <input type="text" wire:model="default_og_image" maxlength="255" class="mt-1 block w-full rounded-lg border-gray-300 shadow-sm px-4 py-2.5 border dark:bg-gray-800 dark:border-gray-600 dark:text-white">
                    </div>
                    <div>
                        <label class="text-sm font-medium text-gray-700 dark:text-gray-300">Teks Footer</label>
                        <input type="text" wire:model="footer_text" maxlength="500" class="mt-1 block w-full rounded-lg border-gray-300 shadow-sm px-4 py-2.5 border dark:bg-gray-800 dark:border-gray-600 dark:text-white">
                    </div>
                </div>
            </div>

            <div>
                <button type="submit" class="px-6 py-2.5 bg-indigo-600 text-white rounded-xl font-semibold hover:bg-indigo-700 transition">Simpan Pengaturan Website</button>
            </div>
        </div>
    </form>
</x-filament-panels::page>
