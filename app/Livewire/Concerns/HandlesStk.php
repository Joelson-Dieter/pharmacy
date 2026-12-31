<?php
namespace App\Livewire\Concerns;

use App\Models\Product;
use App\Services\Mpesa;
use Illuminate\Support\Facades\DB;

trait HandlesStk
{
    public $phone = '', $stk_id = null, $stk_message = '';

    public $polls = 0;

    public function autoCheck()
    {
        $row = DB::table('mpesa_requests')->find($this->stk_id);
        if (! $row) return;
        // read what Safaricom sent back; ask Safaricom directly only now and then
        if ($row->receipt || $row->status === 'failed' || ++$this->polls % 5 === 0) $this->checkPrompt();
    }

    public function sendPrompt()
    {
        $phone = preg_replace('/^(\+?254|0)/', '254', str_replace(' ', '', $this->phone));
        $amount = $this->method === 'split' ? (float) $this->mpesa_amount
            : Product::whereIn('id', array_keys($this->cart))->get()->sum(fn ($p) => $this->priceFor($p) * (int) $this->cart[$p->id]);

        if (! preg_match('/^254[17]\d{8}$/', $phone)) return $this->stk_message = 'Enter a valid phone number.';
        if ($amount < 1 || round($amount) != round($amount, 2)) return $this->stk_message = 'M-Pesa needs a whole shilling amount.';
        if (DB::table('mpesa_requests')->where('phone', $phone)->where('status', 'pending')->where('created_at', '>', now()->subMinute())->exists()) {
            return $this->stk_message = 'A prompt was just sent. Check it first.';
        }
        try {
            $this->stk_id = Mpesa::push($phone, (int) round($amount));
            $this->stk_message = 'Prompt sent. Ask the customer to enter their PIN, then check.';
        } catch (\Throwable $e) {
            report($e);
            $this->stk_message = $e->getMessage();
        }
    }

    public function checkPrompt()
    {
        if (! $row = DB::table('mpesa_requests')->find($this->stk_id)) return;
        try {
            if ($row->status === 'pending') $row = Mpesa::refresh($row);
        } catch (\Throwable $e) {
            return $this->stk_message = $e->getMessage();
        }
        if ($row->status === 'paid' && $row->receipt) $this->mpesa_code = $row->receipt;
        if ($row->status === 'paid' && $row->receipt) { $this->stk_message = 'PAID KES '.$row->amount; return $this->checkout(); }
        $this->stk_message = match ($row->status) {
            'paid' => 'PAID KES '.$row->amount.($row->receipt ? '' : '. Type the code from the M-Pesa message.'),
            'failed' => 'Not paid: '.$row->result,
            default => 'Still waiting. Check again shortly.',
        };
    }

    private function claimStk($sale, $cents)
    {
        if (! $cents) return;
        $row = DB::table('mpesa_requests')->where(fn ($q) => $q->where('id', $this->stk_id)->orWhere('receipt', $this->mpesa_code))
            ->where('status', 'paid')->whereNull('sale_id')->lockForUpdate()->first();
        if (! $row) return;
        if ($row->amount * 100 != $cents) $this->fail('mpesa_code', "The customer paid KES {$row->amount}, which does not match this sale.");
        DB::table('mpesa_requests')->where('id', $row->id)->update(['sale_id' => $sale->id]);
    }
}




