<?php

namespace App\Http\Requests\Admin;

class UpdateServiceRequest extends StoreServiceRequest
{
    /**
     * Determine whether the user can update the service.
     */
    public function authorize(): bool
    {
        return $this->user()?->can('update', $this->route('service')) ?? false;
    }
}
