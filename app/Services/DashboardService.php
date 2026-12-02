<?php
namespace App\Services;

use App\Enums\AppointmentStatus as S;
use App\Models\Appointment;
use App\Models\Payment;
use Illuminate\Support\Facades\Cache;

class DashboardService
{
    /** KPI strip. Cached 60s per branch/day so 20 open dashboards = 1 query set per minute. */
    public function kpis(?int $branchId, string $date): array
    {
        return Cache::remember("kpi:{$branchId}:{$date}", config('clinic.kpi_cache_seconds'), function () use ($branchId, $date) {
            $counts = $this->counts($branchId, $date);
            $prev = $this->counts($branchId, date('Y-m-d', strtotime("$date -1 day")));

            $revenue = $this->revenue($branchId, $date);
            $prevRevenue = $this->revenue($branchId, date('Y-m-d', strtotime("$date -1 day")));

            $rate = fn ($c) => $c['total'] ? round(($c['cancelled'] + $c['no_show']) / $c['total'] * 100, 1) : 0.0;

            return [
                'appointments' => $counts + ['trend' => $this->trend($counts['total'], $prev['total'])],
                'waiting' => ['count' => $counts['checked_in'], 'trend' => $this->trend($counts['checked_in'], $prev['checked_in'])],
                'revenue' => ['amount' => $revenue, 'trend' => $this->trend($revenue, $prevRevenue)],
                'no_show' => ['rate' => $rate($counts), 'trend' => round($rate($counts) - $rate($prev), 1)],
                'completed' => ['count' => $counts['completed'], 'trend' => $this->trend($counts['completed'], $prev['completed'])],
                'insurance' => $this->insuranceDues($branchId),
                'occupancy' => $this->occupancy($branchId, $date),
            ];
        });
    }

    /** Money still expected from insurers: approved-not-paid + submitted (under review). */
    public function insuranceDues(?int $branchId): array
    {
        $row = \App\Models\InsuranceClaim::query()
            ->whereHas('invoice', fn ($q) => $q->when($branchId, fn ($i) => $i->where('branch_id', $branchId)))
            ->selectRaw("SUM(CASE WHEN status IN ('approved','partially_approved') THEN COALESCE(amount_approved,0) - amount_paid ELSE 0 END) as receivable,
                         SUM(CASE WHEN status = 'submitted' THEN amount_claimed ELSE 0 END) as pending")->first();

        return ['receivable' => round((float) ($row->receivable ?? 0), 2), 'pending' => round((float) ($row->pending ?? 0), 2)];
    }

    /** Booked minutes / available minutes per active doctor today. */
    public function occupancy(?int $branchId, string $date): array
    {
        $doctors = app(CatalogService::class)->doctorsFor($branchId);
        $booked = Appointment::query()->forBranch($branchId)->onDate($date)->whereIn('status', S::blocking())
            ->selectRaw('doctor_id, COUNT(*) as c')->groupBy('doctor_id')->pluck('c', 'doctor_id');

        $rows = [];
        $sumBooked = $sumCap = 0;
        foreach ($doctors as $d) {
            $h = $d->working_hours ?: config('clinic.working_hours');
            $slot = $d->slot_minutes ?: config('clinic.default_slot_minutes');
            $capacity = max(1, intdiv((strtotime($h['end']) - strtotime($h['start'])) / 60, $slot));
            $n = (int) ($booked[$d->id] ?? 0);
            $sumBooked += $n;
            $sumCap += $capacity;
            $rows[] = ['name' => $d->name, 'booked' => $n, 'capacity' => $capacity, 'rate' => min(100, round($n / $capacity * 100))];
        }
        usort($rows, fn ($a, $b) => $b['rate'] <=> $a['rate']);

        return ['rate' => $sumCap ? round($sumBooked / $sumCap * 100, 1) : 0.0, 'doctors' => $rows];
    }

    /** Collected revenue for the last N days (one GROUP BY). */
    public function revenueSeries(?int $branchId, int $days = 7): array
    {
        $from = today()->subDays($days - 1)->toDateString();
        $rows = Payment::query()->whereDate('paid_at', '>=', $from)
            ->when($branchId, fn ($q) => $q->whereHas('invoice', fn ($i) => $i->where('branch_id', $branchId)))
            ->selectRaw('date(paid_at) as d, SUM(amount) as t')->groupBy('d')->pluck('t', 'd');

        $out = [];
        for ($i = $days - 1; $i >= 0; $i--) {
            $d = today()->subDays($i)->toDateString();
            $out[] = ['date' => $d, 'total' => round((float) ($rows[$d] ?? 0), 2)];
        }

        return $out;
    }

    public function statusBreakdown(?int $branchId, string $date): array
    {
        return $this->counts($branchId, $date);
    }

    private function counts(?int $branchId, string $date): array
    {
        // ONE aggregate query instead of 6 separate counts.
        $rows = Appointment::query()->forBranch($branchId)->onDate($date)
            ->selectRaw('status, COUNT(*) as c')->groupBy('status')->pluck('c', 'status');

        $get = fn (S $s) => (int) ($rows[$s->value] ?? 0);

        return [
            'total' => (int) $rows->sum(),
            'checked_in' => $get(S::CheckedIn),
            'in_progress' => $get(S::InProgress),
            'completed' => $get(S::Completed),
            'cancelled' => $get(S::Cancelled),
            'no_show' => $get(S::NoShow),
            'pending' => $get(S::Scheduled) + $get(S::Confirmed),
        ];
    }

    private function revenue(?int $branchId, string $date): float
    {
        return (float) Payment::query()
            ->whereDate('paid_at', $date)
            ->when($branchId, fn ($q) => $q->whereHas('invoice', fn ($i) => $i->where('branch_id', $branchId)))
            ->sum('amount');
    }

    private function trend(float|int $now, float|int $before): float
    {
        return $before > 0 ? round((($now - $before) / $before) * 100, 1) : ($now > 0 ? 100.0 : 0.0);
    }
}

/*
SYSTEM DESIGN:
Read-model service for the KPI strip. Uses a single GROUP BY query + short-lived cache; trend = % change vs previous day.

DATA STRUCTURE:
Aggregation: Collection keyed by status (pluck('c','status')). Cache entry per (branch, date) with TTL 60s -> bounded staleness.
*/
