<?php

namespace App\Livewire\Admin;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;
use Livewire\Component;

class Navigation extends Component
{
    public function render()
    {
        return view('livewire.admin.navigation');
    }

    public function logout(): void
    {
        Auth::guard('super_admin')->logout();

        Session::invalidate();
        Session::regenerateToken();

        $this->redirectRoute('admin.login', navigate: true);
    }
}
