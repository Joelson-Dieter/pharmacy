<?php
namespace App\Livewire;

use App\Models\{Batch, Medicine, Product, StockMovement};
use App\Services\Register;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.app')]
class ControlledRegister extends Component
{
    public $product_id = '', $from, $to, $search = '';

    public function boot() { abort_unless(auth()->user()?->can('dispensing'), 403); }

    public function mount()
    {
        $this->to = Batch::today();
        $this->from = now('Africa/Nairobi')->startOfMonth()->toDateString();
    }

    public function toggle($id)
    {
        abort_unless(auth()->user()->can('settings'), 403);
        $m = Medicine::findOrFail($id);
        $m->forceFill(['is_controlled' => ! $m->is_controlled])->save();
    }

    public function sign($id)
    {
        $m = StockMovement::findOrFail($id);
        if ($m->user_id === auth()->id()) return;
        DB::table('countersignatures')->insertOrIgnore(['stock_movement_id' => $m->id, 'user_id' => auth()->id(), 'created_at' => now(), 'updated_at' => now()]);
    }

    public function render()
    {
        return view('livewire.controlled-register', [
            'products' => Product::whereHas('medicine', fn ($q) => $q->where('is_controlled', true))->orderBy('name')->get(),
            'entries' => $this->product_id ? Register::entries($this->product_id, $this->from, $this->to) : collect(),
            'medicines' => $this->search ? Medicine::where('generic_name', 'like', "%{$this->search}%")->limit(10)->get() : collect(),
        ]);
    }
}
