<?php

namespace App\Http\Requests\Admin;

use App\Enums\BookCondition;
use App\Enums\BookCopyStatus;
use App\Models\BookCopy;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class BookCopyRequest extends FormRequest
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
        $copy = $this->route('copy');

        return [
            'copy_code' => [
                'required',
                'string',
                'max:64',
                Rule::unique('book_copies', 'copy_code')->ignore($copy instanceof BookCopy ? $copy : null),
            ],
            'shelf_location' => ['nullable', 'string', 'max:64'],
            'condition' => ['required', Rule::enum(BookCondition::class)],
            'status' => ['required', Rule::enum(BookCopyStatus::class)],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
