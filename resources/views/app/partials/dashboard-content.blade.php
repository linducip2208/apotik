<div class="dash-head">
    <div class="dash-head-copy">
        <div class="dash-head-meta">
            <span class="dash-live"><span class="pulse"></span>Register open</span>
            <span class="dash-head-dot" aria-hidden="true"></span>
            <span>{{ $today->translatedFormat('l, d F Y') }}</span>
        </div>
        <h1 class="dash-title">{{ $greeting }}, {{ explode(' ', trim($user?->name ?? 'Kasir'))[0] }}.</h1>
        <p class="dash-subtitle">
            Ringkasan live hari ini: <strong>{{ number_format($todayCount, 0, ',', '.') }} transaksi</strong> selesai,
            pendapatan <strong>{{ tillora_rp($todayRevenue) }}</strong>. Jam ramai sekitar <strong>{{ $peakLabel }}</strong>.
        </p>
    </div>
    <div class="dash-head-actions">
        <a class="btn btn-light" href="{{ url('/export/laporan/penjualan') }}"><i class="bi bi-download"></i><span>Export</span></a>
        <a class="btn btn-primary" href="{{ url('/pos') }}"><i class="bi bi-upc-scan"></i><span>Buka kasir</span></a>
    </div>
</div>

<div class="row g-app mb-4">
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="dash-kpi">
            <div class="dash-kpi-top">
                <span class="dash-kpi-label">Pendapatan hari ini</span>
                <span class="icon-box tone-primary"><i class="bi bi-currency-dollar"></i></span>
            </div>
            <div class="dash-kpi-value">{{ tillora_rp($todayRevenue) }}</div>
            <div class="dash-kpi-foot">
                <span class="kpi-delta {{ $pctRev >= 0 ? 'is-up' : 'is-down' }}">{{ number_format(abs($pctRev), 1) }}%</span>
                <span>vs kemarin ({{ tillora_rp($yRevenue) }})</span>
            </div>
            <div class="dash-kpi-spark"><canvas id="sparkRev"></canvas></div>
        </div>
    </div>
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="dash-kpi">
            <div class="dash-kpi-top">
                <span class="dash-kpi-label">Transaksi</span>
                <span class="icon-box tone-cyan"><i class="bi bi-receipt"></i></span>
            </div>
            <div class="dash-kpi-value">{{ number_format($todayCount, 0, ',', '.') }}</div>
            <div class="dash-kpi-foot">
                <span class="kpi-delta {{ $pctCount >= 0 ? 'is-up' : 'is-down' }}">{{ number_format(abs($pctCount), 1) }}%</span>
                <span>vs kemarin</span>
            </div>
            <div class="dash-kpi-spark"><canvas id="sparkCount"></canvas></div>
        </div>
    </div>
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="dash-kpi">
            <div class="dash-kpi-top">
                <span class="dash-kpi-label">Rata-rata struk</span>
                <span class="icon-box tone-success"><i class="bi bi-basket"></i></span>
            </div>
            <div class="dash-kpi-value">{{ tillora_rp($avgBasket) }}</div>
            <div class="dash-kpi-foot">
                <span class="kpi-delta is-up">{{ number_format($itemsPerBasket, 1) }}</span>
                <span>item per struk</span>
            </div>
            <div class="dash-kpi-spark"><canvas id="sparkAvg"></canvas></div>
        </div>
    </div>
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="dash-kpi">
            <div class="dash-kpi-top">
                <span class="dash-kpi-label">Gross margin</span>
                <span class="icon-box tone-warning"><i class="bi bi-percent"></i></span>
            </div>
            <div class="dash-kpi-value">{{ number_format($margin, 1) }}%</div>
            <div class="dash-kpi-foot">
                <span class="kpi-delta is-up">live</span>
                <span>pendapatan dikurangi HPP</span>
            </div>
            <div class="dash-kpi-spark"><canvas id="sparkMargin"></canvas></div>
        </div>
    </div>
</div>

