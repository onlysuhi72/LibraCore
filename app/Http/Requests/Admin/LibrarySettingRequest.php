<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class LibrarySettingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'borrowing_limit' => ['required', 'integer', 'min:1', 'max:50'],
            'borrowing_period_days' => ['required', 'integer', 'min:1', 'max:365'],
            'max_renewals' => ['required', 'integer', 'min:0', 'max:10'],
            'fine_per_day' => ['required', 'numeric', 'min:0', 'max:1000'],
            'grace_period_days' => ['required', 'integer', 'min:0', 'max:30'],
        ];
    }
}
