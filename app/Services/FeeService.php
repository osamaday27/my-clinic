<?php
namespace App\Services;

use App\Enums\AppointmentStatus;
use App\Enums\VisitType;
use App\Models\Appointment;

/** Visit pricing: new consultation vs follow-up (free / discounted inside the doctor's follow-up window). */
class FeeService
{
    public function __construct(private SettingsService $settings) {}

    public function forAppointment(Appointment $a): float
    {
        $a->loadMissing('doctor');
        $doctor = $a->doctor;
        $consultation = (float) ($doctor->consultation_fee ?? $this->settings->get('consultation_fee'));

        if ($a->visit_type === VisitType::Lab) {
            return (float) config('clinic.fees.lab_procedure', 0);
        }
        if ($a->visit_type !== VisitType::FollowUp) {
            return $consultation;
        }

        return $this->withinFollowUpWindow($a)
            ? (float) ($doctor->follow_up_fee ?? $this->settings->get('follow_up_fee'))
            : $consultation;
    }

    /** True when the patient had a completed visit with the same doctor within follow_up_days. */
    public function withinFollowUpWindow(Appointment $a): bool
    {
        $days = (int) ($a->doctor->follow_up_days ?? $this->settings->get('follow_up_days', 14));

        return Appointment::query()
            ->where('patient_id', $a->patient_id)
            ->where('doctor_id', $a->doctor_id)
            ->where('id', '!=', $a->id)
            ->where('status', AppointmentStatus::Completed->value)
            ->whereDate('appointment_date', '>=', $a->appointment_date->copy()->subDays($days)->toDateString())
            ->whereDate('appointment_date', '<=', $a->appointment_date->toDateString())
            ->exists();
    }
}

/*
SYSTEM DESIGN:
Single pricing rule for visits, used by BillingService. Doctor-level fee overrides the clinic default from settings.

DATA STRUCTURE:
One indexed EXISTS query on (patient_id, doctor_id, status, date).
*/