<div class="row g-app mb-4">
    <div class="col-xl-8 mb-4 mb-xl-0">
        <div class="card dash-panel h-100">
            <div class="card-header">
                <div>
                    <h2 class="card-title">Tren pendapatan</h2>
                    <p class="card-subtitle">30 hari terakhir dibanding 30 hari sebelumnya</p>
                </div>
                <a class="btn btn-light btn-sm" href="{{ url('/app/sales-overview') }}">Detail <i class="bi bi-arrow-up-right"></i></a>
            </div>
            <div class="card-body pb-3">
                <div class="chart-box chart-lg"><canvas id="dashRevenue"></canvas></div>
                <div class="chart-legend">
                    <span><i class="legend-dot" style="background: var(--app-primary);"></i>Periode ini</span>
                    <span><i class="legend-dot" style="background: #94A3B8;"></i>Periode lalu</span>
                </div>
            </div>
        </div>
    </div>
    <div class="col-xl-4">
        <div class="card dash-goal h-100">
            <div class="dash-goal-top">
                <div>
                    <h2 class="dash-goal-title">Target harian</h2>
                    <p class="dash-goal-sub">Progres penjualan hari ini</p>
                </div>
                <span class="dash-goal-chip"><i class="bi bi-bullseye"></i>{{ round($dailyPct) }}%</span>
            </div>
            <div class="dash-goal-ring-wrap">
                <div class="dash-goal-ring" style="--pct: {{ max(0, min(100, $dailyPct)) }};">
                    <div class="dash-goal-ring-in">
                        <strong>{{ round($dailyPct) }}%</strong>
                        <span>tercapai</span>
                    </div>
                </div>
            </div>
            <div class="dash-goal-amount">{{ tillora_rp($todayRevenue) }} <span>/ {{ tillora_rp($dailyTarget) }}</span></div>
            <ul class="dash-goal-facts">
                <li><span>Pelanggan dilayani</span><strong>{{ number_format($customersToday, 0, ',', '.') }}</strong></li>
                <li><span>Item per struk</span><strong>{{ number_format($itemsPerBasket, 1) }}</strong></li>
                <li><span>Jam ramai</span><strong>{{ $peakLabel }}</strong></li>
            </ul>
            <div class="dash-goal-actions">
                <a class="btn btn-light btn-sm" href="{{ url('/pos') }}"><i class="bi bi-upc-scan"></i>Transaksi baru</a>
                <a class="btn dash-btn-ghost btn-sm" href="{{ url('/app/shift-management') }}"><i class="bi bi-calendar-week"></i>Shift saya</a>
            </div>
        </div>
    </div>
</div>

