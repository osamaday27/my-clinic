<?php
namespace App\Services;

use App\Models\Setting;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class SettingsService
{
    private const CACHE_KEY = 'settings:all';

    /** Editable clinic preferences and their defaults (config fallback). */
    public function defaults(): array
    {
        return [
            'center_name' => config('clinic.name'),
            'center_phone' => '',
            'center_address' => '',
            'currency' => 'EGP',
            'consultation_fee' => (string) config('clinic.fees.consultation'),
            'follow_up_fee' => (string) config('clinic.fees.follow_up'),
            'follow_up_days' => '14',
            'rx_footer' => '',
            'invoice_footer' => '',
        ];
    }

    public function all(): array
    {
        $stored = Cache::remember(self::CACHE_KEY, 3600, fn () => Setting::query()->pluck('value', 'key')->all());

        return array_merge($this->defaults(), array_filter($stored, fn ($v) => $v !== null));
    }

    public function get(string $key, mixed $default = null): mixed
    {
        return $this->all()[$key] ?? $default;
    }

    public function save(array $values): void
    {
        $values = Arr::only($values, array_keys($this->defaults()));
        DB::transaction(function () use ($values) {
            foreach ($values as $key => $value) {
                Setting::query()->updateOrCreate(['key' => $key], ['value' => is_string($value) ? trim($value) : $value]);
            }
        });
        Cache::forget(self::CACHE_KEY);
        app(AuditService::class)->log('settings.updated', null, ['keys' => array_keys($values)]);
    }
}

/*
SYSTEM DESIGN:
Key/value clinic preferences with config defaults; one cached read per hour, invalidated on save.

DATA STRUCTURE:
Hash map key => value, merged over defaults (O(1) lookups).
*/
