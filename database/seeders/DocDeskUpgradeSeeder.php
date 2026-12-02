<?php
namespace Database\Seeders;

use App\Enums\Role;
use App\Models\Doctor;
use App\Models\Service;
use App\Models\Specialty;
use App\Models\User;
use App\Services\CatalogService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Idempotent upgrade for EXISTING installations (safe to run many times):
 *   php artisan db:seed --class=DocDeskUpgradeSeeder
 * Creates the super admin, turns free-text doctor specialties into the specialties table, and adds a starter services catalogue.
 */
class DocDeskUpgradeSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function () {
            if (! User::query()->where('role', Role::SuperAdmin->value)->exists()) {
                User::query()->firstOrCreate(['email' => env('DOCDESK_ADMIN_EMAIL', 'admin@clinic.test')], [
                    'name' => 'DocDesk Admin', 'password' => env('SEED_PASSWORD', 'Clinic@12345'), 'role' => Role::SuperAdmin->value,
                    'branch_id' => \App\Models\Branch::query()->value('id'), 'is_active' => true,
                ]);
            }

            Doctor::query()->whereNull('specialty_id')->get()->each(function (Doctor $d) {
                if (blank($d->specialty_en) && blank($d->specialty_ar)) {
                    return;
                }
                $sp = Specialty::query()->firstOrCreate(['name_en' => $d->specialty_en ?: $d->specialty_ar], ['name_ar' => $d->specialty_ar ?: $d->specialty_en]);
                $d->update(['specialty_id' => $sp->id]);
            });

            foreach ([
                ['CON-01', 'كشف عام', 'General consultation', 'consultation', 300], ['PRO-01', 'غيار على جرح', 'Wound dressing', 'procedure', 120],
                ['PRO-03', 'رسم قلب ECG', 'ECG', 'procedure', 150], ['SES-02', 'جلسة نيبولايزر', 'Nebulizer session', 'session', 80],
                ['LAB-01', 'صورة دم كاملة CBC', 'CBC', 'lab', 120], ['RAD-01', 'سونار بطن', 'Abdominal ultrasound', 'radiology', 400],
            ] as [$code, $ar, $en, $cat, $price]) {
                Service::query()->firstOrCreate(['code' => $code], ['name_ar' => $ar, 'name_en' => $en, 'category' => $cat, 'price' => $price]);
            }
        });

        app(CatalogService::class)->flush();
    }
}
