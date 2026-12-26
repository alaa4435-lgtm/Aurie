<?php

namespace App\Http\Requests\Admin;

use App\ActivityAction;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * The filters of the admin activity log (query string).
 */
class FilterActivityRequest extends FormRequest
{
    /**
     * A bad filter goes back to the plain log (never back to the same bad URL).
     *
     * @var string
     */
    protected $redirectRoute = 'admin.activity.index';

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
            'user' => ['nullable', 'string', 'max:100'],
            // The account an admin action was about (name or email)
            'subject' => ['nullable', 'string', 'max:100'],
            'action' => ['nullable', Rule::enum(ActivityAction::class)],
            'group' => ['nullable', Rule::in(array_keys(ActivityAction::groups()))],
            'range' => ['nullable', Rule::in(['7', '30', 'custom'])],
            // "Go to date": that day and everything before it
            'date' => ['nullable', 'date'],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', Rule::when($this->filled('from'), 'after_or_equal:from')],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'user' => __('admin.activity.user'),
            'subject' => __('admin.activity.subject'),
            'action' => __('admin.activity.action'),
            'group' => __('admin.activity.group'),
            'range' => __('admin.activity.range'),
            'date' => __('admin.activity.date'),
            'from' => __('admin.activity.from'),
            'to' => __('admin.activity.to'),
        ];
    }
}
