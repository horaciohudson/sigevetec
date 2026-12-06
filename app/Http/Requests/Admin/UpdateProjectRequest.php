<?php

namespace App\Http\Requests\Admin;

class UpdateProjectRequest extends StoreProjectRequest
{
    /**
     * Determine whether the user can update the project.
     */
    public function authorize(): bool
    {
        return $this->user()?->can('update', $this->route('project')) ?? false;
    }
}
