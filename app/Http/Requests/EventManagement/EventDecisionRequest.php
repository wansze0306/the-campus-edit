<?php

/**
 * Module: Event Management (Module 1)
 * Author: Lee Wan Sze
 *
 * Remarks for approve, reject and cancel. The policy ability is taken from
 * the route name (manage.events.approve -> approve), and remarks are
 * mandatory for rejections and cancellations.
 */

namespace App\Http\Requests\EventManagement;

use Illuminate\Auth\Access\Response;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

class EventDecisionRequest extends FormRequest
{
    public function authorize(): Response
    {
        return Gate::inspect($this->ability(), $this->route('event'));
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['remarks' => trim((string) $this->input('remarks'))]);
    }

    public function rules(): array
    {
        return [
            'remarks' => [$this->ability() === 'approve' ? 'nullable' : 'required', 'string', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return [
            'remarks.required' => $this->ability() === 'reject'
                ? 'Please explain why the event is rejected so the organiser can revise it.'
                : 'Please give a reason for cancelling the event.',
        ];
    }

    public function ability(): string
    {
        return Str::afterLast((string) $this->route()?->getName(), '.');
    }

    public function remarks(): ?string
    {
        return $this->validated('remarks') ?: null;
    }
}
