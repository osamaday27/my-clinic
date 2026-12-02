<?php
namespace App\Livewire\Pages;

use App\Http\Requests\StoreServiceInvoiceRequest;
use App\Models\Invoice;
use App\Models\Patient;
use App\Services\BillingService;
use App\Services\CatalogService;
use App\Services\TreasuryService;
use App\Support\CurrentBranch;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class BillingPage extends Component
{
    use WithPagination;

    #[Url]
    public string $status = '';
    public string $search = '';

    // payment
    public ?int $payId = null;
    public string $amount = '';
    public string $method = 'cash';

    // void
    public ?int $voidId = null;
    public string $voidReason = '';

    // new service invoice
    public bool $creating = false;
    public array $inv = ['patient_id' => null, 'doctor_id' => null, 'lines' => [], 'discount' => 0];
    public string $patientSearch = '';

    public function updatingStatus(): void { $this->resetPage(); }
    public function updatingSearch(): void { $this->resetPage(); }

    private function scoped()
    {
        return Invoice::query()->where('branch_id', CurrentBranch::id());
    }

    #[Computed]
    public function invoices()
    {
        $term = trim($this->search);

        return $this->scoped()->with('patient')
            ->when($this->status, fn ($q, $s) => $q->where('status', $s))
            ->when($term !== '', fn ($q) => $q->where(fn ($w) => $w->where('number', 'like', '%'.addcslashes($term, '%_\\').'%')
                ->orWhereHas('patient', fn ($p) => $p->search($term))))
            ->latest()->simplePaginate(15);
    }

    #[Computed]
    public function summary(): array
    {
        $row = $this->scoped()->where('status', '!=', 'void')->whereDate('created_at', today())
            ->selectRaw('COUNT(*) as n, SUM(total) as billed, SUM(paid) as paid, SUM(insurance_covered) as insurance')->first();
        $open = (float) $this->scoped()->whereIn('status', ['unpaid', 'partial'])->selectRaw('SUM(total - paid) as b')->value('b');

        return ['n' => (int) $row->n, 'billed' => (float) $row->billed, 'paid' => (float) $row->paid, 'insurance' => (float) $row->insurance, 'open' => $open];
    }

    #[Computed]
    public function shift()
    {
        return app(TreasuryService::class)->openShiftFor(auth()->user(), CurrentBranch::id());
    }

    // ---------------- payments ----------------
    public function collect(int $id): void
    {
        $inv = $this->scoped()->findOrFail($id);
        Gate::authorize('pay', $inv);
        $this->payId = $id;
        $this->amount = $inv->balance;
    }

    public function pay(BillingService $billing): void
    {
        $this->validate(['amount' => ['required', 'numeric', 'gt:0'], 'method' => ['required', 'in:cash,card,insurance']], [],
            ['amount' => __('clinic.ui.amount'), 'method' => __('clinic.ui.method')]);
        $inv = $this->scoped()->findOrFail($this->payId);
        Gate::authorize('pay', $inv);
        $billing->pay($inv, (float) $this->amount, $this->method, auth()->user());

        $this->reset('payId', 'amount');
        unset($this->invoices, $this->summary);
        $this->dispatch('toast', message: __('clinic.toast.paid'));
    }

    // ---------------- void ----------------
    public function openVoid(int $id): void
    {
        Gate::authorize('void', $this->scoped()->findOrFail($id));
        $this->voidId = $id;
        $this->voidReason = '';
    }

    public function void(BillingService $billing): void
    {
        $this->validate(['voidReason' => ['required', 'string', 'min:3', 'max:255']], [], ['voidReason' => __('clinic.ui.reason')]);
        $inv = $this->scoped()->findOrFail($this->voidId);
        Gate::authorize('void', $inv);
        $billing->void($inv, $this->voidReason, auth()->user());
        $this->reset('voidId', 'voidReason');
        unset($this->invoices, $this->summary);
        $this->dispatch('toast', message: __('clinic.toast.voided'));
    }

    // ---------------- new service invoice ----------------
    #[Computed]
    public function catalogue()
    {
        return app(CatalogService::class)->services();
    }

    #[Computed]
    public function doctors()
    {
        return app(CatalogService::class)->doctorsFor(CurrentBranch::id());
    }

    #[Computed]
    public function patientResults()
    {
        $t = trim($this->patientSearch);

        return mb_strlen($t) < 2 ? collect() : Patient::query()->search($t)->limit(6)->get(['id', 'name_ar', 'name_en', 'file_number', 'phone']);
    }

    #[Computed]
    public function selectedPatient(): ?Patient
    {
        return $this->inv['patient_id'] ? Patient::query()->with('insuranceCompany')->find($this->inv['patient_id']) : null;
    }

    /** Live preview of the insurer / patient split, computed with the same rule as BillingService. */
    #[Computed]
    public function preview(): array
    {
        $services = $this->catalogue;
        $subtotal = collect($this->inv['lines'])->sum(fn ($l) => (float) ($services->get((int) $l['service_id'])?->price ?? 0) * max(1, (int) $l['quantity']));
        $discount = min($subtotal, max(0, (float) $this->inv['discount']));
        $insurance = $this->selectedPatient ? app(BillingService::class)->insuranceSplit($this->selectedPatient, $subtotal - $discount)[1] : 0;

        return ['subtotal' => $subtotal, 'discount' => $discount, 'insurance' => $insurance, 'total' => max(0, $subtotal - $discount - $insurance)];
    }

    public function startInvoice(): void
    {
        Gate::authorize('create', Invoice::class);
        $this->resetValidation();
        $this->creating = true;
        $this->inv = ['patient_id' => null, 'doctor_id' => null, 'lines' => [['service_id' => '', 'quantity' => 1]], 'discount' => 0];
        $this->patientSearch = '';
    }

    public function pickPatient(int $id): void
    {
        $this->inv['patient_id'] = $id;
        $this->patientSearch = '';
    }

    public function addLine(): void
    {
        if (count($this->inv['lines']) < 30) {
            $this->inv['lines'][] = ['service_id' => '', 'quantity' => 1];
        }
    }

    public function removeLine(int $i): void
    {
        unset($this->inv['lines'][$i]);
        $this->inv['lines'] = array_values($this->inv['lines']);
    }

    public function storeInvoice(BillingService $billing): void
    {
        Gate::authorize('create', Invoice::class);
        $d = $this->validate(StoreServiceInvoiceRequest::rulesFor('inv'), [], StoreServiceInvoiceRequest::attributesFor('inv'))['inv'];
        $invoice = $billing->invoiceServices(Patient::query()->findOrFail($d['patient_id']), $d['lines'], (float) ($d['discount'] ?? 0), CurrentBranch::require(), $d['doctor_id'] ?? null);
        $this->creating = false;
        unset($this->invoices, $this->summary);
        $this->dispatch('toast', message: __('clinic.toast.invoice_created', ['no' => $invoice->number]));
    }

    public function render()
    {
        return view('pages.billing')->title(__('clinic.nav.billing'));
    }
}
