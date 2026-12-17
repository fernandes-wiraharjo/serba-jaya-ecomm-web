@extends('layouts.admin-app')

@section('title', $user->name)
@section('heading', $user->name)

@section('heading-icon')
    <x-icon name="lucide:user" width="1.05rem" height="1.05rem" />
@endsection

@section('content')
    <a href="{{ route('admin.users.index') }}" class="mb-4 inline-flex items-center gap-1.5 text-sm text-slate-500 hover:text-slate-900">
        <x-icon name="lucide:arrow-left" width="1rem" height="1rem" />
        <span>Kembali ke pengguna</span>
    </a>

    <div class="border border-slate-200 bg-white">
        <div class="p-4">
            <dl class="grid grid-cols-[9.5rem_1fr] gap-x-4 gap-y-3 text-sm [&_dd]:font-semibold [&_dt]:text-slate-500">
                @if ($user->profile_photo_url)
                    <dt>Foto</dt>
                    <dd>
                        <img
                            src="{{ $user->profile_photo_url }}"
                            alt="{{ $user->name }}"
                            class="size-16 object-cover"
                        >
                    </dd>
                @endif

                <dt>Email</dt>
                <dd>{{ $user->email }}</dd>

                <dt>Telepon</dt>
                <dd>{{ $user->phone ?? '—' }}</dd>

                <dt>Tanggal lahir</dt>
                <dd>{{ $user->birth_date?->translatedFormat('j M Y') ?? '—' }}</dd>

                <dt>Jenis kelamin</dt>
                <dd>{{ match ($user->gender?->value) {
                    'male' => 'Laki-laki',
                    'female' => 'Perempuan',
                    default => '—',
                } }}</dd>

                <dt>Peran</dt>
                <dd>{{ ucfirst($user->role->value) }}</dd>

                <dt>Kode referral</dt>
                <dd>{{ $user->referralCode?->code ?? '—' }}</dd>

                <dt>Direferensikan oleh</dt>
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

                <dt>Bergabung</dt>
                <dd>{{ $user->created_at?->translatedFormat('j M Y') ?? '—' }}</dd>
            </dl>
        </div>
    </div>

    <div class="mt-4 border border-slate-200 bg-white">
        <div class="p-4">
            <h2 class="mb-3 text-sm font-semibold">Komisi</h2>

            <dl class="grid grid-cols-[9.5rem_1fr] gap-x-4 gap-y-3 text-sm [&_dd]:font-semibold [&_dt]:text-slate-500">
                <dt>Saldo</dt>
                <dd>{{ $rupiah($user->referralCommission?->balance ?? 0) }}</dd>

                <dt>Total didapat</dt>
                <dd>{{ $rupiah($user->referralCommission?->total_earned ?? 0) }}</dd>

                <dt>Total pencairan</dt>
                <dd>{{ $rupiah($user->referralCommission?->total_payouts ?? 0) }}</dd>
            </dl>
        </div>

        <h3 class="border-t border-slate-200 px-4 pt-3 text-sm font-semibold">Penjualan</h3>
        <div class="overflow-x-auto">
            <table class="w-full border-collapse text-left text-[0.8125rem] [&_td]:border-b [&_td]:border-slate-200 [&_td]:px-3 [&_td]:py-2 [&_th]:border-b [&_th]:border-slate-200 [&_th]:bg-slate-50 [&_th]:px-3 [&_th]:py-2 [&_th]:font-medium [&_th]:text-slate-500">
                <thead>
                    <tr>
                        <th>Pembeli</th>
                        <th>Penjualan</th>
                        <th>Komisi</th>
                        <th>Tanggal</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($user->referralCommission?->histories ?? [] as $history)
                        <tr>
                            <td>{{ $history->referred?->name ?? '—' }}</td>
                            <td>{{ $rupiah($history->sale_amount) }}</td>
                            <td>{{ $rupiah($history->commission_amount) }}</td>
                            <td>{{ $history->created_at?->translatedFormat('j M Y') ?? '—' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="px-3 py-4 text-center text-slate-500">Belum ada penjualan.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <h3 class="border-t border-slate-200 px-4 pt-3 text-sm font-semibold">Pencairan</h3>
        <div class="overflow-x-auto">
            <table class="w-full border-collapse text-left text-[0.8125rem] [&_td]:border-b [&_td]:border-slate-200 [&_td]:px-3 [&_td]:py-2 [&_th]:border-b [&_th]:border-slate-200 [&_th]:bg-slate-50 [&_th]:px-3 [&_th]:py-2 [&_th]:font-medium [&_th]:text-slate-500">
                <thead>
                    <tr>
                        <th>Jumlah</th>
                        <th>Dibayar</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($user->referralCommission?->payoutHistories ?? [] as $payout)
                        <tr>
                            <td>{{ $rupiah($payout->amount) }}</td>
                            <td>{{ $payout->paid_at?->translatedFormat('j M Y') ?? '—' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="2" class="px-3 py-4 text-center text-slate-500">Belum ada pencairan.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
