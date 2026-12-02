<?php
namespace App\Services;

use App\Enums\AppointmentStatus as S;
use App\Models\Appointment;
use App\Models\Doctor;
use App\Models\Expense;
use App\Models\InsuranceClaim;
use App\Models\Invoice;
use App\Models\Payment;
use Illuminate\Support\Facades\DB;

/** Read-only analytics. Date ranges are inclusive (end bound = 23:59:59 so DATE and DATETIME storage both match). Every report = a few GROUP BY aggregates over indexed columns (no per-row queries). */
class ReportService
{
    public const TYPES = ['revenue', 'doctors', 'appointments', 'patients', 'insurance'];

    public function run(string $type, ?int $branchId, string $from, string $to): array
    {
        return match ($type) {
            'doctors' => $this->doctors($branchId, $from, $to),
            'appointments' => $this->appointments($branchId, $from, $to),
            'patients' => $this->patients($branchId, $from, $to),
            'insurance' => $this->insurance($branchId, $from, $to),
            default => $this->revenue($branchId, $from, $to),
        };
    }

    public function revenue(?int $branchId, string $from, string $to): array
    {
        $payments = Payment::query()
            ->join('invoices', 'invoices.id', '=', 'payments.invoice_id')
            ->when($branchId, fn ($q) => $q->where('invoices.branch_id', $branchId))
            ->whereBetween(DB::raw('date(payments.paid_at)'), [$from, $to]);

        $byDay = (clone $payments)->selectRaw('date(payments.paid_at) as d, payments.method as m, SUM(payments.amount) as t')
            ->groupBy('d', 'm')->orderBy('d')->get();

        $expenses = Expense::query()->when($branchId, fn ($q) => $q->where('branch_id', $branchId))
            ->whereBetween('spent_on', [$from, $to.' 23:59:59'])->selectRaw('spent_on as d, SUM(amount) as t')->groupBy('d')->pluck('t', 'd');

        $rows = [];
        foreach ($byDay as $r) {
            $rows[$r->d] ??= ['date' => $r->d, 'cash' => 0.0, 'card' => 0.0, 'insurance' => 0.0, 'total' => 0.0, 'expenses' => 0.0, 'net' => 0.0];
            $rows[$r->d][$r->m] = ($rows[$r->d][$r->m] ?? 0) + (float) $r->t;
            $rows[$r->d]['total'] += (float) $r->t;
        }
        foreach ($expenses as $d => $t) {
            $d = substr((string) $d, 0, 10);
            $rows[$d] ??= ['date' => $d, 'cash' => 0.0, 'card' => 0.0, 'insurance' => 0.0, 'total' => 0.0, 'expenses' => 0.0, 'net' => 0.0];
            $rows[$d]['expenses'] = (float) $t;
        }
        ksort($rows);
        foreach ($rows as &$r) {
            $r['net'] = round($r['total'] - $r['expenses'], 2);
        }
        unset($r);

        $invoiced = Invoice::query()->when($branchId, fn ($q) => $q->where('branch_id', $branchId))
            ->where('status', '!=', 'void')->whereBetween(DB::raw('date(created_at)'), [$from, $to])
            ->selectRaw('SUM(subtotal) as gross, SUM(discount) as discount, SUM(insurance_covered) as insurance, SUM(total - paid) as outstanding')->first();

        return [
            'columns' => ['date', 'cash', 'card', 'insurance', 'total', 'expenses', 'net'],
            'rows' => array_values($rows),
            'totals' => [
                'collected' => round(array_sum(array_column($rows, 'total')), 2),
                'expenses' => round(array_sum(array_column($rows, 'expenses')), 2),
                'net' => round(array_sum(array_column($rows, 'net')), 2),
                'gross' => (float) ($invoiced->gross ?? 0),
                'outstanding' => (float) ($invoiced->outstanding ?? 0),
            ],
        ];
    }

    public function doctors(?int $branchId, string $from, string $to): array
    {
        $visits = Appointment::query()->forBranch($branchId)->whereBetween('appointment_date', [$from, $to.' 23:59:59'])
            ->selectRaw("doctor_id, COUNT(*) as total, SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed, SUM(CASE WHEN status IN ('cancelled','no_show') THEN 1 ELSE 0 END) as lost")
            ->groupBy('doctor_id')->get()->keyBy('doctor_id');

        $revenue = DB::table('invoice_items')->join('invoices', 'invoices.id', '=', 'invoice_items.invoice_id')
            ->whereNull('invoices.deleted_at')->where('invoices.status', '!=', 'void')
            ->when($branchId, fn ($q) => $q->where('invoices.branch_id', $branchId))
            ->whereBetween(DB::raw('date(invoices.created_at)'), [$from, $to])->whereNotNull('invoice_items.doctor_id')
            ->selectRaw('invoice_items.doctor_id, SUM(invoice_items.line_total) as revenue')->groupBy('invoice_items.doctor_id')->pluck('revenue', 'doctor_id');

        $commission = DB::table('doctor_commissions')->join('invoices', 'invoices.id', '=', 'doctor_commissions.invoice_id')
            ->when($branchId, fn ($q) => $q->where('invoices.branch_id', $branchId))
            ->whereBetween(DB::raw('date(invoices.created_at)'), [$from, $to])
            ->selectRaw('doctor_commissions.doctor_id, SUM(doctor_commissions.amount) as amount')->groupBy('doctor_commissions.doctor_id')->pluck('amount', 'doctor_id');

        $ids = $visits->keys()->merge($revenue->keys())->unique();
        $doctors = Doctor::query()->with('user:id,name')->whereIn('id', $ids)->get()->keyBy('id');

        $rows = $ids->map(function ($id) use ($doctors, $visits, $revenue, $commission) {
            $v = $visits->get($id);
            $total = (int) ($v->total ?? 0);

            return [
                'doctor' => $doctors->get($id)?->name ?? '#'.$id,
                'visits' => $total,
                'completed' => (int) ($v->completed ?? 0),
                'lost' => (int) ($v->lost ?? 0),
                'completion_rate' => $total ? round(($v->completed / $total) * 100, 1) : 0,
                'revenue' => round((float) ($revenue[$id] ?? 0), 2),
                'commission' => round((float) ($commission[$id] ?? 0), 2),
            ];
        })->sortByDesc('revenue')->values()->all();

        return [
            'columns' => ['doctor', 'visits', 'completed', 'lost', 'completion_rate', 'revenue', 'commission'],
            'rows' => $rows,
            'totals' => ['visits' => array_sum(array_column($rows, 'visits')), 'revenue' => round(array_sum(array_column($rows, 'revenue')), 2)],
        ];
    }

