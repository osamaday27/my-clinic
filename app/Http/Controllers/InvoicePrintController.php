<?php
namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Services\AuditService;
use App\Services\SettingsService;
use App\Support\Qr;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\URL;

class InvoicePrintController extends Controller
{
    public function __invoke(Invoice $invoice, AuditService $audit, SettingsService $settings)
    {
        Gate::authorize('view', $invoice);
        $invoice->load(['patient', 'items', 'payments', 'branch', 'claim.company']);
        $audit->log('invoice.printed', $invoice);

        return view('print.invoice', [
            'invoice' => $invoice,
            'settings' => $settings->all(),
            'size' => request('size') === 'a5' ? 'A5' : 'A4',
            'qr' => Qr::svg(URL::signedRoute('verify.invoice', $invoice)),
        ]);
    }
}
