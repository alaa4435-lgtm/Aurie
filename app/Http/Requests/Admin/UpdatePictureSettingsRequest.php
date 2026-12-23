<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

/**
 * The Pictures card of the admin Settings page.
 */
class UpdatePictureSettingsRequest extends FormRequest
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
            'pictures_enabled' => ['required', 'boolean'],
            'pictures_max_mb' => ['required', 'integer', 'min:1', 'max:20'],
            'pictures_max_count' => ['required', 'integer', 'min:1', 'max:50'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'pictures_max_mb' => __('admin.settings.pictures_max_mb'),
            'pictures_max_count' => __('admin.settings.pictures_max_count'),
        ];
    }
}
