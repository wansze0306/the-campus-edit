<?php

/**
 * Module: Attendance Management (Module 3)
 * Author: Lee Wen Bin
 */

namespace App\Http\Requests\Attendance;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class CorrectAttendanceRequest extends FormRequest
{
    public function authorize(): bool
    {
        Gate::authorize('correct', $this->route('attendance'));

        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'void_reason' => ['required', 'string', 'min:5', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'void_reason.required' => 'Please give a reason for the correction.',
            'void_reason.min' => 'The reason must be at least 5 characters.',
            'void_reason.max' => 'The reason may not be longer than 255 characters.',
        ];
    }
}
