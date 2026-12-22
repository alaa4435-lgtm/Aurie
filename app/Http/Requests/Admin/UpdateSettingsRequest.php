<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

/**
 * The admin Settings page: the AI mentor on or off, and its daily limit per learner (empty = no limit).
 */
class UpdateSettingsRequest extends FormRequest
{
    /**
     * The admin middleware guards the route.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'ai_enabled' => ['required', 'boolean'],
            'ai_daily_limit' => ['nullable', 'integer', 'min:1', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'ai_daily_limit' => __('admin.settings.daily_limit'),
        ];
    }
}
