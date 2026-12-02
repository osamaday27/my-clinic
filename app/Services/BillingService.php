<?php
namespace App\Services;

use App\Enums\AppointmentStatus;
use App\Models\Appointment;
use App\Models\DoctorCommission;
use App\Models\Invoice;
use App\Models\Patient;
use App\Models\Payment;
use App\Models\StockItem;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class BillingService
{
    public function __construct(
        private AppointmentService $appointments,
        private AuditService $audit,
        private ClaimService $claims,
        private FeeService $fees,
        private CatalogService $catalog,
        private TreasuryService $treasury,
    ) {}

    /**
     * End-of-visit atomic unit of work: mark visit complete + create invoice + deduct stock + post commission + open insurance claim.
     * $items: [['description'=>..,'quantity'=>1,'unit_price'=>300,'doctor_id'=>1,'stock_item_id'=>null,'service_id'=>null], ...]
     */
    public function completeVisit(Appointment $a, array $items = [], float $discount = 0): Invoice
    {
        return DB::transaction(function () use ($a, $items, $discount) {
            $a->loadMissing('patient.insuranceCompany', 'doctor');
            $this->appointments->transition($a, AppointmentStatus::Completed);

            $items = $items ?: [[
                'description' => $a->visit_type->label(),
                'quantity' => 1,
                'unit_price' => $this->fees->forAppointment($a),
                'doctor_id' => $a->doctor_id,
            ]];

            $invoice = $this->build($a->patient, $items, $discount, $a->branch_id, $a->id);
            $this->postCommission($invoice, $a);

            return $invoice;
        });
    }

    /**
     * Stand-alone service invoice (procedures, sessions, sonar...). $lines: [['service_id'=>1,'quantity'=>2], ...]
     * Prices are ALWAYS read from the catalogue server-side (never trusted from the browser).
     */
    public function invoiceServices(Patient $patient, array $lines, float $discount, int $branchId, ?int $doctorId = null): Invoice
    {
        $services = $this->catalog->services();
        $items = [];
        foreach ($lines as $line) {
            $service = $services->get((int) $line['service_id']);
            if (! $service) {
                throw ValidationException::withMessages(['lines' => __('clinic.errors.service_missing')]);
            }
            $items[] = [
                'description' => $service->name, 'quantity' => max(1, (int) ($line['quantity'] ?? 1)),
                'unit_price' => (float) $service->price, 'service_id' => $service->id, 'doctor_id' => $doctorId,
            ];
        }

        return DB::transaction(function () use ($patient, $items, $discount, $branchId) {
            $patient->loadMissing('insuranceCompany');

            return $this->build($patient, $items, $discount, $branchId, null);
        });
    }

    /** Must be called inside a transaction. Computes insurer / patient split and persists header + lines. */
    private function build(Patient $patient, array $items, float $discount, int $branchId, ?int $appointmentId): Invoice
    {
        $subtotal = round(collect($items)->sum(fn ($i) => $i['quantity'] * $i['unit_price']), 2);
        if ($discount < 0 || $discount > $subtotal) {
            throw ValidationException::withMessages(['discount' => __('clinic.errors.bad_discount')]);
        }

        [$company, $insurance] = $this->insuranceSplit($patient, $subtotal - $discount);
        $total = max(0, round($subtotal - $discount - $insurance, 2));

        $invoice = Invoice::create([
            'number' => 'TMP-'.Str::random(16),
            'patient_id' => $patient->id,
            'appointment_id' => $appointmentId,
            'branch_id' => $branchId,
            'subtotal' => $subtotal,
            'discount' => $discount,
            'insurance_covered' => $insurance,
            'total' => $total,
            'status' => $total == 0 ? 'paid' : 'unpaid',
            'created_by' => auth()->id(),
        ]);
        $invoice->update(['number' => sprintf('INV-%s-%05d', now()->format('Ymd'), $invoice->id)]);

        foreach ($items as $i) {
            $invoice->items()->create([
                'description' => $i['description'],
                'quantity' => $i['quantity'],
                'unit_price' => $i['unit_price'],
                'line_total' => round($i['quantity'] * $i['unit_price'], 2),
                'doctor_id' => $i['doctor_id'] ?? null,
                'stock_item_id' => $i['stock_item_id'] ?? null,
                'service_id' => $i['service_id'] ?? null,
            ]);
            if (! empty($i['stock_item_id'])) {
                $this->deductStock((int) $i['stock_item_id'], (int) $i['quantity']);
            }
        }

        if ($company && $insurance > 0) {
            $this->claims->openFor($invoice, $company, $patient);     // draft claim for the insurer
        }
        $this->audit->log('invoice.created', $invoice);

        return $invoice;
    }

    /** @return array{0: ?\App\Models\InsuranceCompany, 1: float} insurer + amount it covers */
    public function insuranceSplit(Patient $patient, float $base): array
    {
        $company = $patient->insuranceCompany;
        if ($company && $company->is_active) {
            return [$company, round($base * (float) $company->coverage_percent / 100, 2)];
        }
        // legacy free-text insurer: config default coverage, no claim tracking
        $pct = $patient->insurance_company ? (float) config('clinic.insurance_coverage_percent') : 0.0;

        return [null, round($base * $pct / 100, 2)];
    }

    public function pay(Invoice $invoice, float $amount, string $method, User $by): Payment
    {
        return DB::transaction(function () use ($invoice, $amount, $method, $by) {
            $invoice = Invoice::query()->lockForUpdate()->findOrFail($invoice->id);
            if ($invoice->isVoid()) {
                throw ValidationException::withMessages(['amount' => __('clinic.errors.invoice_void')]);
            }
            $balance = round((float) $invoice->total - (float) $invoice->paid, 2);

            if ($amount <= 0 || $amount > $balance) {
                throw ValidationException::withMessages(['amount' => __('clinic.errors.bad_amount')]);
            }

            $payment = Payment::create([
                'invoice_id' => $invoice->id, 'received_by' => $by->id,
                'amount' => $amount, 'method' => $method, 'paid_at' => now(),
                'cash_shift_id' => $this->treasury->openShiftFor($by, $invoice->branch_id)?->id,
            ]);
            $paid = round((float) $invoice->paid + $amount, 2);
            $invoice->update(['paid' => $paid, 'status' => $paid >= (float) $invoice->total ? 'paid' : 'partial']);
            $this->audit->log('invoice.payment', $invoice, ['amount' => $amount, 'method' => $method]);

            return $payment;
        });
    }

    /** Voiding keeps the row (financial trail). Only invoices with no collected money and no active insurer claim can be voided. */
    public function void(Invoice $invoice, string $reason, User $by): Invoice
    {
        return DB::transaction(function () use ($invoice, $reason, $by) {
            $invoice = Invoice::query()->with('claim')->lockForUpdate()->findOrFail($invoice->id);
            if ($invoice->isVoid()) {
                throw ValidationException::withMessages(['void' => __('clinic.errors.invoice_void')]);
            }
            if ((float) $invoice->paid > 0) {
                throw ValidationException::withMessages(['void' => __('clinic.errors.void_paid')]);
            }
            if ($invoice->claim && $invoice->claim->status !== \App\Enums\ClaimStatus::Draft) {
                throw ValidationException::withMessages(['void' => __('clinic.errors.void_claim')]);
            }

            $invoice->claim?->delete();
            DoctorCommission::query()->where('invoice_id', $invoice->id)->delete();
            $invoice->update(['status' => 'void', 'void_reason' => $reason, 'voided_at' => now(), 'voided_by' => $by->id]);
            $this->audit->log('invoice.voided', $invoice, ['reason' => $reason]);

            return $invoice;
        });
    }

    private function deductStock(int $id, int $qty): void
    {
        $item = StockItem::query()->lockForUpdate()->findOrFail($id);
        if ($item->quantity < $qty) {
            throw ValidationException::withMessages(['stock' => __('clinic.errors.low_stock', ['item' => $item->name])]);
        }
        $item->decrement('quantity', $qty);
    }

    private function postCommission(Invoice $invoice, Appointment $a): void
    {
        $base = (float) $invoice->items()->where('doctor_id', $a->doctor_id)->sum('line_total');
        $rate = (float) $a->doctor->commission_rate;

        DoctorCommission::firstOrCreate(
            ['doctor_id' => $a->doctor_id, 'invoice_id' => $invoice->id],
            ['base_amount' => $base, 'rate' => $rate, 'amount' => round($base * $rate / 100, 2), 'period' => now()->format('Y-m')],
        );
    }
}

/*
SYSTEM DESIGN:
Billing aggregate service. Every mutation (invoice + lines + stock + commission + claim, payments, voids) runs in one DB::transaction with row locks.
Insurance split: coverage % of the insurer -> insurance_covered; patient pays the rest. Payments are linked to the cashier's open treasury shift.

DATA STRUCTURE:
Invoice header / lines / payments ledger. Catalogue prices resolved via an id-keyed hash map (O(1)).
*/
