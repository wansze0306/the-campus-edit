<?php

/**
 * Module: Event Management (Module 1)
 * Author: Lee Wan Sze
 */

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\EventManagement\AddOrganisationMemberRequest;
use App\Http\Requests\EventManagement\OrganisationRequest;
use App\Models\Organisation;
use App\Models\User;
use App\Services\EventManagement\OrganiserVerifier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class OrganisationController extends Controller
{
    public function index(): View
    {
        Gate::authorize('viewAny', Organisation::class);

        return view('admin.organisations.index', [
            'organisations' => Organisation::query()->withCount(['members', 'events'])->orderBy('name')->get(),
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', Organisation::class);

        return view('admin.organisations.form', ['organisation' => new Organisation(['is_active' => true])]);
    }

    public function store(OrganisationRequest $request): RedirectResponse
    {
        $organisation = Organisation::create($request->validated());

        return redirect()
            ->route('admin.organisations.show', $organisation)
            ->with('status', "Organisation \"{$organisation->name}\" created. You can now add members.");
    }

    public function show(Organisation $organisation): View
    {
        Gate::authorize('view', $organisation);

        $organisation->load(['members.assignedRole'])->loadCount('events');

        $eligibleRoles = array_keys(Organisation::memberRoles(), $organisation->type, true);

        return view('admin.organisations.show', [
            'organisation' => $organisation,
            'candidates' => User::query()
                ->whereNull('organisation_id')
                ->whereHas('assignedRole', fn ($query) => $query->whereIn('name', $eligibleRoles))
                ->orderBy('name')
                ->get(['id', 'name', 'email']),
        ]);
    }

    public function edit(Organisation $organisation): View
    {
        Gate::authorize('update', $organisation);

        return view('admin.organisations.form', ['organisation' => $organisation]);
    }

    public function update(OrganisationRequest $request, Organisation $organisation): RedirectResponse
    {
        $organisation->update($request->validated());

        return redirect()
            ->route('admin.organisations.show', $organisation)
            ->with('status', "Organisation \"{$organisation->name}\" updated.");
    }

    public function destroy(Organisation $organisation): RedirectResponse
    {
        Gate::authorize('delete', $organisation);

        $organisation->delete();

        return redirect()->route('admin.organisations.index')->with('status', "Organisation \"{$organisation->name}\" deleted.");
    }

    /**
     * Link an organiser account to the organisation after the User
     * Information API confirms the account's role.
     */
    public function addMember(AddOrganisationMemberRequest $request, Organisation $organisation, OrganiserVerifier $verifier): RedirectResponse
    {
        $member = User::findOrFail($request->integer('user_id'));

        if ($error = $verifier->verifyMember($member->id, $organisation)) {
            return back()->withErrors(['user_id' => $error])->withInput();
        }

        $member->organisation()->associate($organisation)->save();

        return back()->with('status', "{$member->name} can now manage events for {$organisation->name}.");
    }

    public function removeMember(Organisation $organisation, User $member): RedirectResponse
    {
        Gate::authorize('manageMembers', $organisation);

        abort_unless((int) $member->organisation_id === $organisation->id, 404);

        $member->organisation()->dissociate()->save();

        return back()->with('status', "{$member->name} was removed from {$organisation->name}.");
    }
}
