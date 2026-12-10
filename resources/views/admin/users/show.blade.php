@extends('layouts.admin-app')

@section('title', $user->name)
@section('heading', $user->name)

@section('heading-icon')
    <x-icon name="lucide:user" width="1.05rem" height="1.05rem" />
@endsection

@section('content')
    <a href="{{ route('admin.users.index') }}" class="admin-back-link">
        <x-icon name="lucide:arrow-left" width="1rem" height="1rem" />
        <span>Back to users</span>
    </a>

    <div class="admin-panel">
        <div class="admin-panel-body">
            <dl class="admin-detail">
                @if ($user->profile_photo_url)
                    <dt>Photo</dt>
                    <dd>
                        <img
                            src="{{ $user->profile_photo_url }}"
                            alt="{{ $user->name }}"
                            class="admin-detail-photo"
                        >
                    </dd>
                @endif

                <dt>Email</dt>
                <dd>{{ $user->email }}</dd>

                <dt>Phone</dt>
                <dd>{{ $user->phone ?? '—' }}</dd>

                <dt>Birth date</dt>
                <dd>{{ $user->birth_date?->format('M j, Y') ?? '—' }}</dd>

                <dt>Gender</dt>
                <dd>{{ $user->gender ? ucfirst($user->gender->value) : '—' }}</dd>

                <dt>Role</dt>
                <dd>{{ ucfirst($user->role->value) }}</dd>

                <dt>Referral code</dt>
                <dd>{{ $user->referralCode?->code ?? '—' }}</dd>

                <dt>Referred by</dt>
                <dd>
                    @if ($user->referral?->referrer)
                        {{ $user->referral->referrer->name }}
                        @if ($user->referral->referralCode)
                            ({{ $user->referral->referralCode->code }})
                        @endif
                    @else
                        —
                    @endif
                </dd>

                <dt>Joined</dt>
                <dd>{{ $user->created_at?->format('M j, Y') ?? '—' }}</dd>
            </dl>
        </div>
    </div>
@endsection
