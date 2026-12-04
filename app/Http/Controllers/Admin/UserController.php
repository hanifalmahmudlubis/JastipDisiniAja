<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\LoginAttempt;
use App\Models\User;
use App\Services\AdminUserService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Manajemen user (PRD §5.12): cari, detail, suspend/ban, reset password, paksa logout, ubah role.
 */
class UserController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'role' => ['nullable', Rule::enum(UserRole::class)],
            'status' => ['nullable', Rule::enum(UserStatus::class)],
        ]);

        $users = User::query()
            ->with('sellerProfile:id,user_id,shop_name,verification_status')
            ->when($filters['q'] ?? null, fn ($q, $term) => $q->where(fn ($w) => $w
                ->where('name', 'like', '%'.addcslashes($term, '%_\\').'%')
                ->orWhere('email', 'like', '%'.addcslashes($term, '%_\\').'%')))
            ->when($filters['role'] ?? null, fn ($q, $role) => $q->where('role', $role))
            ->when($filters['status'] ?? null, fn ($q, $status) => $q->where('status', $status))
            ->latest('id')
            ->paginate(25)
            ->withQueryString();

        return view('admin.users.index', ['users' => $users, 'filters' => $filters]);
    }

    public function show(User $user): View
    {
        $user->load(['sellerProfile', 'city:id,name'])->loadCount(['orders', 'sellerOrders', 'trips']);

        return view('admin.users.show', [
            'user' => $user,
            'buyerOrders' => $user->orders()->latest('id')->limit(5)->get(['id', 'code', 'status', 'grand_total', 'created_at']),
            'sellerOrders' => $user->sellerOrders()->latest('id')->limit(5)->get(['id', 'code', 'status', 'grand_total', 'created_at']),
            'logins' => LoginAttempt::query()->where('email', strtolower($user->email))->latest('id')->limit(10)->get(),
            'audits' => AuditLog::query()->with('actor:id,name')
                ->where('target_type', $user->getMorphClass())->where('target_id', $user->id)
                ->latest('id')->limit(20)->get(),
        ]);
    }

    public function suspend(Request $request, User $user, AdminUserService $service): RedirectResponse
    {
        $data = $request->validate([
            'until' => ['required', 'date', 'after:now', 'before:+5 years'],
            'reason' => ['required', 'string', 'min:5', 'max:255'],
        ], [], ['until' => 'sampai tanggal', 'reason' => 'alasan']);

        $service->suspend($user, $request->user(), Carbon::parse($data['until'], 'Asia/Jakarta')->utc(), $data['reason']);

        return back()->with('success', "{$user->name} ditangguhkan.");
    }

    public function ban(Request $request, User $user, AdminUserService $service): RedirectResponse
    {
        $data = $request->validate(['reason' => ['required', 'string', 'min:5', 'max:255']], [], ['reason' => 'alasan']);
        $service->ban($user, $request->user(), $data['reason']);

        return back()->with('success', "{$user->name} diblokir permanen.");
    }

    public function activate(Request $request, User $user, AdminUserService $service): RedirectResponse
    {
        $service->activate($user, $request->user());

        return back()->with('success', "{$user->name} aktif kembali.");
    }

    public function forceLogout(Request $request, User $user, AdminUserService $service): RedirectResponse
    {
        $service->forceLogout($user, $request->user());

        return back()->with('success', "Semua sesi {$user->name} diakhiri.");
    }

    public function resetPassword(Request $request, User $user, AdminUserService $service): RedirectResponse
    {
        $status = $service->sendPasswordReset($user, $request->user());

        return $status === Password::RESET_LINK_SENT
            ? back()->with('success', "Tautan reset password dikirim ke email {$user->name}.")
            : back()->with('error', __($status));
    }

    public function changeRole(Request $request, User $user, AdminUserService $service): RedirectResponse
    {
        $data = $request->validate(['role' => ['required', Rule::enum(UserRole::class)]], [], ['role' => 'role']);
        $service->changeRole($user, $request->user(), UserRole::from($data['role']));

        return back()->with('success', "Role {$user->name} diperbarui.");
    }
}
