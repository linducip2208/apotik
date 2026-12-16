<?php

namespace App\Models;

use App\Traits\Auditable;
use Illuminate\Auth\Authenticatable;
use Illuminate\Contracts\Auth\Authenticatable as AuthenticatableContract;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Customer extends Model implements AuthenticatableContract
{
    use Auditable, Authenticatable, HasFactory, SoftDeletes;

    protected $fillable = [
        'name', 'email', 'phone', 'birth_date', 'password', 'address', 'customer_group_id',
        'patient_code', 'gender', 'allergies', 'notes',
        'membership_tier_id', 'points_expire_at', 'total_points', 'total_spent', 'active',
        'deposit_balance', 'credit_limit', 'outstanding_balance',
        'referral_code', 'referrer_id',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'birth_date' => 'date',
            'active' => 'boolean',
        ];
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }
}
