{{-- Module: Event Management (Module 1) | Author: Lee Wan Sze --}}
@extends('layouts.app')

@section('title', $organisation->name)

@section('content')

    <div class="page-heading">
        <div>
            <div class="eyebrow">Administration / Organisations / {{ $organisation->typeLabel() }}</div>
            <h1>{{ $organisation->name }}<span>.</span></h1>
        </div>
        <div class="inline-form">
            <a href="{{ route('admin.organisations.edit', $organisation) }}" class="btn btn-ghost">EDIT DETAILS</a>
            @can('delete', $organisation)
                <form method="POST" action="{{ route('admin.organisations.destroy', $organisation) }}" data-confirm="Delete this organisation? Members will be unlinked.">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-danger">DELETE</button>
                </form>
            @endcan
        </div>
    </div>

    @include('events.manage.partials.section-index')
    @include('events.manage.partials.errors')

    <div class="dash-grid">
        <section class="card">
            <div class="eyebrow">Profile</div>
            <h2>About</h2>
            <p class="prose">{{ $organisation->description ?: 'No description yet.' }}</p>
            <div class="fact-grid" style="margin-top: 22px;">
                <div class="fact"><span>Type</span><strong>{{ $organisation->typeLabel() }}</strong></div>
                <div class="fact"><span>Status</span><strong>{{ $organisation->is_active ? 'Active' : 'Inactive' }}</strong></div>
                <div class="fact"><span>Contact</span><strong>{{ $organisation->contact_email ?: '—' }}</strong></div>
                <div class="fact"><span>Website</span><strong>{{ $organisation->website ?: '—' }}</strong></div>
                <div class="fact"><span>Events</span><strong>{{ $organisation->events_count }}</strong></div>
            </div>
            @cannot('delete', $organisation)
                <p class="field-hint" style="margin-top: 18px;">Organisations with events cannot be deleted. Deactivate it instead.</p>
            @endcannot
        </section>

        <section class="card">
            <div class="eyebrow">Members</div>
            <h2>Who can manage events</h2>

            @if ($organisation->members->isEmpty())
                <p class="empty-inline">No members yet. Add a {{ $organisation->type === 'club' ? 'club representative' : 'external organisation user' }} below.</p>
            @else
                <ul class="list-plain member-list">
                    @foreach ($organisation->members as $member)
                        <li>
                            <div>
                                <strong>{{ $member->name }}</strong>
                                <div class="meta">{{ $member->email }} · {{ $member->assignedRole?->label }}</div>
                            </div>
                            <form method="POST" action="{{ route('admin.organisations.members.destroy', [$organisation, $member]) }}" data-confirm="Remove {{ $member->name }} from this organisation?">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-small btn-danger">REMOVE</button>
                            </form>
                        </li>
                    @endforeach
                </ul>
            @endif

            <form method="POST" action="{{ route('admin.organisations.members.store', $organisation) }}" style="margin-top: 20px;">
                @csrf
                <div class="form-group">
                    <label for="user_id">Add member</label>
                    @if ($candidates->isEmpty())
                        <p class="field-hint">No eligible accounts are available. Create a {{ $organisation->type === 'club' ? 'Club Representative' : 'External Organisation' }} account in User Management first.</p>
                    @else
                        <select id="user_id" name="user_id" required @error('user_id') aria-invalid="true" @enderror>
                            <option value="">Select an account</option>
                            @foreach ($candidates as $candidate)
                                <option value="{{ $candidate->id }}" @selected((int) old('user_id') === $candidate->id)>{{ $candidate->name }} ({{ $candidate->email }})</option>
                            @endforeach
                        </select>
                        <p class="field-hint">The account's role is verified through the User Information API before it is linked.</p>
                    @endif
                    @error('user_id') <p class="field-error">{{ $message }}</p> @enderror
                </div>
                @if ($candidates->isNotEmpty())
                    <button type="submit" class="btn" data-loading-text="VERIFYING">ADD MEMBER</button>
                @endif
            </form>
        </section>
    </div>

@endsection
