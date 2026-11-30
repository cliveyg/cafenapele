<?php

declare(strict_types=1);

namespace App\Livewire\Forms;

use Livewire\Attributes\Validate;
use Livewire\Form;

class StaffLoginForm extends Form
{
    #[Validate('required|string|max:255')]
    public string $username = '';

    #[Validate('required|min:6|max:40', as: 'lang:igniter.user::default.login.label_password')]
    public string $password = '';

    #[Validate('nullable|boolean', as: 'lang:igniter.user::default.login.label_remember')]
    public bool $remember = true;
}
