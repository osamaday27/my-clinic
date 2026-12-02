<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CashShift extends Model
{
    protected $fillable = ['branch_id', 'opened_by', 'closed_by', 'opening_balance', 'expected_cash', 'counted_cash', 'difference', 'status', 'notes', 'opened_at', 'closed_at'];

    protected $casts = [
        'opening_balance' => 'decimal:2', 'expected_cash' => 'decimal:2', 'counted_cash' => 'decimal:2', 'difference' => 'decimal:2',
        'opened_at' => 'datetime', 'closed_at' => 'datetime',
    ];

    public function opener(): BelongsTo { return $this->belongsTo(User::class, 'opened_by'); }
    public function closer(): BelongsTo { return $this->belongsTo(User::class, 'closed_by'); }
    public function branch(): BelongsTo { return $this->belongsTo(Branch::class); }
    public function payments(): HasMany { return $this->hasMany(Payment::class); }
    public function expenses(): HasMany { return $this->hasMany(Expense::class); }

    public function isOpen(): bool
    {
        return $this->status === 'open';
    }
}
