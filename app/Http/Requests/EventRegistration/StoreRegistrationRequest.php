<?php

/**
 * Module: Event Registration (Module 2)
 * Author: Gan Li Hui
 *
 * The explicit confirmation POST from the registration review page. Only
 * the confirmation checkbox is accepted from the browser: the student's
 * details come from the signed-in account and every registration rule is
 * checked again by RegistrationService (Chain of Responsibility).
 */

namespace App\Http\Requests\EventRegistration;

use App\Models\Registration;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class StoreRegistrationRequest extends FormRequest
{
    public function authorize(): bool
    {
        Gate::forUser($this->user())->authorize('create', Registration::class);

        return true;
    }

    protected function getRedirectUrl(): string
    {
        return route('events.registration.start', $this->route('event'));
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'confirm_details' => ['accepted'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'confirm_details.accepted' => 'Please confirm that the information above is correct.',
        ];
    }
}
