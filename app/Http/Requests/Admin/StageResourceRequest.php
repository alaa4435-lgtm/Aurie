<?php

namespace App\Http\Requests\Admin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Add or edit a learning resource of a stage guide.
 * Each resource form on the content page has its own error bag, so an error shows under the right form.
 */
class StageResourceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->isAdmin();
    }

    protected function prepareForValidation(): void
    {
        $this->errorBag = self::errorBagFor($this->route('resource')?->id);
    }

    /**
     * "resource_new" for the add form, "resource_<id>" for an edit form.
     */
    public static function errorBagFor(?int $resourceId): string
    {
        return 'resource_'.($resourceId ?? 'new');
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'title_en' => ['required', 'string', 'max:255'],
            'title_ar' => ['required', 'string', 'max:255'],
            'url' => ['required', 'url:http,https', 'max:2048'],
            'type' => ['required', Rule::in(['article', 'video', 'docs'])],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:999'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return collect(['title_en', 'title_ar', 'url', 'type', 'sort_order'])
            ->mapWithKeys(fn (string $field): array => [$field => __('admin.fields.'.$field)])
            ->all();
    }
}
