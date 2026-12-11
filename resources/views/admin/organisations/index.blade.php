{{-- Module: Event Management (Module 1) | Author: Lee Wan Sze --}}
@extends('layouts.app')

@section('title', 'Organisations')

@section('content')

    <div class="page-heading">
        <div>
            <div class="eyebrow">Administration / Organisations</div>
            <h1>Organisations<span>.</span></h1>
        </div>
        <a href="{{ route('admin.organisations.create') }}" class="btn">NEW ORGANISATION +</a>
    </div>

    @include('events.manage.partials.section-index')
    @include('events.manage.partials.errors')

    @if ($organisations->isEmpty())
        <div class="empty-state">
            <div class="empty-mark">No organisations</div>
            <h3>Add a club or partner.</h3>
            <p>Club representatives and external organisation users can only create events after they are linked to an organisation.</p>
            <a href="{{ route('admin.organisations.create') }}" class="btn">CREATE ORGANISATION</a>
        </div>
    @else
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th scope="col">Organisation</th>
                        <th scope="col">Type</th>
                        <th scope="col">Members</th>
                        <th scope="col">Events</th>
                        <th scope="col">Status</th>
                        <th scope="col"><span hidden>Actions</span></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($organisations as $organisation)
                        <tr>
                            <td>
                                <a href="{{ route('admin.organisations.show', $organisation) }}"><strong>{{ $organisation->name }}</strong></a>
                                <div class="td-muted">{{ $organisation->contact_email ?: 'No contact email' }}</div>
                            </td>
                            <td class="td-muted">{{ $organisation->typeLabel() }}</td>
                            <td class="td-muted">{{ $organisation->members_count }}</td>
                            <td class="td-muted">{{ $organisation->events_count }}</td>
                            <td><span class="tag">{{ $organisation->is_active ? 'Active' : 'Inactive' }}</span></td>
                            <td>
                                <div class="inline-form">
                                    <a href="{{ route('admin.organisations.show', $organisation) }}" class="btn btn-small btn-ghost">MANAGE</a>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif

@endsection
