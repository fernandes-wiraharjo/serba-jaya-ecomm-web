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

    <div class="admin-panel admin-section">
        <div class="admin-panel-body">
            <h2 class="admin-section-title">Commission</h2>

            <dl class="admin-detail">
                <dt>Balance</dt>
                <dd>{{ $rupiah($user->referralCommission?->balance ?? 0) }}</dd>

                <dt>Total earned</dt>
                <dd>{{ $rupiah($user->referralCommission?->total_earned ?? 0) }}</dd>

                <dt>Total payouts</dt>
                <dd>{{ $rupiah($user->referralCommission?->total_payouts ?? 0) }}</dd>
            </dl>
        </div>

        <h3 class="admin-subsection-title">Sales</h3>
        <div class="admin-table-wrap">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>Buyer</th>
                        <th>Sale</th>
                        <th>Commission</th>
                        <th>Date</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($user->referralCommission?->histories ?? [] as $history)
                        <tr>
                            <td>{{ $history->referred?->name ?? '—' }}</td>
                            <td>{{ $rupiah($history->sale_amount) }}</td>
                            <td>{{ $rupiah($history->commission_amount) }}</td>
                            <td>{{ $history->created_at?->format('M j, Y') ?? '—' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="admin-table-empty">No sales yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <h3 class="admin-subsection-title">Payouts</h3>
        <div class="admin-table-wrap">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>Amount</th>
                        <th>Paid</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($user->referralCommission?->payoutHistories ?? [] as $payout)
                        <tr>
                            <td>{{ $rupiah($payout->amount) }}</td>
                            <td>{{ $payout->paid_at?->format('M j, Y') ?? '—' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="2" class="admin-table-empty">No payouts yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
