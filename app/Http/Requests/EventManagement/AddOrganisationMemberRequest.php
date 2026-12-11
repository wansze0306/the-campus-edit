<?php

/**
 * Module: Event Management (Module 1)
 * Author: Lee Wan Sze
 */

namespace App\Http\Requests\EventManagement;

use App\Models\Organisation;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class AddOrganisationMemberRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('manageMembers', $this->route('organisation'));
    }

    public function rules(): array
    {
        return [
            'user_id' => ['required', 'integer', 'exists:users,id'],
        ];
    }

    /**
     * Only a club representative can join a club, and only an external
     * organisation user can join an external organisation.
     */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                /** @var Organisation $organisation */
                $organisation = $this->route('organisation');
                $user = User::with('assignedRole')->find($this->integer('user_id'));
                $requiredType = Organisation::memberRoles()[$user->assignedRole?->name] ?? null;

                if ($requiredType === null) {
                    $validator->errors()->add('user_id', 'Only club representatives and external organisation users can be organisation members.');
                } elseif ($requiredType !== $organisation->type) {
                    $validator->errors()->add('user_id', "A {$user->assignedRole->label} cannot join a {$organisation->typeLabel()}.");
                } elseif ($user->organisation_id !== null) {
                    $validator->errors()->add('user_id', 'This user already belongs to an organisation.');
                }
            },
        ];
    }
}
