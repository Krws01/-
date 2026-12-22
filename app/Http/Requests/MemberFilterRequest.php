<?php

namespace App\Http\Requests;

use App\Models\User;
use App\Services\MemberDirectory;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class MemberFilterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'q' => ['nullable', 'string', 'max:100'],
            'min_rating' => ['nullable', 'numeric', 'between:0,5'],
            'min_years' => ['nullable', 'integer', 'between:0,50'],
            'min_exhibitions' => ['nullable', 'integer', 'between:0,100'],
            'exhibition' => ['nullable', 'string', 'max:150'],
            'skill' => ['nullable', Rule::in(array_keys(User::SKILLS))],
            'city' => ['nullable', 'string', 'max:60'],
            'role' => ['nullable', Rule::in(User::FIELD_ROLES)],
            'sort' => ['nullable', Rule::in(array_keys(MemberDirectory::SORTS))],
            'show' => ['nullable', Rule::in(['all', 'available'])],
        ];
    }
}
