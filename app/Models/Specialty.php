<?php
namespace App\Models;

use App\Models\Concerns\Localized;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Specialty extends Model
{
    use Localized;

    protected $fillable = ['name_ar', 'name_en', 'is_active'];

    protected $casts = ['is_active' => 'boolean'];

    public function doctors(): HasMany
    {
        return $this->hasMany(Doctor::class);
    }
}
