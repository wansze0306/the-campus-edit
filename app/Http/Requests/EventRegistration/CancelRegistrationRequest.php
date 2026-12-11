<?php

/**
 * Module: Event Registration (Module 2)
 * Author: Gan Li Hui
 */

namespace App\Http\Requests\EventRegistration;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class CancelRegistrationRequest extends FormRequest
{
    /**
     * Gate::authorize keeps the policy's 404 response for other users' registrations.
     */
    public function authorize(): bool
    {
        Gate::forUser($this->user())->authorize('cancel', $this->route('registration'));

        return true;
    }

    protected function getRedirectUrl(): string
    {
        return route('registrations.cancel.confirm', $this->route('registration'));
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            // Sent only by the CONFIRM CANCELLATION button on the confirmation page.
            'confirm_cancellation' => ['accepted'],
            'cancellation_reason' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'confirm_cancellation.accepted' => 'Please confirm the cancellation on the confirmation page.',
            'cancellation_reason.string' => 'The cancellation reason must be plain text.',
            'cancellation_reason.max' => 'The cancellation reason may not be longer than 255 characters.',
        ];
    }
}
