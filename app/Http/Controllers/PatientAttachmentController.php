<?php
namespace App\Http\Controllers;

use App\Models\Patient;
use App\Models\PatientAttachment;
use App\Services\AuditService;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;

class PatientAttachmentController extends Controller
{
    public function __invoke(Patient $patient, PatientAttachment $attachment, AuditService $audit)
    {
        abort_unless($attachment->patient_id === $patient->id, 404);       // nested-resource IDOR guard
        Gate::authorize('viewClinical', $patient);
        $disk = Storage::disk(config('clinic.lab.disk'));
        abort_unless($disk->exists($attachment->path), 404);

        $audit->log('attachment.downloaded', $attachment, ['patient_id' => $patient->id]);
        $ext = pathinfo($attachment->path, PATHINFO_EXTENSION);

        return $disk->download($attachment->path, 'attachment-'.$attachment->id.'.'.$ext, ['X-Content-Type-Options' => 'nosniff']);
    }
}
