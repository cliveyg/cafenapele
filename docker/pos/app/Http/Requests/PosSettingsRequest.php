<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Igniter\System\Classes\FormRequest;
use Override;

class PosSettingsRequest extends FormRequest
{
    #[Override]
    public function attributes(): array
    {
        return [
            'pos_service_charge' => __('pos.service_charge_setting_label'),
        ];
    }

    public function rules(): array
    {
        return [
            'pos_service_charge' => ['required', 'numeric', 'between:0,100'],
        ];
    }
}
