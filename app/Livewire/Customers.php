<?php
namespace App\Livewire;

use App\Models\Customer;
use App\Models\Repayment;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.app')]
class Customers extends Component
{
    public $search = '', $overdueOnly = false, $mode = '', $selected = null;
    public $name = '', $phone = '', $credit_limit = 0, $payment_days = 30;
    public $amount = '', $method = 'cash', $mpesa_code = '';

    public function mount() { $this->search = (string) request('q', ''); }

    public function boot() { abort_unless(auth()->user()?->can('customers'), 403); }

    public function open($mode, $id = null)
    {
        $this->cancel();
        $this->mode = $mode;
        $this->selected = $id;
        if ($mode === 'edit' && $id) {
            $this->fill(Customer::findOrFail($id)->only('name', 'phone', 'credit_limit', 'payment_days'));
        }
    }

    public function save()
    {
        $data = $this->validate([
            'name' => 'required|max:150',
            'phone' => ['required', 'max:30', Rule::unique('customers')->ignore($this->selected)],
            'credit_limit' => 'required|numeric|min:0|max:99999999',
            'payment_days' => 'required|integer|min:0|max:365',
        ]);
        if (! auth()->user()->can('settings')) {
            unset($data['credit_limit'], $data['payment_days']);
        }
        Customer::updateOrCreate(['id' => $this->selected], $data);
        $this->cancel();
    }

    public function pay()
    {
        $this->mpesa_code = strtoupper(trim($this->mpesa_code));
        $this->validate([
            'amount' => 'required|numeric|min:1',
            'method' => 'required|in:cash,mpesa',
            'mpesa_code' => 'exclude_unless:method,mpesa|required|alpha_num|size:10|unique:repayments,mpesa_code',
        ]);

        DB::transaction(function () {
            $customer = Customer::lockForUpdate()->findOrFail($this->selected);
            $left = (int) round($this->amount * 100);
            if ($left > (int) round($customer->balance() * 100)) {
                throw ValidationException::withMessages(['amount' => 'Amount is more than the balance.']);
            }
            Repayment::create([
                'customer_id' => $customer->id, 'user_id' => auth()->id(), 'amount' => $left / 100,
                'method' => $this->method, 'mpesa_code' => $this->method === 'mpesa' ? $this->mpesa_code : null,
            ]);
            foreach ($customer->unpaid()->orderBy('due_on')->orderBy('id')->get() as $sale) {
                $take = min($left, (int) round(($sale->credit - $sale->credit_paid) * 100));
                $sale->update(['credit_paid' => $sale->credit_paid + $take / 100]);
                if (($left -= $take) <= 0) break;
            }
        });
        $this->cancel();
    }

    public function cancel()
    {
        $this->reset('mode', 'selected', 'name', 'phone', 'credit_limit', 'payment_days', 'amount', 'method', 'mpesa_code');
        $this->resetValidation();
    }

    public function render()
    {
        $customers = Customer::where(fn ($q) => $q->where('name', 'like', "%{$this->search}%")->orWhere('phone', 'like', "%{$this->search}%"))
            ->orderBy('name')->get()
            ->when($this->overdueOnly, fn ($list) => $list->filter(fn ($c) => $c->overdue() > 0));

        return view('livewire.customers', compact('customers'));
    }
}

