@extends('layouts.admin-app')

@section('title', 'Users')
@section('heading', 'Users')

@section('heading-icon')
    <x-icon name="lucide:users" width="1.05rem" height="1.05rem" />
@endsection

@section('content')
    <div class="admin-toolbar">
        <p>Open a user for their details. Upgrade a reguler user to marketing from the referral code column.</p>
    </div>

    <div class="admin-panel">
        <div class="admin-table-wrap">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Email</th>
                        <th>Phone</th>
                        <th>Role</th>
                        <th>Referral code</th>
                        <th style="text-align: right;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($users as $user)
                        <tr>
                            <td><strong>{{ $user->name }}</strong></td>
                            <td>{{ $user->email }}</td>
                            <td>{{ $user->phone ?? '—' }}</td>
                            <td>{{ ucfirst($user->role->value) }}</td>
                            <td>
                                @if ($user->referralCode)
                                    <code>{{ $user->referralCode->code }}</code>
                                @else
                                    @can('upgrade', $user)
                                        <form
                                            method="POST"
                                            action="{{ route('admin.users.upgrade', $user) }}"
                                            data-confirm
                                            data-confirm-icon="warning"
                                            data-confirm-title="Upgrade this user to marketing?"
                                            data-confirm-text="This creates their referral code."
                                            data-confirm-button="Continue"
                                            data-confirm-cancel="Cancel"
                                        >
                                            @csrf
                                            <x-admin.button
                                                type="submit"
                                                variant="warning-outline"
                                                icon="lucide:arrow-up-circle"
                                                icon-width="1rem"
                                                icon-height="1rem"
                                            >
                                                Marketing
                                            </x-admin.button>
                                        </form>
                                    @else
                                        —
                                    @endcan
                                @endif
                            </td>
                            <td>
                                <div class="admin-actions">
                                    <x-admin.button
                                        href="{{ route('admin.users.show', $user) }}"
                                        icon="lucide:eye"
                                        icon-width="1rem"
                                        icon-height="1rem"
                                    >
                                        View details
                                    </x-admin.button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="admin-table-empty">No users found.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($users->hasPages())
            <div class="admin-pagination">
                {{ $users->links() }}
            </div>
        @endif
    </div>
@endsection
