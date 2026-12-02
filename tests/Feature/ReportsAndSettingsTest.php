<?php
namespace Tests\Feature;

use App\Enums\AppointmentStatus as S;
use App\Jobs\GenerateReportExport;
use App\Livewire\Pages\ReportsPage;
use App\Livewire\Pages\SettingsPage;
use App\Models\Branch;
use App\Services\BillingService;
use App\Services\ReportService;
use App\Services\SettingsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\Concerns\MakesClinic;
use Tests\TestCase;

class ReportsAndSettingsTest extends TestCase
{
    use MakesClinic, RefreshDatabase;

    private function visitWithPayment(): Branch
    {
        $b = Branch::create(['name_ar' => 'ف', 'name_en' => 'B']);
        $a = $this->makeAppointment($this->makeDoctor($b), $this->makePatient(), S::InProgress);
        $a->update(['appointment_date' => today()->toDateString()]);
        $inv = app(BillingService::class)->completeVisit($a->fresh());
        app(BillingService::class)->pay($inv, 300, 'cash', $this->makeStaff('accountant', $b));

        return $b;
    }

    public function test_reports_aggregate_revenue_and_doctor_performance(): void
    {
        $b = $this->visitWithPayment();
        $svc = app(ReportService::class);
        $from = today()->subDay()->toDateString();
        $to = today()->toDateString();

        $this->assertSame(300.0, $svc->revenue($b->id, $from, $to)['totals']['collected']);
        $doctors = $svc->doctors($b->id, $from, $to);
        $this->assertSame(1, $doctors['rows'][0]['completed']);
        $this->assertSame(300.0, $doctors['rows'][0]['revenue']);
        $this->assertSame(90.0, $doctors['rows'][0]['commission']);       // 30%
        $this->assertSame(1, $svc->appointments($b->id, $from, $to)['totals']['completed']);
    }

    public function test_export_job_writes_csv_with_injection_guard_and_download_is_per_user(): void
    {
        Storage::fake(config('clinic.lab.disk'));
        $b = $this->visitWithPayment();
        $acc = $this->makeStaff('accountant', $b);

        Livewire::actingAs($acc)->test(ReportsPage::class)->call('setType', 'doctors')->call('export');   // sync queue in tests
        $files = Storage::disk(config('clinic.lab.disk'))->files(GenerateReportExport::directoryFor($acc->id));
        $this->assertCount(1, $files);
        $csv = Storage::disk(config('clinic.lab.disk'))->get($files[0]);
        $this->assertStringContainsString('300', $csv);

        $name = basename($files[0]);
        $this->actingAs($acc)->get('/reports/exports/'.$name)->assertOk();
        $this->actingAs($this->makeStaff('manager', $b))->get('/reports/exports/'.$name)->assertNotFound();   // other user's folder
        $this->actingAs($acc)->get('/reports/exports/..%2F..%2F.env')->assertNotFound();
    }

    public function test_export_is_queued(): void
    {
        Queue::fake();
        $b = Branch::create(['name_ar' => 'ف', 'name_en' => 'B']);
        Livewire::actingAs($this->makeStaff('accountant', $b))->test(ReportsPage::class)->call('export');
        Queue::assertPushed(GenerateReportExport::class);
    }

    public function test_settings_are_cached_and_drive_default_fees(): void
    {
        $b = Branch::create(['name_ar' => 'ف', 'name_en' => 'B']);
        Livewire::actingAs($this->makeStaff('manager', $b))->test(SettingsPage::class)
            ->set('prefs.consultation_fee', '450')->set('prefs.center_name', 'DocDesk Tanta')->call('save')->assertHasNoErrors();

        $this->assertSame('DocDesk Tanta', app(SettingsService::class)->get('center_name'));
        $a = $this->makeAppointment($this->makeDoctor($b), $this->makePatient(), S::InProgress);
        $this->assertSame('450.00', (string) app(BillingService::class)->completeVisit($a)->total);

        Livewire::actingAs($this->makeStaff('reception', $b))->test(SettingsPage::class)->call('save')->assertForbidden();
    }
}
