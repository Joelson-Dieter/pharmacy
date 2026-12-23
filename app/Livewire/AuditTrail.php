<?php
namespace App\Livewire;

use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('components.layouts.app')]
class AuditTrail extends Component
{
    use WithPagination;
    public $search = '';
    public function boot() { abort_unless(auth()->user()?->can('settings'), 403); }
    public function updatedSearch() { $this->resetPage(); }

    public function render()
    {
        $like = "%{$this->search}%";
        return view('livewire.audit-trail', ['logs' => DB::table('audit_logs')
            ->where(fn ($q) => $q->where('user', 'like', $like)->orWhere('action', 'like', $like)->orWhere('details', 'like', $like))
            ->orderByDesc('id')->paginate(25)]);
    }
}
