<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Expense extends Model
{
    use SoftDeletes;

    public const CATEGORIES = ['supplies', 'salaries', 'rent', 'utilities', 'maintenance', 'other'];

    protected $fillable = ['branch_id', 'cash_shift_id', 'category', 'description', 'amount', 'spent_on', 'created_by'];

    protected $casts = ['amount' => 'decimal:2', 'spent_on' => 'date'];

    public function creator(): BelongsTo { return $this->belongsTo(User::class, 'created_by'); }
}
