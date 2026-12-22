<?php

namespace App\Http\Requests;

use Illuminate\Validation\Rule;

/**
 * A question to the AI mentor: the editor's code (same rules as autosave), and for Explain the open file
 * and the selected code (1 to 2000 characters). Only the owner of an open step may ask.
 */
class AiMentorRequest extends SaveStageCodeRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        if (! $this->routeIs('ai.explain')) {
            return parent::rules();
        }

        return [
            ...parent::rules(),
            'tab' => ['required', Rule::in(['html', 'css', 'js'])],
            'selection' => ['required', 'string', 'max:'.config('ai.max_selection_characters')],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            ...parent::messages(),
            'selection.required' => __('ai.selection_required'),
            'selection.max' => __('ai.selection_too_long', ['max' => config('ai.max_selection_characters')]),
        ];
    }

    /**
     * A selection of only spaces counts as no selection.
     */
    protected function prepareForValidation(): void
    {
        if (is_string($this->input('selection')) && trim($this->input('selection')) === '') {
            $this->merge(['selection' => null]);
        }
    }

    /**
     * @return array{html: string, css: string, js: string}
     */
    public function code(): array
    {
        return [
            'html' => (string) $this->input('html'),
            'css' => (string) $this->input('css'),
            'js' => (string) $this->input('js'),
        ];
    }
}
