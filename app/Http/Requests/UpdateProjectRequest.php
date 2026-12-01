<?php

namespace App\Http\Requests;

use App\Models\Project;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Rename a project (the pencil next to its name). Only the owner may rename it.
 */
class UpdateProjectRequest extends FormRequest
{
    /**
     * Errors go to their own bag so they open the right inline editor, not other forms on the page.
     *
     * @var string
     */
    protected $errorBag = 'renameProject';

    public function authorize(): bool
    {
        $project = $this->route('project');

        return $project instanceof Project && $this->user()->can('update', $project);
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return trans('requests.update_project');
    }
}
