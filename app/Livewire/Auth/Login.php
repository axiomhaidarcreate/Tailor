<?php

namespace App\Livewire\Auth;

use Livewire\Component;
use Illuminate\Support\Facades\Auth;

class Login extends Component
{
    public string $email = '';
    public string $password = '';
    public bool $remember = false;

    protected array $rules = [
        'email'    => ['required', 'email'],
        'password' => ['required', 'min:6'],
    ];

    protected array $messages = [
        'email.required'    => 'البريد الإلكتروني مطلوب',
        'email.email'       => 'بريد إلكتروني غير صالح',
        'password.required' => 'كلمة المرور مطلوبة',
    ];

    public function login(): void
    {
        $this->validate();

        if (!Auth::attempt(['email' => $this->email, 'password' => $this->password], $this->remember)) {
            $this->addError('email', __('auth.failed'));
            return;
        }

        session()->regenerate();

        $user = Auth::user();

        if ($user->isSuperAdmin()) {
            $this->redirect(route('admin.dashboard'));
            return;
        }

        $this->redirect(route('dashboard'));
    }

    public function render()
    {
        return view('livewire.auth.login')
            ->layout('layouts.auth');
    }
}
