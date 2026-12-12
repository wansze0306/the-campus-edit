<?php

/**
 * Module: Attendance Management (Module 3)
 * Author: Lee Wen Bin
 */

namespace App\Http\Requests\Attendance;

use App\Models\Attendance;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class QrCheckInRequest extends FormRequest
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
            'token' => ['required', 'string', 'max:200'],
            'confirm' => ['accepted'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'token.required' => 'Please scan or paste an attendance QR code.',
            'token.max' => 'This QR payload is too long to be a THE CAMPUS EDIT attendance code.',
            'confirm.accepted' => 'Please confirm the participant before recording attendance.',
        ];
    }
}
