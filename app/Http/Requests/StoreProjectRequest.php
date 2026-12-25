<?php

namespace App\Http\Requests;

use App\Support\SiteLanguage;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreProjectRequest extends FormRequest
{
    public function authorize(): bool
    {
        // المستخدم مسجل دخول بفضل middleware auth
        return true;
    }

    public function rules(): array
    {
        return [
            'template_id' => ['required', 'integer', 'exists:templates,id,is_active,1'],
            'title' => ['required', 'string', 'max:255'],
            // Optional: the website's language; English when not sent
            'site_language' => ['nullable', 'string', Rule::in(SiteLanguage::ALL)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return trans('requests.store_project');
    }
}
