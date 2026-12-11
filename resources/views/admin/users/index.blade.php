{{-- Module: User Management (Module 4) | Author: Rafael Hon Zhong Hang --}}
@extends('layouts.app')

@section('title', 'User Management')

@section('content')

    <div class="page-heading">
        <div>
            <div class="eyebrow">Administration / Users</div>
            <h1>User management<span>.</span></h1>
        </div>
        <a href="{{ route('admin.users.create') }}" class="btn">CREATE ACCOUNT +</a>
    </div>

    @if ($errors->any())
        <div class="alert alert-error" role="alert">
            @foreach ($errors->all() as $error)
                <div>{{ $error }}</div>
            @endforeach
        </div>
    @endif

    <form method="GET" action="{{ route('admin.users.index') }}" class="toolbar">
        <div class="form-group">
            <label for="search">Search</label>
            <input type="search" id="search" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="Name or email">
        </div>
        <div class="form-group">
            <label for="role-filter">Role</label>
            <select id="role-filter" name="role">
                <option value="">All roles</option>
                @foreach ($roles as $role)
                    <option value="{{ $role->name }}" @selected(($filters['role'] ?? null) === $role->name)>{{ $role->label }}</option>
                @endforeach
            </select>
        </div>
        <button type="submit" class="btn">FILTER</button>
    </form>

    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th scope="col">Name</th>
                    <th scope="col">Email</th>
                    <th scope="col">Current role</th>
                    <th scope="col">Joined</th>
                    <th scope="col">Change role</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($users as $user)
                    <tr>
                        <td>{{ $user->name }}</td>
                        <td class="td-muted">{{ $user->email }}</td>
                        <td><span class="role-badge role-{{ $user->assignedRole?->name }}">{{ $user->assignedRole?->label }}</span></td>
                        <td class="td-muted">{{ $user->created_at?->campus()->format('d M Y') }}</td>
                        <td>
                            @can('updateRole', $user)
                                <form method="POST" action="{{ route('admin.users.role.update', $user) }}" class="inline-form">
                                    @csrf
                                    @method('PATCH')
                                    <label for="role-{{ $user->id }}" hidden>New role for {{ $user->name }}</label>
                                    <select id="role-{{ $user->id }}" name="role_id">
                                        @foreach ($roles as $role)
                                            <option value="{{ $role->id }}" @selected($user->role_id === $role->id)>{{ $role->label }}</option>
                                        @endforeach
                                    </select>
                                    <button type="submit" class="btn btn-small">UPDATE</button>
                                </form>
                            @else
                                <span class="td-muted">This is your account</span>
                            @endcan
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="td-muted">No users match your filters.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="pagination">
        <span>Showing {{ $users->firstItem() ?? 0 }}–{{ $users->lastItem() ?? 0 }} of {{ $users->total() }} users</span>
        <span>
            @if ($users->previousPageUrl())
                <a href="{{ $users->previousPageUrl() }}">← Previous</a>
            @endif
            @if ($users->nextPageUrl())
                &nbsp; <a href="{{ $users->nextPageUrl() }}">Next →</a>
            @endif
        </span>
    </div>

@endsection
