<?php

namespace App\Models;

use App\Traits\HasOutletScope;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Prescription extends Model
{
    use HasFactory, HasOutletScope, SoftDeletes;

    public const STATUS_DRAFT = 'draft';

    public const STATUS_VERIFIED = 'verified';

    public const STATUS_PARTIALLY_DISPENSED = 'partially_dispensed';

    public const STATUS_DISPENSED = 'dispensed';

    public const STATUS_REJECTED = 'rejected';

    public const STATUS_CANCELLED = 'cancelled';

    protected $fillable = [
        'prescription_number', 'outlet_id', 'customer_id', 'patient_name',
        'patient_age', 'patient_gender', 'patient_phone', 'practitioner_name',
        'practitioner_license_number', 'prescribed_date', 'status', 'verified_by',
        'verified_at', 'created_by', 'document_path', 'document_original_name',
        'document_uploaded_at', 'notes', 'idempotency_key',
    ];

    protected function casts(): array
    {
        return [
            'prescribed_date' => 'date',
            'verified_at' => 'datetime',
            'document_uploaded_at' => 'datetime',
            'patient_age' => 'integer',
        ];
    }

    public function outlet(): BelongsTo
    {
        return $this->belongsTo(Outlet::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(PrescriptionItem::class);
    }

    public function dispensings(): HasMany
    {
        return $this->hasMany(PrescriptionDispensing::class);
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function canDispense(): bool
    {
        return in_array($this->status, [self::STATUS_VERIFIED, self::STATUS_PARTIALLY_DISPENSED], true);
    }
}
