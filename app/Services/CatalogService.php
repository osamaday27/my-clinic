<?php
namespace App\Services;

use App\Models\Doctor;
use App\Models\InsuranceCompany;
use App\Models\Service;
use App\Models\Specialty;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

/** Cached static lookups (specialties, services, insurers, doctors per branch). All keyed by id for O(1) access. */
class CatalogService
{
    public const TTL = 3600;

    public function specialties(): Collection
    {
        return Cache::remember('catalog:specialties', self::TTL, fn () => Specialty::query()->where('is_active', true)->orderBy('name_en')->get()->keyBy('id'));
    }

    public function services(): Collection
    {
        return Cache::remember('catalog:services', self::TTL, fn () => Service::query()->where('is_active', true)->orderBy('category')->orderBy('name_en')->get()->keyBy('id'));
    }

    public function insurers(): Collection
    {
        return Cache::remember('catalog:insurers', self::TTL, fn () => InsuranceCompany::query()->where('is_active', true)->orderBy('name_en')->get()->keyBy('id'));
    }

    public function doctorsFor(?int $branchId): Collection
    {
        return Cache::remember("catalog:doctors:{$branchId}", self::TTL, fn () => Doctor::query()
            ->with(['user:id,name', 'clinic:id,name_ar,name_en,branch_id', 'specialtyRef'])
            ->where('is_active', true)
            ->when($branchId, fn ($q) => $q->whereHas('clinic', fn ($c) => $c->where('branch_id', $branchId)))
            ->get()->keyBy('id'));
    }

    public function flush(): void
    {
        foreach (['catalog:specialties', 'catalog:services', 'catalog:insurers', 'medicines:active'] as $key) {
            Cache::forget($key);
        }
        foreach (\App\Models\Branch::query()->pluck('id') as $id) {
            Cache::forget("catalog:doctors:{$id}");
        }
        Cache::forget('catalog:doctors:');
    }
}

/*
SYSTEM DESIGN:
Read-mostly reference data cached for an hour and flushed on every catalogue write (write-through invalidation).

DATA STRUCTURE:
Collections keyed by primary key (hash map) -> O(1) lookups instead of nested loops.
*/
