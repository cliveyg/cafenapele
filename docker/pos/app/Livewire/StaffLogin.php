<?php

declare(strict_types=1);

namespace App\Livewire;

use App\Livewire\Forms\StaffLoginForm;
use Igniter\Main\Traits\ConfigurableComponent;
use Igniter\Main\Traits\UsesPage;
use Igniter\User\Facades\AdminAuth;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\ValidationException;
use Livewire\Component;

/**
 * Staff login for the burger-menu /login page. Replaces the theme's customer login
 * (which authenticates the customers table by email) with admin_users by username.
 */
final class StaffLogin extends Component
{
    use ConfigurableComponent;
    use UsesPage;

    public StaffLoginForm $form;

    public bool $registrationAllowed = false;

    public string $redirectPage = 'pos.orders';

    public bool $intendedRedirect = true;

    public static function componentMeta(): array
    {
        return [
            'code' => 'igniter-orange::login',
            'name' => 'igniter.orange::default.component_login_title',
            'description' => 'igniter.orange::default.component_login_desc',
        ];
    }

    public function render(): View
    {
        return view('igniter-orange::livewire.login');
    }

    public function mount(): void
    {
        if (AdminAuth::check()) {
            $this->redirect(route('pos.orders'));
        }
    }

    public function onLogin(): void
    {
        $this->form->validate();

        if (!AdminAuth::attempt([
            'username' => $this->form->username,
            'password' => $this->form->password,
        ], $this->form->remember)) {
            throw ValidationException::withMessages([
                'form.username' => lang('igniter.user::default.login.alert_login_failed'),
            ]);
        }

        session()->regenerate();

        $this->redirect(session()->pull('url.intended', route('pos.orders')));
    }
}
