<?php
namespace App\Livewire;

use App\Models\{Customer, Medicine, Product, Sale, Supplier};
use Livewire\Component;

class GlobalSearch extends Component
{
    public $term = '';

    private function results()
    {
        $term = trim($this->term);
        $user = auth()->user();
        $results = [];
        if (strlen($term) < 2 && ! ctype_digit($term)) return $results;
        $like = "%{$term}%";

        if ($user->can('inventory') || $user->can('sales')) {
            $page = $user->can('inventory') ? 'products' : 'sales';
            foreach (Product::where('name', 'like', $like)->orWhere('barcode', $term)->limit(5)->get() as $p) {
                $results[] = ['Product', $p->name.' - KES '.number_format($p->selling_price, 2), route($page, ['q' => $p->name])];
            }
        }
        if ($user->can('inventory')) {
            foreach (Medicine::where('generic_name', 'like', $like)->limit(5)->get() as $m) {
                $results[] = ['Medicine', "{$m->generic_name} {$m->strength}", route('inventory', ['q' => $m->generic_name])];
            }
        }
        if ($user->can('customers')) {
            foreach (Customer::where('name', 'like', $like)->orWhere('phone', 'like', $like)->limit(5)->get() as $c) {
                $results[] = ['Customer', "{$c->name} ({$c->phone})", route('customers', ['q' => $c->phone])];
            }
        }
        if ($user->can('purchases')) {
            foreach (Supplier::where('name', 'like', $like)->limit(5)->get() as $s) {
                $results[] = ['Supplier', $s->name, route('suppliers')];
            }
        }
        if ($user->can('sales') && ctype_digit($term) && ($sale = Sale::find((int) $term))) {
            $results[] = ['Receipt', "#{$sale->id} - KES ".number_format($sale->total, 2), route('receipt', $sale->id)];
        }

        return $results;
    }

    public function render()
    {
        return view('livewire.global-search', ['results' => $this->results()]);
    }
}
