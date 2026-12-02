<?php
namespace App\Http\Controllers;

use App\Models\Prescription;
use App\Services\AuditService;
use App\Services\SettingsService;
use App\Support\Qr;
use Illuminate\Support\Facades\URL;

class PrescriptionPrintController extends Controller
{
    public function __invoke(Prescription $prescription, AuditService $audit, SettingsService $settings)
    {
        $prescription->load(['patient', 'doctor.user', 'doctor.clinic.branch', 'doctor.specialtyRef', 'items.medicine']);
        abort_unless(request()->user()->can('view', $prescription->patient), 403);   // IDOR guard
        $audit->log('prescription.printed', $prescription);

        app()->setLocale($prescription->language);        // printed in the PATIENT's language

        return view('prescriptions.print', [
            'rx' => $prescription,
            'settings' => $settings->all(),
            'size' => request('size') === 'a4' ? 'A4' : 'A5',
            'qr' => Qr::svg(URL::signedRoute('verify.rx', $prescription)),
        ]);
    }
}

/*
SYSTEM DESIGN:
Print-ready e-prescription (A5 default, A4 optional) with a signed-URL QR code for authenticity checks.

DATA STRUCTURE:
Eager-loaded aggregate (patient, doctor, clinic, branch, items.medicine) -> zero lazy loads while rendering.
*/
