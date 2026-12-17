<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\ReferralCode;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Number;
use Illuminate\View\View;

class UserController extends Controller
{
    /**
     * Display app users and their referral role.
     */
    public function index(): View
    {
        $this->authorize('viewAny', User::class);

        $users = User::query()
            ->with('referralCode')
            ->latest()
            ->paginate(10);

        return view('admin.users.index', [
            'users' => $users,
        ]);
    }

    /**
     * Display one app user's profile.
     */
    public function show(User $user): View
    {
        $this->authorize('view', $user);

        $user->load([
            'referralCode',
            'referral.referrer',
            'referral.referralCode',
            'referralCommission.histories' => function ($query): void {
                $query->with('referred:id,name')->latest()->orderByDesc('id');
            },
            'referralCommission.payoutHistories' => function ($query): void {
                $query->latest('paid_at')->orderByDesc('id');
            },
        ]);

        return view('admin.users.show', [
            'user' => $user,
            'rupiah' => fn (int $amount): string => 'Rp '.Number::format($amount, locale: 'id'),
        ]);
    }

    /**
     * Upgrade a regular user to marketing and issue their referral code.
     */
    public function upgrade(User $user): RedirectResponse
    {
        $this->authorize('upgrade', $user);

        DB::transaction(function () use ($user): void {
            $user->role = UserRole::Marketing;
            $user->save();

            ReferralCode::issueFor($user);
        });

        return redirect()
            ->route('admin.users.index')
            ->with('success', 'Pengguna dinaikkan menjadi marketing.');
    }
}
