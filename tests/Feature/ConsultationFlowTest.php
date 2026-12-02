<?php
namespace Tests\Feature;

use App\Enums\AppointmentStatus as S;
use App\Livewire\Pages\ConsultationPage;
use App\Models\Branch;
use App\Models\Medicine;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Concerns\MakesClinic;
use Tests\TestCase;

class ConsultationFlowTest extends TestCase
{
    use MakesClinic, RefreshDatabase;

    public function test_doctor_completes_a_full_consultation(): void
    {
        $b = Branch::create(['name_ar' => 'ف', 'name_en' => 'B']);
        $d = $this->makeDoctor($b);
        $p = $this->makePatient(['allergies' => 'penicillin']);
        $a = $this->makeAppointment($d, $p, S::CheckedIn);
        $safe = Medicine::create(['name_ar' => 'باراسيتامول', 'name_en' => 'Paracetamol', 'generic_name' => 'paracetamol', 'default_dose' => '1 tab', 'default_frequency' => 'x3', 'default_days' => 3]);
        $risky = Medicine::create(['name_ar' => 'أموكسيسيلين', 'name_en' => 'Amoxicillin', 'generic_name' => 'amoxicillin (penicillin class)']);

        $c = Livewire::actingAs($d->user)->test(ConsultationPage::class, ['appointment' => $a->id])
            ->call('start')
            ->set('note.examination', 'Throat congested')->set('note.diagnosis', 'Pharyngitis')->set('note.icd_code', 'J02.9')
            ->call('saveNote')->assertHasNoErrors()
            ->set('medSearch', 'para')->assertSee('Paracetamol')
            ->call('addMedicine', $safe->id)->assertSet('items.0.dose', '1 tab')
            ->call('addMedicine', $risky->id)->set('items.1.dose', '1 cap')->set('items.1.frequency', 'x2')
            ->call('issue')->assertHasErrors('items');           // allergy guard

        $c->set('acknowledged', true)->call('issue')->assertHasNoErrors()
            ->set('testName', 'CBC')->call('requestLab')->assertHasNoErrors()
            ->call('finish')->assertRedirect(route('consultation'));

        $this->assertSame(S::Completed, $a->fresh()->status);
        $this->assertDatabaseHas('medical_records', ['appointment_id' => $a->id, 'diagnosis' => 'Pharyngitis', 'icd_code' => 'J02.9']);
        $this->assertDatabaseHas('prescriptions', ['appointment_id' => $a->id]);
        $this->assertDatabaseHas('lab_requests', ['appointment_id' => $a->id, 'test_name' => 'CBC']);
        $this->assertDatabaseHas('invoices', ['appointment_id' => $a->id]);
        $this->assertSame('Throat congested', \App\Models\MedicalRecord::first()->examination);
        $this->assertStringNotContainsString('Throat', (string) \DB::table('medical_records')->value('examination'));   // encrypted at rest
    }

    public function test_charting_is_blocked_once_the_visit_is_closed(): void
    {
        $b = Branch::create(['name_ar' => 'ف', 'name_en' => 'B']);
        $d = $this->makeDoctor($b);
        $a = $this->makeAppointment($d, $this->makePatient(), S::Completed);

        Livewire::actingAs($d->user)->test(ConsultationPage::class, ['appointment' => $a->id])
            ->set('note.diagnosis', 'late edit')->call('saveNote')->assertHasErrors('action');
    }
}
