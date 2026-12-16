<?php

namespace App\Services\Pharmacy;

use App\Models\Prescription;
use App\Models\PrescriptionItem;
use App\Models\Product;
use App\Models\User;
use App\Scopes\OutletScope;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PrescriptionService
{
    public function create(array $data, User $user): Prescription
    {
        return DB::transaction(function () use ($data, $user) {
            $outletId = (int) ($data['outlet_id'] ?? 0);
            $key = $data['idempotency_key'] ?? null;
            if ($key) {
                $existing = Prescription::withoutGlobalScope(OutletScope::class)
                    ->where('idempotency_key', $key)->first();
                if ($existing) {
                    if ((int) $existing->outlet_id !== $outletId) {
                        throw ValidationException::withMessages(['idempotency_key' => 'Idempotency key sudah dipakai resep lain.']);
                    }

                    return $existing->load('items');
                }
            }

            $items = $data['items'] ?? [];
            if (! is_array($items) || count($items) === 0) {
                throw ValidationException::withMessages(['items' => 'Resep minimal berisi 1 item obat.']);
            }

            $prescribedDate = $data['prescribed_date'] ?? today()->toDateString();
            if (strtotime($prescribedDate) > strtotime(today()->toDateString())) {
                throw ValidationException::withMessages(['prescribed_date' => 'Tanggal resep tidak boleh di masa depan.']);
            }

            $rx = Prescription::withoutGlobalScope(OutletScope::class)->create([
                'prescription_number' => $this->generateNumber(),
                'outlet_id' => $outletId,
                'customer_id' => $data['customer_id'] ?? null,
                'patient_name' => $data['patient_name'],
                'patient_age' => $data['patient_age'] ?? null,
                'patient_gender' => $data['patient_gender'] ?? null,
                'patient_phone' => $data['patient_phone'] ?? null,
                'practitioner_name' => $data['practitioner_name'],
                'practitioner_license_number' => $data['practitioner_license_number'] ?? null,
                'prescribed_date' => $prescribedDate,
                'status' => Prescription::STATUS_DRAFT,
                'created_by' => $user->id,
                'document_path' => $data['document_path'] ?? null,
                'notes' => $data['notes'] ?? null,
                'idempotency_key' => $key,
            ]);

            foreach ($items as $idx => $row) {
                $product = Product::withoutGlobalScope(OutletScope::class)
                    ->where('id', (int) ($row['product_id'] ?? 0))->first();
                if (! $product || ($product->outlet_id !== null && (int) $product->outlet_id !== $outletId)) {
                    throw ValidationException::withMessages(["items.$idx.product_id" => 'Produk tidak tersedia di outlet resep.']);
                }
                $qty = Decimal::qty($row['quantity_prescribed'] ?? $row['quantity'] ?? 0);
                if (Decimal::cmp($qty, 0) <= 0) {
                    throw ValidationException::withMessages(["items.$idx.quantity_prescribed" => 'Jumlah resep harus lebih dari 0.']);
                }
                if (! Decimal::isWhole($qty)) {
                    throw ValidationException::withMessages(["items.$idx.quantity_prescribed" => 'Jumlah resep harus bilangan bulat satuan dasar.']);
                }
                PrescriptionItem::create([
                    'prescription_id' => $rx->id,
                    'product_id' => $product->id,
                    'medicine_name' => $row['medicine_name'] ?? $product->name,
                    'strength' => $row['strength'] ?? $product->strength,
                    'dosage' => $row['dosage'] ?? null,
                    'frequency' => $row['frequency'] ?? null,
                    'duration' => $row['duration'] ?? null,
                    'quantity_prescribed' => $qty,
                    'quantity_dispensed' => '0.000',
                    'refill_allowed' => (bool) ($row['refill_allowed'] ?? false),
                    'refill_count' => (int) ($row['refill_count'] ?? 0),
                    'instructions' => $row['instructions'] ?? null,
                ]);
            }

            return $rx->load('items');
        });
    }

    public function verify(Prescription $prescription, User $user): Prescription
    {
        $this->authorize($user, 'verify-prescription', 'Hanya apoteker/berwenang yang dapat memverifikasi resep.');

        return DB::transaction(function () use ($prescription, $user) {
            $rx = Prescription::withoutGlobalScope(OutletScope::class)
                ->where('id', $prescription->id)->lockForUpdate()->firstOrFail();
            if ($rx->status !== Prescription::STATUS_DRAFT) {
                throw ValidationException::withMessages(['status' => 'Hanya resep draft yang dapat diverifikasi.']);
            }
            if ($rx->items()->count() === 0) {
                throw ValidationException::withMessages(['items' => 'Resep tanpa item tidak dapat diverifikasi.']);
            }
            $rx->update([
                'status' => Prescription::STATUS_VERIFIED,
                'verified_by' => $user->id,
                'verified_at' => now(),
            ]);

            return $rx->fresh(['items']);
        });
    }

    public function reject(Prescription $prescription, User $user, string $reason): Prescription
    {
        $this->authorize($user, 'verify-prescription', 'Hanya apoteker/berwenang yang dapat menolak resep.');

        return DB::transaction(function () use ($prescription, $user, $reason) {
            $rx = Prescription::withoutGlobalScope(OutletScope::class)
                ->where('id', $prescription->id)->lockForUpdate()->firstOrFail();
            if ($rx->status !== Prescription::STATUS_DRAFT) {
                throw ValidationException::withMessages(['status' => 'Hanya resep draft yang dapat ditolak.']);
            }
            $rx->update([
                'status' => Prescription::STATUS_REJECTED,
                'verified_by' => $user->id,
                'verified_at' => now(),
                'notes' => trim(($rx->notes ? $rx->notes."\n" : '').'Ditolak: '.$reason),
            ]);

            return $rx->fresh(['items']);
        });
    }

    public function cancel(Prescription $prescription, User $user): Prescription
    {
        if (! $user->hasPermission('edit-farmasi') && ! $user->hasPermission('verify-prescription')) {
            throw new AuthorizationException('Anda tidak memiliki izin membatalkan resep.');
        }

        return DB::transaction(function () use ($prescription) {
            $rx = Prescription::withoutGlobalScope(OutletScope::class)
                ->where('id', $prescription->id)->lockForUpdate()->firstOrFail();
            if (in_array($rx->status, [Prescription::STATUS_DISPENSED, Prescription::STATUS_PARTIALLY_DISPENSED], true)) {
                throw ValidationException::withMessages(['status' => 'Resep yang sudah diserahkan tidak dapat dibatalkan.']);
            }
            $rx->update(['status' => Prescription::STATUS_CANCELLED]);

            return $rx->fresh(['items']);
        });
    }

    public function authorize(User $user, string $permission, string $message): void
    {
        if (! $user->hasPermission($permission)) {
            throw new AuthorizationException($message);
        }
    }

    /**
     * Validasi + kunci item resep sebelum checkout membuat order.
     *
     * @param  array<int, array{prescription_item_id?:int|null,product_id:int,quantity:int}>  $lines
     * @return array<int, array{item:PrescriptionItem,quantity:int}> keyed by cart line index
     */
    public function resolveForCheckout(?int $prescriptionId, array $lines, int $outletId, ?int $userId = null): array
    {
        if (! $prescriptionId) {
            return [];
        }
        $rx = Prescription::withoutGlobalScope(OutletScope::class)
            ->where('id', $prescriptionId)->lockForUpdate()->first();
        if (! $rx || (int) $rx->outlet_id !== $outletId) {
            throw ValidationException::withMessages(['prescription_id' => 'Resep tidak ditemukan di outlet ini.']);
        }
        if (! $rx->canDispense()) {
            throw ValidationException::withMessages(['prescription_id' => 'Resep belum diverifikasi apoteker atau sudah tidak aktif.']);
        }
        $validityDays = (int) (\App\Models\SystemSetting::getValue('pharmacy_prescription_validity_days', '0') ?: 0);
        if ($validityDays > 0 && $rx->prescribed_date && $rx->prescribed_date->addDays($validityDays)->lt(today())) {
            throw ValidationException::withMessages(['prescription_id' => 'Resep sudah melewati masa berlaku.']);
        }

        $rxItems = PrescriptionItem::where('prescription_id', $rx->id)
            ->lockForUpdate()->get()->keyBy('id');

        $resolved = [];
        foreach ($lines as $idx => $line) {
            $productId = (int) $line['product_id'];
            $qty = (int) $line['quantity'];
            $product = Product::withoutGlobalScope(OutletScope::class)
                ->where('id', $productId)->first();
            $needRx = $product ? $product->requiresPrescription() : false;

            $rxItem = null;
            if (! empty($line['prescription_item_id'])) {
                $rxItem = $rxItems->get((int) $line['prescription_item_id']);
            } elseif (! empty($line['requires_prescription'])) {
                $matches = $rxItems->where('product_id', $productId)->values();
                if ($matches->count() === 1) {
                    $rxItem = $matches->first();
                }
            }

            if ($needRx && ! $rxItem) {
                throw ValidationException::withMessages([
                    "items.$idx.product_id" => 'Obat ini memerlukan resep terverifikasi (prescription_item_id sesuai).',
                ]);
            }
            if (! $rxItem) {
                continue;
            }
            if ((int) $rxItem->product_id !== $productId) {
                throw ValidationException::withMessages(["items.$idx.prescription_item_id" => 'Item resep tidak sesuai dengan produk.']);
            }
            $remaining = $rxItem->remainingQuantity();
            if (Decimal::cmp($remaining, $qty) < 0) {
                throw ValidationException::withMessages([
                    "items.$idx.quantity" => "Jumlah melebihi sisa resep ({$remaining}).",
                ]);
            }
            $resolved[$idx] = ['item' => $rxItem, 'quantity' => $qty, 'prescription' => $rx];
        }

        return $resolved;
    }

    public function markDispensed(Prescription $rx, PrescriptionItem $item, int $orderId, int $orderItemId, int $qty, int $userId): void
    {
        $newQty = Decimal::qty(Decimal::add($item->quantity_dispensed, $qty));
        $prescribed = Decimal::qty($item->quantity_prescribed);
        $refillUsed = 0;
        if ($item->refill_allowed && Decimal::cmp($prescribed, 0) > 0) {
            // Siklus pengulangan yang sudah dimasuki (penuh pertama = 0).
            $cycles = (int) ceil(Decimal::float(Decimal::div($newQty, $prescribed, 6)));
            $refillUsed = max(0, min((int) $item->refill_count, $cycles - 1));
        }
        $item->update(['quantity_dispensed' => $newQty, 'refill_used' => $refillUsed]);

        \App\Models\PrescriptionDispensing::create([
            'prescription_id' => $rx->id,
            'prescription_item_id' => $item->id,
            'order_id' => $orderId,
            'order_item_id' => $orderItemId,
            'dispensed_by' => $userId,
            'quantity' => $qty,
            'dispensed_at' => now(),
        ]);

        $items = PrescriptionItem::where('prescription_id', $rx->id)->get();
        $allDone = $items->every(fn (PrescriptionItem $i) => Decimal::cmp($i->remainingQuantity(), 0) <= 0);
        $rx->update(['status' => $allDone ? Prescription::STATUS_DISPENSED : Prescription::STATUS_PARTIALLY_DISPENSED]);
    }

    /**
     * Simpan dokumen resep ke disk privat `local` (bukan public storage).
     * Nama file diacak; ekstensi dibatasi whitelist.
     */
    public function storeDocument(Prescription $prescription, \Illuminate\Http\UploadedFile $file, User $user): Prescription
    {
        $this->authorizeDocumentUpload($user);

        $ext = strtolower((string) $file->getClientOriginalExtension());
        $allowed = ['pdf', 'jpg', 'jpeg', 'png'];
        if (! in_array($ext, $allowed, true)) {
            throw ValidationException::withMessages(['document' => 'Dokumen resep harus PDF/JPG/PNG.']);
        }
        if ($file->getSize() > 5 * 1024 * 1024) {
            throw ValidationException::withMessages(['document' => 'Ukuran dokumen resep maksimal 5 MB.']);
        }

        return DB::transaction(function () use ($prescription, $file, $user, $ext) {
            $rx = Prescription::withoutGlobalScope(OutletScope::class)
                ->where('id', $prescription->id)->lockForUpdate()->firstOrFail();

            $old = $rx->document_path;
            $safeName = 'rx-'.$rx->id.'-'.bin2hex(random_bytes(12)).'.'.$ext;
            $dir = 'pharmacy/prescriptions/'.$rx->outlet_id;
            $path = $dir.'/'.$safeName;
            \Illuminate\Support\Facades\Storage::disk('local')->putFileAs($dir, $file, $safeName);

            if ($old && $old !== $path) {
                \Illuminate\Support\Facades\Storage::disk('local')->delete($old);
            }

            $rx->update([
                'document_path' => $path,
                'document_original_name' => mb_substr((string) ($file->getClientOriginalName() ?: 'resep.'.$ext), 0, 255),
                'document_uploaded_at' => now(),
            ]);

            return $rx->fresh(['items']);
        });
    }

    public function documentPayload(Prescription $prescription): array
    {
        $path = (string) $prescription->document_path;
        if ($path === '' || ! \Illuminate\Support\Facades\Storage::disk('local')->exists($path)) {
            abort(404, 'Dokumen resep belum diunggah.');
        }
        $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        $mime = match ($ext) {
            'pdf' => 'application/pdf',
            'png' => 'image/png',
            'jpg', 'jpeg' => 'image/jpeg',
            default => 'application/octet-stream',
        };
        $name = $prescription->document_original_name ?: basename($path);

        return [
            'content' => \Illuminate\Support\Facades\Storage::disk('local')->get($path),
            'mime' => $mime,
            'name' => $name,
        ];
    }

    private function authorizeDocumentUpload(User $user): void
    {
        if (! $user->hasPermission('create-farmasi') && ! $user->hasPermission('edit-farmasi')) {
            throw new AuthorizationException('Anda tidak memiliki izin mengunggah dokumen resep.');
        }
    }

    public function generateNumber(): string
    {
        $prefix = 'RX-'.now()->format('Ymd').'-';
        $last = Prescription::withoutGlobalScope(OutletScope::class)
            ->where('prescription_number', 'like', $prefix.'%')
            ->orderBy('prescription_number', 'desc')->first();
        $next = $last ? (int) substr($last->prescription_number, -4) + 1 : 1;

        return $prefix.str_pad((string) $next, 4, '0', STR_PAD_LEFT);
    }
}
