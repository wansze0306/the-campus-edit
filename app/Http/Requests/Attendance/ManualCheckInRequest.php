<?php

/**
 * Module: Attendance Management (Module 3)
 * Author: Lee Wen Bin
 */

namespace App\Http\Requests\Attendance;

use App\Models\Attendance;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class ManualCheckInRequest extends FormRequest
{
    public function authorize(): bool
    {
        Gate::authorize('manage', [Attendance::class, $this->route('event')]);

        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'registration_id' => ['required', 'integer', 'min:1'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'registration_id.required' => 'Please choose a participant to check in.',
            'registration_id.integer' => 'Please choose a participant from the list.',
            'registration_id.min' => 'Please choose a participant from the list.',
        ];
    }
}