    public function appointments(?int $branchId, string $from, string $to): array
    {
        $base = Appointment::query()->forBranch($branchId)->whereBetween('appointment_date', [$from, $to.' 23:59:59']);
        $byStatus = (clone $base)->selectRaw('status, COUNT(*) as c')->groupBy('status')->pluck('c', 'status');
        $byType = (clone $base)->selectRaw('visit_type, COUNT(*) as c')->groupBy('visit_type')->pluck('c', 'visit_type');
        $total = (int) $byStatus->sum();

        $rows = collect(S::cases())->map(fn (S $s) => [
            'status' => $s->label(),
            'count' => (int) ($byStatus[$s->value] ?? 0),
            'share' => $total ? round(($byStatus[$s->value] ?? 0) / $total * 100, 1) : 0,
        ])->all();

        $noShow = (int) ($byStatus[S::NoShow->value] ?? 0) + (int) ($byStatus[S::Cancelled->value] ?? 0);

        return [
            'columns' => ['status', 'count', 'share'],
            'rows' => $rows,
            'totals' => [
                'total' => $total,
                'completed' => (int) ($byStatus[S::Completed->value] ?? 0),
                'loss_rate' => $total ? round($noShow / $total * 100, 1) : 0,
                'follow_up' => (int) ($byType['follow_up'] ?? 0),
                'new' => (int) ($byType['consultation'] ?? 0),
            ],
        ];
    }

    public function patients(?int $branchId, string $from, string $to): array
    {
        $rows = Appointment::query()->forBranch($branchId)->whereBetween('appointment_date', [$from, $to.' 23:59:59'])
            ->where('status', S::Completed->value)
            ->selectRaw('appointment_date as d, COUNT(*) as visits, COUNT(DISTINCT patient_id) as patients')
            ->groupBy('d')->orderBy('d')->get()
            ->map(fn ($r) => ['date' => substr((string) $r->d, 0, 10), 'visits' => (int) $r->visits, 'patients' => (int) $r->patients])->all();

        $newPatients = \App\Models\Patient::query()->whereBetween(DB::raw('date(created_at)'), [$from, $to])->count();

        return [
            'columns' => ['date', 'visits', 'patients'],
            'rows' => $rows,
            'totals' => ['visits' => array_sum(array_column($rows, 'visits')), 'new_patients' => $newPatients],
        ];
    }

    public function insurance(?int $branchId, string $from, string $to): array
    {
        $rows = InsuranceClaim::query()
            ->join('invoices', 'invoices.id', '=', 'insurance_claims.invoice_id')
            ->join('insurance_companies', 'insurance_companies.id', '=', 'insurance_claims.insurance_company_id')
            ->when($branchId, fn ($q) => $q->where('invoices.branch_id', $branchId))
            ->whereBetween(DB::raw('date(insurance_claims.created_at)'), [$from, $to])
            ->selectRaw('insurance_companies.name_ar, insurance_companies.name_en, COUNT(*) as claims,
                SUM(insurance_claims.amount_claimed) as claimed, SUM(COALESCE(insurance_claims.amount_approved,0)) as approved,
                SUM(insurance_claims.amount_paid) as paid,
                SUM(CASE WHEN insurance_claims.status = \'rejected\' THEN 1 ELSE 0 END) as rejected')
            ->groupBy('insurance_companies.id', 'insurance_companies.name_ar', 'insurance_companies.name_en')->get()
            ->map(fn ($r) => [
                'company' => app()->getLocale() === 'en' ? $r->name_en : $r->name_ar,
                'claims' => (int) $r->claims, 'claimed' => round((float) $r->claimed, 2), 'approved' => round((float) $r->approved, 2),
                'paid' => round((float) $r->paid, 2), 'due' => round((float) $r->approved - (float) $r->paid, 2), 'rejected' => (int) $r->rejected,
            ])->all();

        return [
            'columns' => ['company', 'claims', 'claimed', 'approved', 'paid', 'due', 'rejected'],
            'rows' => $rows,
            'totals' => ['claimed' => round(array_sum(array_column($rows, 'claimed')), 2), 'due' => round(array_sum(array_column($rows, 'due')), 2)],
        ];
    }
}

/*
SYSTEM DESIGN:
Reporting read-model. Each report runs <= 3 aggregate queries (GROUP BY on indexed date/status/doctor columns) and merges them in memory.

DATA STRUCTURE:
Aggregates keyed by id/date (hash maps) merged in O(n). Output = {columns, rows, totals} consumed by the UI, CSV export job and print view.
*/
