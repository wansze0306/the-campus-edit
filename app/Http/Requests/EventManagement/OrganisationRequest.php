<?php

/**
 * Module: Event Management (Module 1)
 * Author: Lee Wan Sze
 */

namespace App\Http\Requests\EventManagement;

use App\Models\Organisation;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class OrganisationRequest extends FormRequest
{
    public function authorize(): bool
    {
        $organisation = $this->route('organisation');

        return $organisation instanceof Organisation
            ? $this->user()->can('update', $organisation)
            : $this->user()->can('create', Organisation::class);
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'name' => Str::squish((string) $this->input('name')),
            'contact_email' => $this->filled('contact_email') ? Str::lower(trim((string) $this->input('contact_email'))) : null,
            'is_active' => $this->boolean('is_active'),
        ]);
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:3', 'max:150', Rule::unique('organisations', 'name')->ignore($this->route('organisation')?->id)],
            'type' => ['required', Rule::in(array_keys(Organisation::types()))],
            'contact_email' => ['nullable', 'email', 'max:255'],
            'website' => ['nullable', 'url:http,https', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'is_active' => ['boolean'],
        ];
    }

    /**
     * The type cannot change while members of the other role are linked,
     * otherwise a club representative could end up in an external organisation.
     */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                $organisation = $this->route('organisation');

                if (! $organisation instanceof Organisation || $organisation->type === $this->input('type')) {
                    return;
                }

                if ($organisation->members()->exists()) {
                    $validator->errors()->add('type', 'Remove all members before changing the organisation type.');
                }
            },
        ];
    }

    public function messages(): array
    {
        return [
            'type.in' => 'Please choose a valid organisation type.',
            'website.url' => 'The website must be a valid http or https address.',
        ];
    }
}
