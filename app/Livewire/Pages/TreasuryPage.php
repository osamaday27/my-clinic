<?php
namespace App\Livewire\Pages;

use App\Http\Requests\StoreExpenseRequest;
use App\Models\CashShift;
use App\Models\Expense;
use App\Models\Payment;
use App\Services\TreasuryService;
use App\Support\CurrentBranch;
use Livewire\Attributes\Computed;
use Livewire\Component;
use Livewire\WithPagination;

/** Daily treasury: open/close the cashier shift, record expenses, review shift history. */
class TreasuryPage extends Component
{
    use WithPagination;

    public string $openingBalance = '0';
    public string $counted = '';
    public string $closeNotes = '';
    public bool $closing = false;
    public array $expense = ['category' => 'supplies', 'description' => '', 'amount' => '', 'spent_on' => ''];

    public function mount(): void
    {
        $this->expense['spent_on'] = today()->toDateString();
    }

    #[Computed]
    public function shift(): ?CashShift
    {
        return app(TreasuryService::class)->openShiftFor(auth()->user(), CurrentBranch::id());
    }

    #[Computed]
    public function summary(): ?array
    {
        return $this->shift ? app(TreasuryService::class)->summary($this->shift) : null;
    }

    #[Computed]
    public function payments()
    {
        return $this->shift ? Payment::query()->with('invoice.patient')->where('cash_shift_id', $this->shift->id)->latest('paid_at')->limit(50)->get() : collect();
    }

    #[Computed]
    public function expenses()
    {
        return Expense::query()->with('creator:id,name')->where('branch_id', CurrentBranch::id())->latest('spent_on')->latest('id')->limit(20)->get();
    }

    #[Computed]
    public function history()
    {
        return CashShift::query()->with(['opener:id,name', 'closer:id,name'])->where('branch_id', CurrentBranch::id())
            ->where('status', 'closed')->latest('closed_at')->simplePaginate(10);
    }

    public function open(TreasuryService $svc): void
    {
        $this->validate(['openingBalance' => ['required', 'numeric', 'min:0', 'max:10000000']], [], ['openingBalance' => __('clinic.ui.opening_balance')]);
        $svc->open(auth()->user(), CurrentBranch::require(), (float) $this->openingBalance);
        unset($this->shift, $this->summary);
        $this->dispatch('toast', message: __('clinic.toast.shift_opened'));
    }

    public function close(TreasuryService $svc): void
    {
        $this->validate(['counted' => ['required', 'numeric', 'min:0', 'max:10000000'], 'closeNotes' => ['nullable', 'string', 'max:255']], [],
            ['counted' => __('clinic.ui.counted_cash'), 'closeNotes' => __('clinic.ui.notes')]);
        abort_unless($this->shift, 404);
        $shift = $svc->close($this->shift, (float) $this->counted, auth()->user(), $this->closeNotes ?: null);
        $this->reset('counted', 'closeNotes', 'closing');
        unset($this->shift, $this->summary, $this->history);
        $this->dispatch('toast', message: __('clinic.toast.shift_closed', ['diff' => number_format((float) $shift->difference, 2)]), type: (float) $shift->difference == 0 ? 'success' : 'info');
    }

    public function addExpense(TreasuryService $svc): void
    {
        $d = $this->validate(StoreExpenseRequest::rulesFor('expense'), [], StoreExpenseRequest::attributesFor('expense'))['expense'];
        $svc->addExpense($d, auth()->user(), CurrentBranch::require());
        $this->expense = ['category' => $d['category'], 'description' => '', 'amount' => '', 'spent_on' => today()->toDateString()];
        unset($this->expenses, $this->summary);
        $this->dispatch('toast', message: __('clinic.toast.expense_saved'));
    }

    public function deleteExpense(int $id, TreasuryService $svc): void
    {
        $e = Expense::query()->where('branch_id', CurrentBranch::id())->findOrFail($id);
        abort_unless($e->created_by === auth()->id() || auth()->user()->isAdmin(), 403);
        $svc->deleteExpense($e);
        unset($this->expenses, $this->summary);
        $this->dispatch('toast', message: __('clinic.toast.deleted'));
    }

    public function render()
    {
        return view('pages.treasury')->title(__('clinic.nav.treasury'));
    }
}
