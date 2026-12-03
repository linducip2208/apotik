<x-filament-panels::page>
    <form wire:submit="save">
        <div class="space-y-6">
            <div class="fi-section rounded-xl bg-white shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10">
                <div class="fi-section-header px-6 py-4">
                    <h3 class="text-base font-semibold leading-6 text-gray-950 dark:text-white">Unggah Media</h3>
                    <p class="text-sm text-gray-500">Gambar &amp; dokumen (maks 5 MB). Gambar besar otomatis diperkecil.</p>
                </div>
                <div class="fi-section-content p-6 pt-0 grid gap-4 md:grid-cols-3">
                    <div>
                        <label class="text-sm font-medium text-gray-700 dark:text-gray-300">File *</label>
                        <input type="file" wire:model="file" class="mt-1 block w-full text-sm">
                        @error('file') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="text-sm font-medium text-gray-700 dark:text-gray-300">Folder</label>
                        <input type="text" wire:model="folder" maxlength="50" class="mt-1 block w-full rounded-lg border-gray-300 shadow-sm px-4 py-2.5 border dark:bg-gray-800 dark:border-gray-600 dark:text-white">
                    </div>
                    <div>
                        <label class="text-sm font-medium text-gray-700 dark:text-gray-300">Teks Alt</label>
                        <input type="text" wire:model="alt" maxlength="255" class="mt-1 block w-full rounded-lg border-gray-300 shadow-sm px-4 py-2.5 border dark:bg-gray-800 dark:border-gray-600 dark:text-white">
                    </div>
                </div>
            </div>
            <div>
                <button type="submit" class="px-6 py-2.5 bg-indigo-600 text-white rounded-xl font-semibold hover:bg-indigo-700 transition">Unggah</button>
            </div>
        </div>
    </form>
</x-filament-panels::page>
