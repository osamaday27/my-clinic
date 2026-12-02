<?php
namespace Tests\Feature;

use App\Enums\AppointmentStatus as S;
use App\Enums\VisitType;
use App\Livewire\Pages\BillingPage;
use App\Livewire\Pages\TreasuryPage;
use App\Models\Branch;
use App\Models\InsuranceCompany;
use App\Models\Service;
use App\Services\BillingService;
use App\Services\FeeService;
use App\Services\TreasuryService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\Concerns\MakesClinic;
use Tests\TestCase;

class BillingTreasuryTest extends TestCase
{
    use MakesClinic, RefreshDatabase;

    public function test_follow_up_inside_window_uses_follow_up_fee(): void
    {
        $b = Branch::create(['name_ar' => 'ف', 'name_en' => 'B']);
        $d = $this->makeDoctor($b);
        $d->update(['consultation_fee' => 400, 'follow_up_fee' => 0, 'follow_up_days' => 14]);
        $p = $this->makePatient();
        $first = $this->makeAppointment($d, $p, S::Completed);
        $first->update(['appointment_date' => now()->subDays(5)->toDateString()]);

        $fu = $this->makeAppointment($d, $p, S::InProgress, '11:00:00');
        $fu->update(['visit_type' => VisitType::FollowUp->value]);
        $fees = app(FeeService::class);
        $this->assertSame(0.0, $fees->forAppointment($fu->fresh()));

        $first->update(['appointment_date' => now()->subDays(40)->toDateString()]);
        $this->assertSame(400.0, $fees->forAppointment($fu->fresh()));

        $inv = app(BillingService::class)->completeVisit($fu->fresh());
        $this->assertSame('400.00', (string) $inv->total);
    }

    public function test_service_invoice_splits_insurer_and_patient_shares_from_catalogue_prices(): void
    {
        $b = Branch::create(['name_ar' => 'ف', 'name_en' => 'B']);
        $co = InsuranceCompany::create(['name_ar' => 'ت', 'name_en' => 'Ins', 'coverage_percent' => 75]);
        $p = $this->makePatient(['insurance_company_id' => $co->id]);
        $s1 = Service::create(['code' => 'S1', 'name_ar' => 'سونار', 'name_en' => 'US', 'category' => 'radiology', 'price' => 400]);
        $s2 = Service::create(['code' => 'S2', 'name_ar' => 'حقن', 'name_en' => 'Inj', 'category' => 'procedure', 'price' => 50]);
        $acc = $this->makeStaff('accountant', $b);

        Livewire::actingAs($acc)->test(BillingPage::class)->call('startInvoice')
            ->set('inv.patient_id', $p->id)
            ->set('inv.lines', [['service_id' => $s1->id, 'quantity' => 1], ['service_id' => $s2->id, 'quantity' => 2]])
            ->set('inv.discount', 100)
            ->call('storeInvoice')->assertHasNoErrors();

        $inv = \App\Models\Invoice::firstOrFail();
        $this->assertSame('500.00', (string) $inv->subtotal);
        $this->assertSame('300.00', (string) $inv->insurance_covered);      // 75% of (500 - 100)
        $this->assertSame('100.00', (string) $inv->total);
        $this->assertSame(1, \App\Models\InsuranceClaim::count());
    }

    public function test_void_rules_and_audit(): void
    {
        $b = Branch::create(['name_ar' => 'ف', 'name_en' => 'B']);
        $a = $this->makeAppointment($this->makeDoctor($b), $this->makePatient(), S::InProgress);
        $svc = app(BillingService::class);
        $inv = $svc->completeVisit($a);
        $acc = $this->makeStaff('accountant', $b);
        $rec = $this->makeStaff('reception', $b);

        $this->assertFalse($rec->can('void', $inv));
        $svc->pay($inv, 50, 'cash', $acc);
        $this->expectException(ValidationException::class);
        try {
            $svc->void($inv->fresh(), 'mistake', $acc);
        } finally {
            $this->assertSame('partial', $inv->fresh()->status);
        }
    }

