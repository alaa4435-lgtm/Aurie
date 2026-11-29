<?php

namespace App\Http\Requests;

use App\Services\ProjectProgressService;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Validation\Rule;

class RecordLessonTryRequest extends FormRequest
{
    /**
     * Only the learner who can open this guide step may record a try on it.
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
        $required = app(ProjectProgressService::class)->requiredTries($this->route('stageProgress'));

        return [
            'lesson' => ['required', 'integer', Rule::in($required)],
        ];
    }

    /**
     * This endpoint is only called by the guide page's fetch(), so errors are JSON
     * (the app renders JSON errors for api/* routes only).
     */
    protected function failedValidation(Validator $validator): void
    {
        throw new HttpResponseException(response()->json(['errors' => $validator->errors()], 422));
    }
}
