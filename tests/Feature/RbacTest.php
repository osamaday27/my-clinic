<?php
namespace Tests\Feature;

use App\Enums\AppointmentStatus as S;
use App\Livewire\PatientDrawer;
use App\Livewire\Pages\UsersPage;
use App\Models\Branch;
use App\Models\PatientAttachment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Livewire\Livewire;
use Tests\Concerns\MakesClinic;
use Tests\TestCase;

class RbacTest extends TestCase
{
    use MakesClinic, RefreshDatabase;

    public function test_super_admin_passes_every_gate_and_policy(): void
    {
        $b = Branch::create(['name_ar' => 'ف', 'name_en' => 'B']);
        $admin = $this->makeStaff('super_admin', $b);
        $a = $this->makeAppointment($this->makeDoctor($b), $this->makePatient());

        foreach (array_keys(config('permissions.abilities')) as $ability) {
            $this->assertTrue($admin->can($ability), $ability);
        }
        $this->assertTrue($admin->can('treat', $a));
        $this->assertTrue($admin->can('viewClinical', $a->patient));
    }

    public function test_disabled_super_admin_gets_nothing(): void
    {
        $b = Branch::create(['name_ar' => 'ف', 'name_en' => 'B']);
        $admin = $this->makeStaff('super_admin', $b);
        $admin->update(['is_active' => false]);
        $this->assertFalse(Gate::forUser($admin)->allows('users.manage'));
    }

    public function test_doctor_cannot_open_another_doctors_consultation(): void
    {
        $b = Branch::create(['name_ar' => 'ف', 'name_en' => 'B']);
        $d1 = $this->makeDoctor($b, 'd1@x.test');
        $d2 = $this->makeDoctor($b, 'd2@x.test');
        $a = $this->makeAppointment($d2, $this->makePatient(), S::InProgress);

        $this->actingAs($d1->user)->get('/consultation/'.$a->id)->assertForbidden();
        $this->actingAs($d2->user)->get('/consultation/'.$a->id)->assertOk();
    }

    public function test_reception_sees_demographics_but_not_clinical_data(): void
    {
        $b = Branch::create(['name_ar' => 'ف', 'name_en' => 'B']);
        $p = $this->makePatient();
        \App\Models\MedicalRecord::create(['patient_id' => $p->id, 'doctor_id' => $this->makeDoctor($b)->id, 'diagnosis' => 'SECRET-DX']);
        $rec = $this->makeStaff('reception', $b);

        $this->assertTrue($rec->can('view', $p));
        $this->assertFalse($rec->can('viewClinical', $p));
        $this->actingAs($rec)->get('/patients/'.$p->id)->assertOk()->assertDontSee('SECRET-DX');
        Livewire::actingAs($rec)->test(PatientDrawer::class)->call('open', $p->id)->call('setTab', 'history')
            ->assertSet('tab', 'overview')->assertDontSee('SECRET-DX');
    }

    public function test_attachment_download_is_bound_to_its_patient(): void
    {
        $b = Branch::create(['name_ar' => 'ف', 'name_en' => 'B']);
        [$p1, $p2] = [$this->makePatient(), $this->makePatient()];
        $att = PatientAttachment::create(['patient_id' => $p2->id, 'title' => 'x', 'path' => 'patients/x.pdf']);
        $nurse = $this->makeStaff('nurse', $b);

        $this->actingAs($nurse)->get("/patients/{$p1->id}/attachments/{$att->id}")->assertNotFound();
        $this->actingAs($this->makeStaff('reception', $b))->get("/patients/{$p2->id}/attachments/{$att->id}")->assertForbidden();
    }

    public function test_manager_cannot_grant_super_admin_or_demote_self(): void
    {
        $b = Branch::create(['name_ar' => 'ف', 'name_en' => 'B']);
        $mgr = $this->makeStaff('manager', $b);

        Livewire::actingAs($mgr)->test(UsersPage::class)->call('create')
            ->set('form', ['name' => 'X', 'email' => 'x@x.test', 'phone' => '', 'role' => 'super_admin', 'branch_id' => ''])
            ->call('save')->assertHasErrors('role');
        $this->assertDatabaseMissing('users', ['email' => 'x@x.test']);

        Livewire::actingAs($mgr)->test(UsersPage::class)->call('edit', $mgr->id)->set('form.role', 'reception')->call('save')->assertHasErrors('role');
        $this->assertSame('manager', $mgr->fresh()->role->value);
    }

    public function test_manager_creates_doctor_user_with_profile_and_audit(): void
    {
        $b = Branch::create(['name_ar' => 'ف', 'name_en' => 'B']);
        \App\Models\Clinic::create(['branch_id' => $b->id, 'name_ar' => 'ع', 'name_en' => 'C']);
        $mgr = $this->makeStaff('manager', $b);

        Livewire::actingAs($mgr)->test(UsersPage::class)->call('create')
            ->set('form', ['name' => 'Dr New', 'email' => 'new@x.test', 'phone' => '', 'role' => 'doctor', 'branch_id' => (string) $b->id])
            ->call('save')->assertHasNoErrors()->assertNotSet('tempPassword', null);

        $u = User::query()->where('email', 'new@x.test')->firstOrFail();
        $this->assertNotNull($u->doctor()->first());
        $this->assertDatabaseHas('audit_logs', ['action' => 'user.created', 'auditable_id' => $u->id]);
    }
}
