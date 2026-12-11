<?php

/**
 * Module: Event Management (Module 1)
 * Author: Lee Wan Sze
 */

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\EventManagement\VenueRequest;
use App\Models\Venue;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class VenueController extends Controller
{
    public function index(): View
    {
        Gate::authorize('viewAny', Venue::class);

        return view('admin.venues.index', [
            'venues' => Venue::query()->withCount('events')->orderBy('name')->get(),
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', Venue::class);

        return view('admin.venues.form', ['venue' => new Venue(['is_active' => true])]);
    }

    public function store(VenueRequest $request): RedirectResponse
    {
        $venue = Venue::create($request->validated());

        return redirect()->route('admin.venues.index')->with('status', "Venue \"{$venue->name}\" created.");
    }

    public function edit(Venue $venue): View
    {
        Gate::authorize('update', $venue);

        return view('admin.venues.form', ['venue' => $venue]);
    }

    public function update(VenueRequest $request, Venue $venue): RedirectResponse
    {
        $venue->update($request->validated());

        return redirect()->route('admin.venues.index')->with('status', "Venue \"{$venue->name}\" updated.");
    }

    public function destroy(Venue $venue): RedirectResponse
    {
        Gate::authorize('delete', $venue);

        $venue->delete();

        return redirect()->route('admin.venues.index')->with('status', "Venue \"{$venue->name}\" deleted.");
    }
}
