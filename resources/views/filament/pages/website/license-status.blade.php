<x-filament-panels::page>
    @php($state = $this->state)
    <div class="space-y-6">
        <div class="fi-section rounded-xl bg-white shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10">
            <div class="fi-section-header px-6 py-4">
                <h3 class="text-base font-semibold leading-6 text-gray-950 dark:text-white">Status Lisensi</h3>
                <p class="text-sm text-gray-500">1 lisensi = 1 domain = 1 instalasi = 1 brand.</p>
            </div>
            <div class="fi-section-content p-6 pt-0">
                <dl class="grid grid-cols-1 sm:grid-cols-2 gap-x-6 gap-y-3 text-sm">
                    <dt class="font-medium text-gray-500">Domain</dt>
                    <dd class="font-mono">{{ $state['domain'] }}</dd>
                    <dt class="font-medium text-gray-500">Status</dt>
                    <dd>
                        @if($state['payload'])
                            <span class="px-2 py-1 rounded-lg bg-green-100 text-green-700 text-xs font-bold">AKTIF</span>
                        @else
                            <span class="px-2 py-1 rounded-lg bg-red-100 text-red-700 text-xs font-bold">BELUM PAIRING / TIDAK VALID</span>
                        @endif
                    </dd>
                    @if($state['payload'])
                        <dt class="font-medium text-gray-500">Installation ID</dt>
                        <dd class="font-mono break-all">{{ $state['payload']['data']['installation_id'] ?? '-' }}</dd>
                        <dt class="font-medium text-gray-500">Berlaku hingga</dt>
                        <dd>{{ $state['payload']['data']['expires_at'] ?? '—' }}</dd>
                    @endif
                    <dt class="font-medium text-gray-500">Heartbeat terakhir</dt>
                    <dd>{{ $state['heartbeat']['last'] ? date('Y-m-d H:i:s', $state['heartbeat']['last']) : '—' }}</dd>
                    <dt class="font-medium text-gray-500">Offline sejak</dt>
                    <dd>{{ $state['heartbeat']['offline_since'] ? date('Y-m-d H:i:s', $state['heartbeat']['offline_since']) : '—' }}</dd>
                </dl>
                <p class="mt-4 text-xs text-gray-500">Kasir tetap berjalan offline selama grace period ({{ (int) ($state['heartbeat']['grace'] ?? 604800) / 86400 }} hari) bila server lisensi tidak terjangkau. Pindah domain = pairing ulang di <code>/__pair</code>.</p>
            </div>
        </div>

        <div class="flex gap-3">
            <button type="button" wire:click="deactivate" wire:confirm="Nonaktifkan lisensi instalasi ini? Aplikasi akan meminta pairing ulang." class="px-6 py-2.5 bg-red-600 text-white rounded-xl font-semibold hover:bg-red-700 transition">Nonaktifkan Lisensi</button>
        </div>
    </div>
</x-filament-panels::page>
