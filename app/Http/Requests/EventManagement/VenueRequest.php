<?php

/**
 * Module: Event Management (Module 1)
 * Author: Lee Wan Sze
 */

namespace App\Http\Requests\EventManagement;

use App\Models\Venue;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class VenueRequest extends FormRequest
{
    public function authorize(): bool
    {
        $venue = $this->route('venue');

        return $venue instanceof Venue
            ? $this->user()->can('update', $venue)
            : $this->user()->can('create', Venue::class);
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'name' => Str::squish((string) $this->input('name')),
            'is_active' => $this->boolean('is_active'),
        ]);
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:3', 'max:120', Rule::unique('venues', 'name')->ignore($this->route('venue')?->id)],
            'location' => ['required', 'string', 'max:255'],
            'capacity' => ['required', 'integer', 'min:1', 'max:20000'],
            'is_active' => ['boolean'],
        ];
    }

    /**
     * A venue cannot be made smaller than an upcoming event already planned there.
     */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                $venue = $this->route('venue');

                if (! $venue instanceof Venue || $validator->errors()->has('capacity')) {
                    return;
                }

                $largest = $venue->events()->upcoming()->max('capacity');

                if ($largest !== null && (int) $this->input('capacity') < (int) $largest) {
                    $validator->errors()->add('capacity', "An upcoming event at this venue needs {$largest} places. The capacity cannot be lower.");
                }
            },
        ];
    }
}
