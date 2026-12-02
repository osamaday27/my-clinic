<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Invoice extends Model
{
    use SoftDeletes;

    protected $fillable = ['number', 'patient_id', 'appointment_id', 'branch_id', 'subtotal', 'discount', 'insurance_covered', 'total', 'paid', 'status', 'created_by', 'void_reason', 'voided_at', 'voided_by'];

    protected $casts = [
        'subtotal' => 'decimal:2', 'discount' => 'decimal:2', 'insurance_covered' => 'decimal:2',
        'total' => 'decimal:2', 'paid' => 'decimal:2', 'voided_at' => 'datetime',
    ];

    public function patient(): BelongsTo { return $this->belongsTo(Patient::class); }
    public const STATUSES = ['unpaid', 'partial', 'paid', 'void'];

    public function appointment(): BelongsTo { return $this->belongsTo(Appointment::class); }
    public function branch(): BelongsTo { return $this->belongsTo(Branch::class); }
    public function items(): HasMany { return $this->hasMany(InvoiceItem::class); }
    public function payments(): HasMany { return $this->hasMany(Payment::class); }
    public function claim(): \Illuminate\Database\Eloquent\Relations\HasOne { return $this->hasOne(InsuranceClaim::class); }

    public function isVoid(): bool
    {
        return $this->status === 'void';
    }

    public function statusTone(): string
    {
        return ['paid' => 'ok', 'partial' => 'warn', 'unpaid' => 'bad', 'void' => 'muted'][$this->status] ?? 'info';
    }

    public function getBalanceAttribute(): string
    {
        return number_format((float) $this->total - (float) $this->paid, 2, '.', '');
    }
}

/*
SYSTEM DESIGN:
Invoice header. total = subtotal - discount - insurance_covered. Status derived from paid vs total (see BillingService::pay).

DATA STRUCTURE:
Master-detail with invoice_items and payments (ledger of partial payments).
*/
