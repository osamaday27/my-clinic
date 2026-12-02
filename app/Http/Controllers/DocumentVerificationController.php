<?php
namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Models\Prescription;

/** Public endpoint behind a signed URL (QR code). Confirms authenticity while disclosing only initials and dates. */
class DocumentVerificationController extends Controller
{
    public function prescription(Prescription $prescription)
    {
        $prescription->load(['patient:id,name_ar,name_en', 'doctor.user:id,name']);

        return view('print.verify', [
            'type' => __('clinic.rx.title'),
            'ref' => 'RX-'.str_pad((string) $prescription->id, 6, '0', STR_PAD_LEFT),
            'date' => $prescription->created_at->format('Y-m-d'),
            'patient' => $this->initials($prescription->patient->name),
            'issuer' => $prescription->doctor->name,
        ]);
    }

    public function invoice(Invoice $invoice)
    {
        $invoice->load('patient:id,name_ar,name_en');

        return view('print.verify', [
            'type' => __('clinic.ui.invoice'),
            'ref' => $invoice->number,
            'date' => $invoice->created_at->format('Y-m-d'),
            'patient' => $this->initials($invoice->patient->name),
            'issuer' => config('clinic.name'),
            'void' => $invoice->isVoid(),
        ]);
    }

    private function initials(?string $name): string
    {
        return collect(preg_split('/\s+/u', trim((string) $name)))->filter()->map(fn ($w) => mb_substr($w, 0, 1).'.')->join(' ');
    }
}
