<?php

/**
 * Module: Event Management (Module 1)
 * Author: Lee Wan Sze
 */

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\EventManagement\EventCategoryRequest;
use App\Models\EventCategory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class EventCategoryController extends Controller
{
    public function index(): View
    {
        Gate::authorize('viewAny', EventCategory::class);

        return view('admin.categories.index', [
            'categories' => EventCategory::query()->withCount('events')->orderBy('name')->get(),
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', EventCategory::class);

        return view('admin.categories.form', ['category' => new EventCategory(['is_active' => true])]);
    }

    public function store(EventCategoryRequest $request): RedirectResponse
    {
        $category = EventCategory::create($request->categoryData());

        return redirect()->route('admin.categories.index')->with('status', "Category \"{$category->name}\" created.");
    }

    public function edit(EventCategory $category): View
    {
        Gate::authorize('update', $category);

        return view('admin.categories.form', ['category' => $category]);
    }

    public function update(EventCategoryRequest $request, EventCategory $category): RedirectResponse
    {
        $category->update($request->categoryData());

        return redirect()->route('admin.categories.index')->with('status', "Category \"{$category->name}\" updated.");
    }

    public function destroy(EventCategory $category): RedirectResponse
    {
        Gate::authorize('delete', $category);

        $category->delete();

        return redirect()->route('admin.categories.index')->with('status', "Category \"{$category->name}\" deleted.");
    }
}
