<?php
namespace App\Livewire;

use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.app')]
class Account extends Component
{
    public $current = '', $password = '', $password_confirmation = '', $message = '';

    public function save()
    {
        $this->validate(['current' => 'required|current_password', 'password' => 'required|min:8|confirmed']);
        auth()->user()->update(['password' => $this->password]);
        $this->reset();
        $this->message = 'Password changed.';
    }

    public function render() { return view('livewire.account'); }
}
