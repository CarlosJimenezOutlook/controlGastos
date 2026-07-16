<?php

namespace App\Livewire;

use App\Models\Invitation;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Validate;
use Livewire\Component;

#[Layout('layouts.guest')]
class AcceptInvitation extends Component
{
    public ?Invitation $invitation = null;

    public bool $invalida = false;

    #[Validate('required|string|max:255')]
    public string $name = '';

    #[Validate('required|confirmed')]
    public string $password = '';

    public string $password_confirmation = '';

    public function mount(string $token): void
    {
        $invitation = Invitation::where('token', $token)->first();

        $this->invalida = ! $invitation || ! $invitation->isPending();
        $this->invitation = $invitation;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'password' => ['required', 'confirmed', Password::defaults()],
        ];
    }

    public function aceptar(): void
    {
        if ($this->invalida || ! $this->invitation) {
            return;
        }

        $this->validate();

        $user = User::create([
            'tenant_id' => $this->invitation->tenant_id,
            'name' => $this->name,
            'email' => $this->invitation->email,
            'password' => Hash::make($this->password),
            'role' => $this->invitation->role,
        ]);

        $this->invitation->update(['accepted_at' => now()]);

        Auth::login($user);

        $this->redirectRoute('dashboard', navigate: true);
    }
}
