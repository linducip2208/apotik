# IMPLEMENTATION PLAN — Pharma POS v1.0

1. **Database**: pharmacy core migration (products classification, batches, prescriptions, compounding, order COGS, ledger, purchase receipts, return batch traceability, permissions).
2. **Models**: ProductBatch, InventoryLedger, OrderItemBatch, Prescription, PrescriptionItem, PrescriptionDispensing, CompoundingPreparation, CompoundingIngredient, CompoundingConsumption, PurchaseReceipt, PurchaseReceiptItem, ReturnItemBatch; extend Product, Order, OrderItem, StockMovement, Retur, ReturnItem, PurchaseOrder, SystemSetting.
3. **Services**:
   - `Pharmacy\Decimal` (bcmath arithmetic, 3-decimal quantity, 2-decimal money).
   - `Pharmacy\PharmacyUnitConverter` (unit conversions, direct/reverse, validation).
   - `Pharmacy\BatchInventoryService` (receive, FEFO allocate with row locks, adjust, status/quarantine, write-off, restore return).
   - `Pharmacy\PharmacyCheckoutIntegration` or inline in `CheckoutService` (batch allocation + prescription gate + COGS snapshot).
   - `Pharmacy\PrescriptionService` (idempotent create, pharmacist verification, reject, partial dispensing logic used by checkout).
   - `Pharmacy\CompoundingService` (idempotent create, verify, dispense once, consumption cost).
   - `Pharmacy\PurchaseReceivingService` (partial receiving, batches, atomic, idempotent).
   - `Pharmacy\PharmacyFinanceService` (batch COGS, P&L, valuation, expiry loss, best/slow/dead stock, BEP).
4. **Checkout/returns/journal integration**: preserve legacy non-batch flow; add batch-aware paths and COGS.
5. **API v1 + Web UI**: pharmacy catalog, batches, expiration, prescriptions, compounding, receipts, reports; RBAC + outlet isolation.
6. **Alerts**: `pharmacy:expiry-alerts` command with configurable thresholds; scheduled.
7. **Tests**: new pharmacy feature/unit tests covering critical scenarios; full regression suite.
8. **Docs**: required docs with honest status/blockers.
