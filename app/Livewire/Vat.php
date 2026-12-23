<?php
namespace App\Livewire;

use App\Models\{Batch, PharmacyDetail, Product, SaleItem};
use App\Services\Figures;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.app')]
class Vat extends Component
{
    public $from, $to, $search = '', $registered = false;

    public function boot() { abort_unless(auth()->user()?->can('reports'), 403); }

    public function mount()
    {
        $this->to = Batch::today();
        $this->from = now('Africa/Nairobi')->startOfMonth()->toDateString();
        $this->registered = (bool) PharmacyDetail::value('vat_registered');
    }

    public function updatedRegistered($value) { PharmacyDetail::query()->update(['vat_registered' => (bool) $value]); }

    public function setTax($id, $type)
    {
        Product::whereKey($id)->update(['tax_type' => isset(SaleItem::TAXES[$type]) ? $type : null]);
    }

    private function rows()
    {
        return SaleItem::breakdown(SaleItem::whereBetween('created_at', Figures::range($this->from, $this->to)));
    }

    public function export()
    {
        $rows = $this->rows();
        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Category', 'Sales incl. VAT', 'Net', 'VAT'], ',', '"', '');
            foreach ($rows as $r) fputcsv($out, [$r->label, $r->gross, $r->net, $r->vat], ',', '"', '');
        }, "vat-{$this->from}-to-{$this->to}.csv");
    }

    public function render()
    {
        return view('livewire.vat', [
            'rows' => $this->rows(),
            'unset' => Product::whereNull('tax_type')->count(),
            'products' => Product::where('name', 'like', "%{$this->search}%")->orderByRaw('tax_type is not null')->orderBy('name')->limit(50)->get(),
        ]);
    }
}
