# FINANCIAL LOGIC — Pharma POS v1.0

Implementasi: `App\Services\Pharmacy\PharmacyFinanceService`; snapshot HPP di `order_items.cogs_total` dan `order_item_batches`; jurnal `App\Services\JournalService`.

## Pendapatan
- `gross_revenue` = Σ `orders.total_amount` untuk order `completed` pada outlet & periode (`created_at`).
- `returns` = Σ `returns.total_amount` untuk retur `completed` pada periode (`completed_at`).
- `net_revenue` = gross_revenue − returns.
- Diskon & pajak ditampilkan terpisah (`discounts`, `tax`) sesuai data order existing.
- `payments_received` = Σ payments berstatus sukses untuk order completed di periode; `receivable_current` = max(0, net_revenue − payments_received) sebagai indikator rekonsiliasi (bukan pengganti ledger piutang lengkap).

## Harga Pokok Penjualan (COGS) berbasis batch
- Saat checkout produk batch-managed, FEFO menentukan batch yang keluar; `order_items.cogs_total` = Σ(`qty batch × unit_cost batch`), detail di `order_item_batches`.
- `gross_cogs` laporan = Σ `cogs_total` (fallback `quantity × products.cost_price` hanya untuk produk non-batch/data lama).
- `return_cogs` = Σ `return_item_batches.unit_cost × quantity` (fallback harga pokok produk untuk data non-batch).
- `cogs` (neto) = gross_cogs − return_cogs.

## Laba
- `gross_profit` = net_revenue − cogs.
- `gross_margin_percent` = gross_profit / net_revenue × 100 (0 bila omzet ≤ 0).
- `operating_expenses` = Σ `expenses.amount` outlet & periode.
- `net_operating_profit` = `net_profit` = gross_profit − operating_expenses. (Biaya pajak penghasilan, fee payment gateway aktual belum tersedia sebagai data terpisah dan tidak diklaim.)

## Persediaan
- `inventory_valuation` = Σ (`quantity_available` batch active belum expired × unit_cost) + Σ (`quantity_quarantined` × unit_cost).
- `expired_inventory_loss` = Σ (`quantity_available` batch expired/lewat tanggal × unit_cost).
- Dead stock: stok aktif tanpa penjualan 90 hari; slow-moving: tanpa penjualan 30 hari.

## Break-Even Point
- Fixed costs = operating_expenses periode; variable costs = net COGS; contribution margin = net_revenue − variable costs; ratio = contribution / net_revenue.
- `break_even_revenue` = fixed_costs / ratio (null bila ratio ≤ 0).
- `break_even_units` = break_even_revenue / (net_revenue / units_sold) (null bila data tidak cukup).
- Simulasi target laba: `target_revenue` = (fixed_costs + target_profit) / ratio.
- Laporan `breakEven` API juga mengembalikan `actual_vs_target_revenue`.

## Rekonsiliasi & jurnal
- `JournalService::postOrderRevenue/reverseOrderRevenue/postOrderSplit/postSalesReturn` memakai `OrderItem::effectiveCogs()` dan HPP batch retur sehingga jurnal HPP mengikuti batch (fallback perilaku lama untuk non-batch).
- Pembatalan order/split bill/retur batch memulihkan alokasi batch dan tidak mengubah total COGS bersih secara ganda (diuji di `PharmacyInventoryTest`).
- **Belum tercakup**: rekonsiliasi bank/QRIS settlement otomatis, fee payment gateway aktual, laporan arus kas penuh, dan tutup buku — memakai modul finance existing; tidak diklaim selesai di laporan ini.
