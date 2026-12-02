<?php
namespace Tests\Feature;

use App\Enums\Role;
use App\Models\User;
use Database\Seeders\DemoDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DemoDataSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_module_gets_at_least_ten_consistent_records(): void
    {
        Storage::fake(config('clinic.lab.disk'));
        $this->seed(DemoDataSeeder::class);
        $this->seed(DemoDataSeeder::class);          // idempotent: second run is a no-op

        foreach (['branches', 'clinics', 'specialties', 'doctors', 'patients', 'appointments', 'vitals', 'medical_records', 'medicines', 'prescriptions',
            'lab_requests', 'patient_attachments', 'services', 'stock_items', 'insurance_companies', 'invoices', 'payments', 'insurance_claims',
            'cash_shifts', 'expenses', 'doctor_commissions', 'audit_logs'] as $table) {
            $this->assertGreaterThanOrEqual(10, DB::table($table)->count(), $table);
        }
        $this->assertSame(10, DB::table('branches')->count());
        $this->assertSame(count(app(\App\Services\SettingsService::class)->defaults()), DB::table('settings')->count());   // every preference stored
        $this->assertSame(1, DB::table('cash_shifts')->where('status', 'open')->count());
        $this->assertGreaterThanOrEqual(5, DB::table('insurance_claims')->whereNull('deleted_at')->distinct()->count('status'));

        $manager = User::query()->where('role', Role::Manager->value)->firstOrFail();
        foreach (['/', '/appointments', '/patients', '/billing', '/insurance', '/treasury', '/reports', '/doctors?tab=services', '/lab', '/users?tab=audit'] as $url) {
            $this->actingAs($manager)->get($url)->assertOk();
        }
    }
}
