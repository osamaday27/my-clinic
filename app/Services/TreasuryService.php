<?php
namespace App\Services;

use App\Models\CashShift;
use App\Models\Expense;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Daily treasury: cashier shifts, expenses and shift closing (cash reconciliation). */
class TreasuryService
{
    public function __construct(private AuditService $audit) {}

    public function openShiftFor(User $user, ?int $branchId = null): ?CashShift
    {
        return CashShift::query()->where('opened_by', $user->id)->where('status', 'open')
            ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))->latest('id')->first();
    }

    public function open(User $user, int $branchId, float $openingBalance): CashShift
    {
        return DB::transaction(function () use ($user, $branchId, $openingBalance) {
            User::query()->lockForUpdate()->find($user->id);     // serialise double-clicks
            if ($this->openShiftFor($user)) {
                throw ValidationException::withMessages(['shift' => __('clinic.errors.shift_open')]);
            }
            $shift = CashShift::create([
                'branch_id' => $branchId, 'opened_by' => $user->id, 'opening_balance' => max(0, $openingBalance),
                'status' => 'open', 'opened_at' => now(),
            ]);
            $this->audit->log('shift.opened', $shift);

            return $shift;
        });
    }

    /** Totals for a shift: cash in, other methods, expenses, expected drawer amount. */
    public function summary(CashShift $shift): array
    {
        $byMethod = Payment::query()->where('cash_shift_id', $shift->id)
            ->selectRaw('method, SUM(amount) as total')->groupBy('method')->pluck('total', 'method')->map(fn ($v) => (float) $v);
        $expenses = (float) Expense::query()->where('cash_shift_id', $shift->id)->sum('amount');
        $cash = (float) ($byMethod['cash'] ?? 0);

        return [
            'cash' => $cash,
            'card' => (float) ($byMethod['card'] ?? 0),
            'insurance' => (float) ($byMethod['insurance'] ?? 0),
            'collected' => (float) $byMethod->sum(),
            'expenses' => $expenses,
            'expected' => round((float) $shift->opening_balance + $cash - $expenses, 2),
        ];
    }

    public function close(CashShift $shift, float $counted, User $by, ?string $notes = null): CashShift
    {
        return DB::transaction(function () use ($shift, $counted, $by, $notes) {
            $shift = CashShift::query()->lockForUpdate()->findOrFail($shift->id);
            if (! $shift->isOpen()) {
                throw ValidationException::withMessages(['shift' => __('clinic.errors.shift_closed')]);
            }
            $expected = $this->summary($shift)['expected'];
            $shift->update([
                'status' => 'closed', 'closed_by' => $by->id, 'closed_at' => now(),
                'expected_cash' => $expected, 'counted_cash' => $counted,
                'difference' => round($counted - $expected, 2), 'notes' => $notes,
            ]);
            $this->audit->log('shift.closed', $shift, ['expected' => $expected, 'counted' => $counted]);

            return $shift;
        });
    }

    public function addExpense(array $data, User $by, int $branchId): Expense
    {
        return DB::transaction(function () use ($data, $by, $branchId) {
            $expense = Expense::create([
                'branch_id' => $branchId,
                'cash_shift_id' => $this->openShiftFor($by, $branchId)?->id,
                'category' => $data['category'],
                'description' => $data['description'],
                'amount' => $data['amount'],
                'spent_on' => $data['spent_on'] ?? today()->toDateString(),
                'created_by' => $by->id,
            ]);
            $this->audit->log('expense.created', $expense, ['amount' => (float) $data['amount']]);

            return $expense;
        });
    }

    public function deleteExpense(Expense $expense): void
    {
        DB::transaction(function () use ($expense) {
            if ($expense->cash_shift_id && CashShift::query()->whereKey($expense->cash_shift_id)->where('status', 'closed')->exists()) {
                throw ValidationException::withMessages(['expense' => __('clinic.errors.shift_closed')]);
            }
            $expense->delete();
            $this->audit->log('expense.deleted', $expense, ['amount' => (float) $expense->amount]);
        });
    }
}

/*
SYSTEM DESIGN:
Treasury bounded context. A cashier opens one shift; every payment/expense they record is tagged with it; closing computes
expected = opening + cash in - expenses and stores the counted difference (over/short) immutably.

DATA STRUCTURE:
One GROUP BY aggregate per summary (method => total hash map).
*/