<div class="row g-app mb-4">
    <div class="col-xl-8 mb-4 mb-xl-0">
        <div class="card dash-panel table-card h-100">
            <div class="card-header">
                <div>
                    <h2 class="card-title">Transaksi terbaru</h2>
                    <p class="card-subtitle">Penjualan terakhir dari semua kasir</p>
                </div>
                <a class="btn btn-light btn-sm" href="{{ url('/app/sales-list') }}">Lihat semua <i class="bi bi-arrow-right"></i></a>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead>
                        <tr>
                            <th>Struk</th>
                            <th>Pelanggan</th>
                            <th class="table-num">Item</th>
                            <th class="table-num">Total</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($recent->take(7) as $o)
                        <tr>
                            <td>
                                <div class="cell-receipt">
                                    <span class="receipt-icon"><i class="bi bi-receipt"></i></span>
                                    <div>
                                        <span class="table-id">{{ $o->order_number }}</span>
                                        <span class="cell-sub">{{ $o->created_at->format('d M · H:i') }}</span>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <div class="cell-user">
                                    <span class="avatar tone-{{ $o->customer ? 'primary' : 'neutral' }}">{{ strtoupper(substr($o->customer?->name ?? 'WL', 0, 2)) }}</span>
                                    <div>
                                        <span class="cell-title">{{ $o->customer?->name ?? 'Walk-in' }}</span>
                                        <span class="cell-sub">{{ $o->outlet?->name ?? '-' }}</span>
                                    </div>
                                </div>
                            </td>
                            <td class="table-num text-muted">{{ $o->order_items_count }}</td>
                            <td class="table-num fw-semibold">{{ tillora_rp($o->total_amount) }}</td>
                            <td>
                                <span class="status-badge {{ $o->order_status === 'completed' ? 'status-success' : ($o->order_status === 'cancelled' ? 'status-danger' : 'status-info') }}">{{ ucfirst($o->order_status) }}</span>
                            </td>
                        </tr>
                        @empty
                        <tr><td colspan="5" class="text-center text-muted py-5">Belum ada transaksi. Mulai dari kasir untuk mencatat penjualan pertama.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="col-xl-4 d-flex flex-column gap-4">
        <div class="card dash-panel">
            <div class="card-header">
                <div>
                    <h2 class="card-title">Penjualan per toko</h2>
                    <p class="card-subtitle">Porsi pendapatan hari ini</p>
                </div>
            </div>
            <div class="card-body">
                <div class="dash-donut-wrap">
                    <canvas id="salesByOutlet"></canvas>
                    <div class="dash-donut-center">
                        <span>Total</span>
                        <strong>{{ tillora_rp($todayRevenue) }}</strong>
                    </div>
                </div>
                <ul class="legend-list dash-legend-list">
                    @forelse($byOutlet as $i => $r)
                    <li>
                        <span><i class="legend-dot" style="background: {{ ['var(--app-primary)','var(--app-accent)','var(--app-teal)','var(--app-warning)','var(--app-violet)'][$i % 5] }};"></i>{{ $r->outlet?->name ?? 'Outlet #'.$r->outlet_id }}</span>
                        <strong>{{ tillora_rp($r->total) }}</strong>
                    </li>
                    @empty
                    <li class="text-muted">Belum ada penjualan hari ini.</li>
                    @endforelse
                </ul>
            </div>
        </div>
        <div class="card dash-panel flex-grow-1">
            <div class="card-header">
                <div>
                    <h2 class="card-title">Tim shift</h2>
                    <p class="card-subtitle">Yang sedang bertugas saat ini</p>
                </div>
                <a class="btn btn-light btn-sm" href="{{ url('/app/shift-management') }}">Rota <i class="bi bi-arrow-right"></i></a>
            </div>
            <div class="card-body">
                <ul class="dash-team-list">
                    @forelse($shifts as $s)
                    @php
                        $u = is_object($s) && isset($s->user) && $s->user instanceof \App\Models\User ? $s->user : $s;
                        $initials = strtoupper(substr($u->name ?? '?', 0, 1)) . strtoupper(substr(explode(' ', trim($u->name ?? '?'))[1] ?? '', 0, 1));
                        $isActive = !is_object($s) || !isset($s->status) || $s->status === 'open';
                    @endphp
                    <li>
                        <span class="dash-team-avatar tone-{{ ['primary','cyan','success','warning','violet'][$loop->index % 5] }}">{{ $initials ?: '?' }}</span>
                        <div class="dash-team-main">
                            <strong>{{ $u->name ?? '-' }}</strong>
                            <span>{{ ucfirst($u->role ?? 'staff') }} @if(is_object($s) && isset($s->outlet) && $s->outlet) · {{ $s->outlet->name }} @endif</span>
                        </div>
                        <span class="status-badge {{ $isActive ? 'status-success' : 'status-neutral' }}">{{ $isActive ? 'Aktif' : 'Standby' }}</span>
                    </li>
                    @empty
                    <li class="dash-stock-empty"><i class="bi bi-people"></i>Belum ada tim yang tercatat di shift.</li>
                    @endforelse
                </ul>
            </div>
        </div>
    </div>
</div>

