<?php
namespace App\Models;

use App\Models\Concerns\Localized;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Service extends Model
{
    use Localized, SoftDeletes;

    public const CATEGORIES = ['consultation', 'procedure', 'lab', 'radiology', 'session'];

    protected $fillable = ['code', 'name_ar', 'name_en', 'category', 'clinic_id', 'price', 'is_active'];

    protected $casts = ['price' => 'decimal:2', 'is_active' => 'boolean'];

    public function clinic(): BelongsTo
    {
        return $this->belongsTo(Clinic::class);
    }
}
