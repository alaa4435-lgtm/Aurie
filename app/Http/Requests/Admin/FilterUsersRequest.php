<?php

namespace App\Http\Requests\Admin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * The search and filters of the admin users table (query string).
 */
class FilterUsersRequest extends FormRequest
{
    /**
     * A bad filter goes back to the plain list (never back to the same bad URL).
     *
     * @var string
     */
    protected $redirectRoute = 'admin.users.index';

    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'q' => ['nullable', 'string', 'max:100'],
            'role' => ['nullable', Rule::in(['learner', 'admin'])],
            'status' => ['nullable', Rule::in(['active', 'suspended'])],
            'sort' => ['nullable', Rule::in(['name', 'progress', 'active', 'joined'])],
            'dir' => ['nullable', Rule::in(['asc', 'desc'])],
        ];
    }
}