<div class="row g-app mb-4">
    <div class="col-xl-8 mb-4 mb-xl-0">
        <div class="card dash-panel h-100">
            <div class="card-header">
                <div>
                    <h2 class="card-title">Peringatan stok</h2>
                    <p class="card-subtitle">Diurutkan dari yang paling kritis</p>
                </div>
                <a class="btn btn-light btn-sm" href="{{ url('/app/low-stock-alerts') }}">Semua <i class="bi bi-arrow-right"></i></a>
            </div>
            <div class="card-body">
                <div class="dash-stock-summary">
                    <div class="is-out"><span>Habis</span><strong>{{ $outOfStock }}</strong></div>
                    <div class="is-critical"><span>Kritis</span><strong>{{ $criticalCount }}</strong></div>
                    <div class="is-low"><span>Rendah</span><strong>{{ $lowStock->count() }}</strong></div>
                </div>
                <ul class="dash-stock-list">
                    @forelse($lowStock->take(5) as $p)
                    @php
                        $img = $p->image;
                        $imgUrl = $img ? (str_starts_with($img, 'http') ? $img : (str_starts_with($img, 'storage/') ? asset($img) : asset('storage/'.$img))) : asset('app-assets/images/products/mug.svg');
                        $isOut = $p->current_stock <= 0;
                        $isCritical = ! $isOut && $p->current_stock <= ($p->min_stock / 2);
                    @endphp
                    <li class="dash-stock-item {{ $isOut ? 'sev-out' : ($isCritical ? 'sev-critical' : 'sev-low') }}">
                        <span class="dash-stock-thumb">
                            <img src="{{ $imgUrl }}" onerror="this.onerror=null;this.src='{{ asset('app-assets/images/products/mug.svg') }}'" alt="">
                        </span>
                        <div class="dash-stock-main">
                            <span class="dash-stock-name" title="{{ $p->name }}">{{ $p->name }}</span>
                            <span class="dash-stock-meta">{{ $p->sku }} · {{ $p->category?->name ?? 'Tanpa kategori' }}</span>
                        </div>
                        <div class="dash-stock-num">
                            <span class="sev-pill">{{ $isOut ? 'Habis' : ($isCritical ? 'Kritis' : 'Rendah') }}</span>
                            <span><strong>{{ $p->current_stock }}</strong> / {{ $p->min_stock }} min</span>
                        </div>
                        <a class="btn-reorder" href="{{ url('/app/purchase-create') }}"><i class="bi bi-cart-plus"></i>Reorder</a>
                    </li>
                    @empty
                    <li class="dash-stock-empty"><i class="bi bi-check-circle"></i>Stok aman, tidak ada produk di bawah minimum.</li>
                    @endforelse
                </ul>
            </div>
        </div>
    </div>
    <div class="col-xl-4">
        <div class="card dash-panel h-100">
            <div class="card-header">
                <div>
                    <h2 class="card-title">Performa outlet</h2>
                    <p class="card-subtitle">Realisasi bulan ini terhadap target</p>
                </div>
                <a class="btn btn-light btn-sm" href="{{ url('/app/store-performance') }}">Semua</a>
            </div>
            <div class="card-body">
                <div class="dash-outlet-list">
                    @forelse($storePerf->take(4) as $sp)
                    <div class="dash-outlet">
                        <div class="dash-outlet-top">
                            <div>
                                <strong>{{ $sp->outlet->name }}</strong>
                                <span>{{ $sp->outlet->code ?? 'Outlet' }} · {{ tillora_rp($sp->mtd) }}</span>
                            </div>
                            <span class="dash-outlet-pct">{{ round($sp->pct) }}%</span>
                        </div>
                        <div class="dash-outlet-bar"><span style="width: {{ min(100, round($sp->pct)) }}%;"></span></div>
                        <small>Target bulan ini {{ tillora_rp($sp->target) }}</small>
                    </div>
                    @empty
                    <p class="text-muted small mb-0">Belum ada data outlet aktif.</p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row g-app mb-4">
    <div class="col-lg-6 mb-4 mb-lg-0">
        <div class="card dash-panel h-100">
            <div class="card-header">
                <div>
                    <h2 class="card-title">Produk terlaris</h2>
                    <p class="card-subtitle">Berdasarkan unit terjual minggu ini</p>
                </div>
                <a class="btn btn-light btn-sm" href="{{ url('/app/products-list') }}">Detail</a>
            </div>
            <div class="card-body">
                @forelse($topProducts as $i => $t)
                <div class="dash-rank">
                    <div class="dash-rank-top">
                        <span class="dash-rank-no">{{ $i + 1 }}</span>
                        <span class="dash-rank-name" title="{{ $t->product?->name ?? 'Produk #'.$t->product_id }}">{{ $t->product?->name ?? 'Produk #'.$t->product_id }}</span>
                        <span class="dash-rank-qty">{{ $t->qty }} terjual</span>
                    </div>
                    <div class="dash-rank-bar"><span style="width: {{ round($t->qty / $maxQty * 100) }}%;"></span></div>
                </div>
                @empty
                <p class="text-muted small mb-0">Belum ada penjualan minggu ini.</p>
                @endforelse
            </div>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="card dash-panel h-100">
            <div class="card-header">
                <div>
                    <h2 class="card-title">Penjualan per jam</h2>
                    <p class="card-subtitle">Hari ini, semua kasir (08–21)</p>
                </div>
            </div>
            <div class="card-body">
                <div class="chart-box dash-chart-sm"><canvas id="hourlySales"></canvas></div>
                <div class="alert-strip is-info mt-3 py-2">
                    <i class="bi bi-lightning-charge"></i>
                    <span class="small flex-grow-1">Puncak jam <strong class="text-heading">{{ $peakLabel }}</strong>. Pertimbangkan menambah kasir bila antrean meningkat.</span>
                </div>
            </div>
        </div>
    </div>
</div>
