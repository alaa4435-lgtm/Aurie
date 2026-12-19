<?php

namespace App\Http\Requests\Admin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * The editable text of a stage guide, in English and Arabic.
 * Concepts and requirements come in as one item per line and are stored as lists.
 * Lessons, examples and illustrations are not part of this form, so they are never changed here.
 */
class UpdateStageGuideRequest extends FormRequest
{
    /**
     * The fields typed as one item per line.
     */
    private const LIST_FIELDS = ['concepts_en', 'concepts_ar', 'requirements_en', 'requirements_ar'];

    public function authorize(): bool
    {
        return (bool) $this->user()?->isAdmin();
    }

    protected function prepareForValidation(): void
    {
        $lists = [];

        foreach (self::LIST_FIELDS as $field) {
            if (is_string($this->input($field))) {
                $lists[$field] = array_values(array_filter(
                    array_map('trim', preg_split('/\R/', $this->input($field))),
                    fn (string $line): bool => $line !== '',
                ));
            }
        }

        $this->merge($lists);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $rules = [
            'objective_en' => ['required', 'string', 'max:1000'],
            'objective_ar' => ['required', 'string', 'max:1000'],
            'estimated_minutes' => ['required', 'integer', 'min:1', 'max:240'],
        ];

        foreach (self::LIST_FIELDS as $field) {
            $rules[$field] = ['required', 'array', 'min:1', 'max:20'];
            $rules[$field.'.*'] = ['string', 'max:500'];
        }

        return $rules;
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        $names = [];

        foreach (['objective_en', 'objective_ar', 'estimated_minutes', ...self::LIST_FIELDS] as $field) {
            $names[$field] = __('admin.fields.'.$field);
        }

        foreach (self::LIST_FIELDS as $field) {
            $names[$field.'.*'] = __('admin.fields.'.$field);
        }

        return $names;
    }
}