    public function test_unpaid_invoice_can_be_voided_and_blocks_payments(): void
    {
        $b = Branch::create(['name_ar' => 'ف', 'name_en' => 'B']);
        $a = $this->makeAppointment($this->makeDoctor($b), $this->makePatient(), S::InProgress);
        $acc = $this->makeStaff('accountant', $b);
        $inv = app(BillingService::class)->completeVisit($a);

        Livewire::actingAs($acc)->test(BillingPage::class)->call('openVoid', $inv->id)->set('voidReason', 'duplicate')->call('void')->assertHasNoErrors();
        $this->assertSame('void', $inv->fresh()->status);
        $this->assertDatabaseHas('audit_logs', ['action' => 'invoice.voided', 'auditable_id' => $inv->id]);
        $this->assertDatabaseMissing('doctor_commissions', ['invoice_id' => $inv->id]);

        $this->expectException(ValidationException::class);
        app(BillingService::class)->pay($inv->fresh(), 10, 'cash', $acc);
    }

    public function test_treasury_shift_reconciles_cash_and_expenses(): void
    {
        $b = Branch::create(['name_ar' => 'ف', 'name_en' => 'B']);
        $cashier = $this->makeStaff('reception', $b);
        $a = $this->makeAppointment($this->makeDoctor($b), $this->makePatient(), S::InProgress);

        $page = Livewire::actingAs($cashier)->test(TreasuryPage::class)->set('openingBalance', '200')->call('open')->assertHasNoErrors();
        $shift = app(TreasuryService::class)->openShiftFor($cashier);
        $this->assertNotNull($shift);

        $inv = app(BillingService::class)->completeVisit($a);              // 300
        app(BillingService::class)->pay($inv, 300, 'cash', $cashier);
        $page->set('expense', ['category' => 'supplies', 'description' => 'Gloves', 'amount' => '80', 'spent_on' => today()->toDateString()])
            ->call('addExpense')->assertHasNoErrors();

        $this->assertSame(420.0, app(TreasuryService::class)->summary($shift)['expected']);   // 200 + 300 - 80

        $page->set('counted', '410')->call('close')->assertHasNoErrors();
        $shift->refresh();
        $this->assertSame('closed', $shift->status);
        $this->assertSame('-10.00', (string) $shift->difference);

        $this->expectException(ValidationException::class);
        app(TreasuryService::class)->close($shift, 0, $cashier);
    }

    public function test_cannot_open_two_shifts(): void
    {
        $b = Branch::create(['name_ar' => 'ف', 'name_en' => 'B']);
        $u = $this->makeStaff('accountant', $b);
        app(TreasuryService::class)->open($u, $b->id, 0);
        $this->expectException(ValidationException::class);
        app(TreasuryService::class)->open($u, $b->id, 0);
    }

    /** Regression: staff account without a branch crashed with "Argument #2 ($branchId) must be of type int, null given". */
    public function test_staff_without_branch_can_open_a_shift_on_the_main_branch(): void
    {
        $b = Branch::create(['name_ar' => 'ف', 'name_en' => 'B']);
        $legacy = \App\Models\User::create(['name' => 'Legacy', 'email' => 'legacy@x.test', 'password' => 'Secret@12345', 'role' => 'reception', 'is_active' => true]);

        Livewire::actingAs($legacy)->test(TreasuryPage::class)->set('openingBalance', '100')->call('open')->assertHasNoErrors();
        $this->assertSame($b->id, app(TreasuryService::class)->openShiftFor($legacy)->branch_id);
        $this->actingAs($legacy)->get('/treasury')->assertOk();
    }

    public function test_friendly_error_when_no_branch_exists_at_all(): void
    {
        $u = \App\Models\User::create(['name' => 'X', 'email' => 'x@x.test', 'password' => 'Secret@12345', 'role' => 'accountant', 'is_active' => true]);
        Livewire::actingAs($u)->test(TreasuryPage::class)->call('open')->assertHasErrors('shift');
    }

    public function test_new_staff_user_must_have_a_branch(): void
    {
        $b = Branch::create(['name_ar' => 'ف', 'name_en' => 'B']);
        Livewire::actingAs($this->makeStaff('manager', $b))->test(\App\Livewire\Pages\UsersPage::class)->call('create')
            ->set('form', ['name' => 'N', 'email' => 'n@x.test', 'phone' => '', 'role' => 'reception', 'branch_id' => ''])
            ->call('save')->assertHasErrors('form.branch_id');
    }
}
