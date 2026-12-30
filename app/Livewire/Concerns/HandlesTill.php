<?php
namespace App\Livewire\Concerns;

use Illuminate\Support\Facades\DB;

trait HandlesTill
{
    public function usePayment($id)
    {
        $p = DB::table('till_payments')->whereNull('sale_id')->find($id);
        if (! $p) return;
        $this->mpesa_code = $p->trans_id;
        if ($this->method === 'split') $this->mpesa_amount = $p->amount;
        $this->checkout();
    }

    private function claimTill($sale, $cents)
    {
        if (! $cents) return;
        $p = DB::table('till_payments')->where('trans_id', $this->mpesa_code)->lockForUpdate()->first();
        if (! $p) return;
        if ($p->sale_id) $this->fail('mpesa_code', 'This payment has already been used.');
        if ((int) round($p->amount * 100) !== (int) $cents) $this->fail('mpesa_code', "The customer paid KES {$p->amount}, which does not match this sale.");
        DB::table('till_payments')->where('id', $p->id)->update(['sale_id' => $sale->id]);
    }
}

