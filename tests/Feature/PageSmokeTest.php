<?php
namespace Tests\Feature;

use App\Enums\AppointmentStatus as S;
use App\Enums\Role;
use App\Models\Appointment;
use App\Models\Invoice;
use App\Models\Patient;
use App\Models\Prescription;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Renders every staff screen for every role on the demo dataset: no 500s, 403 exactly where the matrix says so, and zero N+1 lazy loads. */
class PageSmokeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        Model::handleLazyLoadingViolationUsing(fn ($model, $rel) => throw new \RuntimeException('N+1: '.get_class($model).'::'.$rel));
    }

    private function routes(): array
    {
        $patient = Patient::query()->first();
        $invoice = Invoice::query()->first();
        $live = Appointment::query()->where('status', S::InProgress->value)->first();

        return [
            ['/', 'dashboard.view'],
            ['/appointments', 'appointments.view'],
            ['/patients', 'patients.view'],
            ['/patients/'.$patient->id, 'patients.view'],
            ['/consultation', 'consultation.access'],
            ['/lab', 'lab.view'],
            ['/doctors', 'catalog.view'],
            ['/doctors?tab=services', 'catalog.view'],
            ['/doctors?tab=specialties', 'catalog.view'],
            ['/doctors?tab=clinics', 'catalog.view'],
            ['/inventory', 'inventory.view'],
            ['/billing', 'billing.view'],
            ['/invoices/'.$invoice->id.'/print', 'billing.view'],
            ['/insurance', 'insurance.view'],
            ['/treasury', 'treasury.manage'],
            ['/reports', 'reports.view'],
            ['/reports?type=doctors', 'reports.view'],
            ['/reports?type=appointments', 'reports.view'],
            ['/reports?type=patients', 'reports.view'],
            ['/reports?type=insurance', 'reports.view'],
            ['/users', 'users.manage'],
            ['/users?tab=roles', 'users.manage'],
            ['/users?tab=audit', 'users.manage'],
            ['/settings', 'settings.manage'],
            ['/security', null],
            ['/consultation/'.$live->id, 'consultation.access'],
        ];
    }

    public function test_super_admin_can_open_every_screen(): void
    {
        $admin = User::query()->where('role', Role::SuperAdmin->value)->firstOrFail();
        foreach ($this->routes() as [$url]) {
            $this->actingAs($admin)->get($url)->assertOk();
        }
    }

    public function test_every_role_matches_the_permissions_matrix(): void
    {
        foreach ([Role::Manager, Role::Reception, Role::Nurse, Role::Pharmacist, Role::Accountant] as $role) {
            $user = User::query()->where('role', $role->value)->firstOrFail();
            foreach ($this->routes() as [$url, $ability]) {
                if (str_starts_with($url, '/consultation/')) {
                    continue;      // object-level: covered by RbacTest
                }
                $expected = $ability === null || in_array($role->value, (config('permissions.abilities')[$ability] ?? []), true) ? 200 : 403;
                $this->actingAs($user)->get($url)->assertStatus($expected);
            }
        }
    }

    public function test_doctor_screens_and_own_consultation(): void
    {
        $live = Appointment::query()->with('doctor.user')->where('status', S::InProgress->value)->firstOrFail();
        $doctor = $live->doctor->user;
        $this->actingAs($doctor)->get('/')->assertOk();
        $this->actingAs($doctor)->get('/consultation')->assertOk();
        $this->actingAs($doctor)->get('/consultation/'.$live->id)->assertOk()->assertSee($live->patient()->first()->name);
        $this->actingAs($doctor)->get('/billing')->assertForbidden();
        $this->actingAs($doctor)->get('/users')->assertForbidden();
    }

    public function test_both_locales_and_print_templates_render(): void
    {
        $admin = User::query()->where('role', Role::SuperAdmin->value)->firstOrFail();
        $live = Appointment::query()->with(['doctor', 'patient'])->where('status', S::InProgress->value)->firstOrFail();
        $rx = Prescription::create(['patient_id' => $live->patient_id, 'doctor_id' => $live->doctor_id, 'appointment_id' => $live->id, 'language' => 'ar']);
        $rx->items()->create(['medicine_id' => 1, 'dose' => '1 tab', 'frequency' => 'x3', 'duration_days' => 5]);

        foreach (['ar' => 'rtl', 'en' => 'ltr'] as $locale => $dir) {
            $this->actingAs($admin)->withSession(['locale' => $locale])->get('/')->assertOk()->assertSee('dir="'.$dir.'"', false)->assertSee('DocDesk');
        }
        $this->actingAs($admin)->get('/prescriptions/'.$rx->id.'/print')->assertOk()->assertSee('RX-')->assertSee('data:image/svg+xml;base64', false);
        $this->actingAs($admin)->get('/prescriptions/'.$rx->id.'/print?size=a4')->assertOk()->assertSee('size: A4', false);
    }

    public function test_qr_verification_requires_a_valid_signature(): void
    {
        $invoice = Invoice::query()->first();
        $this->get('/verify/invoice/'.$invoice->id)->assertForbidden();
        $this->get(\Illuminate\Support\Facades\URL::signedRoute('verify.invoice', $invoice))->assertOk()->assertSee($invoice->number);
    }

    public function test_login_page_has_no_native_dialogs_and_uses_new_brand(): void
    {
        $this->get('/login')->assertOk()->assertSee('DocDesk')->assertDontSee('Material+Symbols');
        $files = array_merge(glob(public_path('js/*.js')), array_map(fn ($f) => $f->getPathname(), array_filter(
            iterator_to_array(new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(resource_path('views')))), fn ($f) => $f->isFile())));
        foreach ($files as $file) {
            $this->assertDoesNotMatchRegularExpression('/(?<![\w.])(confirm|alert)\s*\(/', file_get_contents($file), "native dialog in $file");
        }
    }
}
