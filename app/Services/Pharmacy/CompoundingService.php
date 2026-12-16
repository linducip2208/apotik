<?php

namespace App\Services\Pharmacy;

use App\Models\CompoundingConsumption;
use App\Models\CompoundingIngredient;
use App\Models\CompoundingPreparation;
use App\Models\Prescription;
use App\Models\Product;
use App\Models\ProductBatch;
use App\Models\StockMovement;
use App\Models\User;
use App\Scopes\OutletScope;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CompoundingService
{
    public const TYPES = ['puyer', 'kapsul', 'salep', 'krim', 'sirup', 'lainnya'];

    public function __construct(
        private PharmacyUnitConverter $converter,
        private BatchInventoryService $inventory
    ) {}

    public function create(array $data, User $user): CompoundingPreparation
    {
        return DB::transaction(function () use ($data, $user) {
            $outletId = (int) ($data['outlet_id'] ?? 0);
            $key = $data['idempotency_key'] ?? null;
            if ($key) {
                $existing = CompoundingPreparation::withoutGlobalScope(OutletScope::class)
                    ->where('idempotency_key', $key)->first();
                if ($existing) {
                    if ((int) $existing->outlet_id !== $outletId) {
                        throw ValidationException::withMessages(['idempotency_key' => 'Idempotency key sudah dipakai racikan lain.']);
                    }

                    return $existing->load(['ingredients', 'consumptions']);
                }
            }

            if (! in_array($data['preparation_type'] ?? 'puyer', self::TYPES, true)) {
                throw ValidationException::withMessages(['preparation_type' => 'Jenis sediaan tidak valid.']);
            }
            $rx = Prescription::withoutGlobalScope(OutletScope::class)
                ->where('id', (int) ($data['prescription_id'] ?? 0))->first();
            if (! $rx || (int) $rx->outlet_id !== $outletId) {
                throw ValidationException::withMessages(['prescription_id' => 'Racikan wajib terhubung resep pada outlet ini.']);
            }
            if (in_array($rx->status, [Prescription::STATUS_REJECTED, Prescription::STATUS_CANCELLED], true)) {
                throw ValidationException::withMessages(['prescription_id' => 'Resep sudah ditolak/dibatalkan.']);
            }

            $ingredients = $data['ingredients'] ?? [];
            if (! is_array($ingredients) || count($ingredients) === 0) {
                throw ValidationException::withMessages(['ingredients' => 'Racikan minimal memiliki 1 bahan.']);
            }

            $ingredientCost = '0.00';
            $rows = [];
            foreach ($ingredients as $idx => $row) {
                $product = Product::withoutGlobalScope(OutletScope::class)
                    ->where('id', (int) ($row['product_id'] ?? 0))->first();
                if (! $product || ($product->outlet_id !== null && (int) $product->outlet_id !== $outletId)) {
                    throw ValidationException::withMessages(["ingredients.$idx.product_id" => 'Bahan tidak tersedia di outlet ini.']);
                }
                $base = $this->converter->toBase($product, $row['quantity'] ?? 0, isset($row['unit_id']) ? (int) $row['unit_id'] : null);
                if (! Decimal::isWhole($base['quantity'])) {
                    throw ValidationException::withMessages(["ingredients.$idx.quantity" => 'Kuantitas bahan satuan dasar harus bilangan bulat.']);
                }
                if (! Decimal::isPositive($base['quantity'])) {
                    throw ValidationException::withMessages(["ingredients.$idx.quantity" => 'Kuantitas bahan harus lebih dari 0.']);
                }
                $preview = $this->estimateFefoCost((int) $product->id, $outletId, $base['quantity']);
                $ingredientCost = Decimal::add($ingredientCost, $preview, 2);
                $rows[] = [
                    'product_id' => $product->id,
                    'unit_id' => $row['unit_id'] ?? null,
                    'quantity' => Decimal::qty($row['quantity']),
                    'base_quantity' => $base['quantity'],
                    'unit_cost' => Decimal::money(Decimal::div($preview, $base['quantity'], 4)),
                    'subtotal' => $preview,
                ];
            }

            $packaging = Decimal::money($data['packaging_cost'] ?? 0);
            $service = Decimal::money($data['service_fee'] ?? 0);
            $total = Decimal::money(Decimal::add(Decimal::add($ingredientCost, $packaging, 2), $service, 2));

            $prep = CompoundingPreparation::withoutGlobalScope(OutletScope::class)->create([
                'preparation_number' => $this->generateNumber(),
                'outlet_id' => $outletId,
                'prescription_id' => $rx->id,
                'customer_id' => $data['customer_id'] ?? $rx->customer_id,
                'preparation_type' => $data['preparation_type'] ?? 'puyer',
                'name' => $data['name'],
                'quantity' => Decimal::qty($data['quantity'] ?? 1),
                'unit_label' => $data['unit_label'] ?? null,
                'packaging_cost' => $packaging,
                'service_fee' => $service,
                'ingredient_cost' => $ingredientCost,
                'total_cost' => $total,
                'price' => Decimal::money($data['price'] ?? $total),
                'status' => CompoundingPreparation::STATUS_DRAFT,
                'requested_by' => $user->id,
                'idempotency_key' => $key,
                'notes' => $data['notes'] ?? null,
            ]);
            foreach ($rows as $row) {
                CompoundingIngredient::create(['compounding_preparation_id' => $prep->id] + $row);
            }

            return $prep->load(['ingredients', 'consumptions']);
        });
    }

    public function verify(CompoundingPreparation $prep, User $user): CompoundingPreparation
    {
        if (! $user->hasPermission('verify-compounding')) {
            throw new AuthorizationException('Hanya apoteker/berwenang yang dapat memverifikasi racikan.');
        }

        return DB::transaction(function () use ($prep, $user) {
            $fresh = CompoundingPreparation::withoutGlobalScope(OutletScope::class)
                ->where('id', $prep->id)->lockForUpdate()->firstOrFail();
            if ($fresh->status !== CompoundingPreparation::STATUS_DRAFT) {
                throw ValidationException::withMessages(['status' => 'Hanya racikan draft yang dapat diverifikasi.']);
            }
            $fresh->update([
                'status' => CompoundingPreparation::STATUS_VERIFIED,
                'verified_by' => $user->id,
                'verified_at' => now(),
            ]);

            return $fresh->fresh(['ingredients', 'consumptions']);
        });
    }

    /**
     * Serahkan racikan: konsumsi bahan FEFO tepat satu kali (idempoten).
     */
    public function dispense(CompoundingPreparation $prep, User $user): CompoundingPreparation
    {
        if (! $user->hasPermission('dispense-compounding')) {
            throw new AuthorizationException('Anda tidak memiliki izin menyerahkan racikan.');
        }

        return DB::transaction(function () use ($prep, $user) {
            $fresh = CompoundingPreparation::withoutGlobalScope(OutletScope::class)
                ->where('id', $prep->id)->lockForUpdate()->firstOrFail();

            // Idempoten: retry setelah sukses mengembalikan data yang sama tanpa konsumsi ulang.
            if ($fresh->status === CompoundingPreparation::STATUS_DISPENSED) {
                return $fresh->load(['ingredients', 'consumptions']);
            }
            if ($fresh->status !== CompoundingPreparation::STATUS_VERIFIED) {
                throw ValidationException::withMessages(['status' => 'Racikan harus diverifikasi sebelum diserahkan.']);
            }

            $rx = Prescription::withoutGlobalScope(OutletScope::class)
                ->where('id', $fresh->prescription_id)->lockForUpdate()->firstOrFail();
            if ((int) $rx->outlet_id !== (int) $fresh->outlet_id || ! $rx->canDispense()) {
                throw ValidationException::withMessages(['prescription_id' => 'Resep racikan belum diverifikasi atau tidak aktif.']);
            }

            $ingredientCost = '0.00';
            foreach ($fresh->ingredients()->get() as $ingredient) {
                $product = Product::withoutGlobalScope(OutletScope::class)
                    ->where('id', $ingredient->product_id)->lockForUpdate()->firstOrFail();
                $allocations = $this->inventory->allocateFefo(
                    (int) $ingredient->product_id,
                    (int) $fresh->outlet_id,
                    $ingredient->base_quantity,
                    [
                        'type' => 'compounding',
                        'reference_type' => 'compounding',
                        'reference_id' => $fresh->id,
                        'idempotency_prefix' => 'compound:'.$fresh->id,
                        'notes' => 'Pemakaian bahan racikan #'.$fresh->preparation_number,
                    ],
                    $user->id
                );

                $qty = Decimal::qty($ingredient->base_quantity);
                $product->decrement('current_stock', (int) $qty);
                StockMovement::withoutGlobalScope(OutletScope::class)->create([
                    'product_id' => $product->id,
                    'outlet_id' => $fresh->outlet_id,
                    'type' => 'out',
                    'quantity' => (int) $qty,
                    'batch_id' => $allocations[0]['batch_id'] ?? null,
                    'unit_cost' => $allocations[0]['unit_cost'] ?? null,
                    'reference_type' => 'compounding',
                    'reference_id' => $fresh->id,
                    'notes' => 'Bahan racikan #'.$fresh->preparation_number,
                ]);

                foreach ($allocations as $alloc) {
                    CompoundingConsumption::create([
                        'compounding_preparation_id' => $fresh->id,
                        'product_id' => $ingredient->product_id,
                        'batch_id' => $alloc['batch_id'],
                        'quantity' => $alloc['quantity'],
                        'unit_cost' => $alloc['unit_cost'],
                        'total_cost' => $alloc['total_cost'],
                    ]);
                    $ingredientCost = Decimal::add($ingredientCost, $alloc['total_cost'], 2);
                }
            }

            $total = Decimal::money(Decimal::add(
                Decimal::add($ingredientCost, $fresh->packaging_cost, 2),
                $fresh->service_fee,
                2
            ));
            $fresh->update([
                'ingredient_cost' => $ingredientCost,
                'total_cost' => $total,
                'price' => Decimal::cmp($fresh->price, 0) > 0 ? $fresh->price : $total,
                'status' => CompoundingPreparation::STATUS_DISPENSED,
                'dispensed_at' => now(),
                'dispensed_by' => $user->id,
            ]);

            return $fresh->fresh(['ingredients', 'consumptions']);
        });
    }

    /**
     * Estimasi biaya bahan mengikuti urutan FEFO tanpa mengurangi stok.
     */
    public function estimateFefoCost(int $productId, int $outletId, mixed $baseQty): string
    {
        $remaining = Decimal::qty($baseQty);
        $cost = '0.00';
        $batches = ProductBatch::withoutGlobalScope(OutletScope::class)
            ->where('outlet_id', $outletId)
            ->where('product_id', $productId)
            ->where('status', ProductBatch::STATUS_ACTIVE)
            ->whereDate('expiry_date', '>=', today())
            ->where('quantity_available', '>', 0)
            ->orderBy('expiry_date')->orderBy('id')->get();
        foreach ($batches as $batch) {
            if (Decimal::cmp($remaining, 0) <= 0) {
                break;
            }
            $available = Decimal::qty($batch->quantity_available);
            $take = Decimal::cmp($available, $remaining) < 0 ? $available : $remaining;
            $cost = Decimal::money(Decimal::add($cost, Decimal::mul($take, $batch->unit_cost, 4), 2));
            $remaining = Decimal::qty(Decimal::sub($remaining, $take));
        }
        if (Decimal::cmp($remaining, 0) > 0) {
            throw ValidationException::withMessages(['ingredients' => 'Stok bahan tidak cukup untuk racikan.']);
        }

        return $cost;
    }

    public function labelData(CompoundingPreparation $prep): array
    {
        $prep->loadMissing(['ingredients.product', 'prescription', 'outlet']);

        return [
            'preparation_number' => $prep->preparation_number,
            'name' => $prep->name,
            'type' => $prep->preparation_type,
            'quantity' => $prep->quantity,
            'unit_label' => $prep->unit_label,
            'patient_name' => $prep->prescription?->patient_name,
            'practitioner_name' => $prep->prescription?->practitioner_name,
            'ingredients' => $prep->ingredients->map(fn ($i) => [
                'name' => $i->product?->name,
                'quantity' => $i->quantity,
            ])->all(),
            'dispensed_at' => $prep->dispensed_at?->toIso8601String(),
            'outlet' => $prep->outlet?->name,
        ];
    }

    public function generateNumber(): string
    {
        $prefix = 'RAC-'.now()->format('Ymd').'-';
        $last = CompoundingPreparation::withoutGlobalScope(OutletScope::class)
            ->where('preparation_number', 'like', $prefix.'%')
            ->orderBy('preparation_number', 'desc')->first();
        $next = $last ? (int) substr($last->preparation_number, -4) + 1 : 1;

        return $prefix.str_pad((string) $next, 4, '0', STR_PAD_LEFT);
    }
}
