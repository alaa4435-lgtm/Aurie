<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

/**
 * Workspace code sent by the editor (autosave). Each field is at most 100 KB.
 */
class SaveStageCodeRequest extends FormRequest
{
    /**
     * In kilobytes, the largest size of one code field.
     */
    public const MAX_KILOBYTES = 100;

    /**
     * Only the owner of an open (in progress or completed) step may send code.
     */
    public function authorize(): bool
    {
        return $this->user()->can('open', $this->route('stageProgress'));
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'html' => ['nullable', 'string'],
            'css' => ['nullable', 'string'],
            'js' => ['nullable', 'string'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            '*.string' => __('workspace.code_invalid'),
        ];
    }

    /**
     * The 100 KB limit is measured in bytes (the "max" rule would count characters).
     *
     * @return list<callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                foreach (['html', 'css', 'js'] as $field) {
                    $value = $this->input($field);

                    if (is_string($value) && ! $validator->errors()->has($field) && strlen($value) > self::MAX_KILOBYTES * 1024) {
                        $validator->errors()->add($field, __('workspace.code_too_large', ['size' => self::MAX_KILOBYTES]));
                    }
                }
            },
        ];
    }

    /**
     * Only the workspace's fetch() calls this endpoint, so errors are JSON.
     */
    protected function failedValidation(Validator $validator): void
    {
        throw new HttpResponseException(response()->json(['errors' => $validator->errors()], 422));
    }
}
