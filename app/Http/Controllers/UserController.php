<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

class UserController extends Controller
{
    /**
     * Display a list of users for admin approval and management.
     */
    public function index(Request $request): Response
    {
        $this->authorizeAdmin();

        $search = $request->input('search');
        $status = $request->input('status', 'all'); // all, pending, approved

        $query = User::query()->orderBy('created_at', 'desc');

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%");
            });
        }

        if ($status === 'pending') {
            $query->where('is_approved', false);
        } elseif ($status === 'approved') {
            $query->where('is_approved', true);
        }

        $userList = $query->with('roles')->get();

        // Auto-assign role to approved users if they currently have no role assigned
        foreach ($userList as $u) {
            if ($u->is_approved && $u->roles->isEmpty()) {
                if ($u->email === 'admin@simklinik.com') {
                    $u->assignRole('super_admin');
                } else {
                    $u->assignRole('finance_staff');
                }
            }
        }

        $users = $userList->map(function ($user) {
            $roleNames = $user->getRoleNames();
            return [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'is_approved' => (bool) $user->is_approved,
                'created_at' => $user->created_at ? $user->created_at->format('d M Y H:i') : '-',
                'roles' => $roleNames,
                'role' => $roleNames->first() ?? 'finance_staff',
            ];
        });

        $pendingCount = User::where('is_approved', false)->count();

        $availableRoles = [
            ['id' => 'super_admin', 'name' => 'Super Admin (Akses Penuh)'],
            ['id' => 'finance_staff', 'name' => 'Staf Keuangan (Input Pendapatan & Pengeluaran)'],
            ['id' => 'cashier', 'name' => 'Kasir (Input Pendapatan)'],
            ['id' => 'manager', 'name' => 'Manajer (View & Approve)'],
            ['id' => 'hr_staff', 'name' => 'Staf HR & Payroll'],
            ['id' => 'doctor', 'name' => 'Dokter'],
            ['id' => 'employee', 'name' => 'Karyawan'],
        ];

        return Inertia::render('Users/Index', [
            'users' => $users,
            'filters' => [
                'search' => $search,
                'status' => $status,
            ],
            'pendingCount' => $pendingCount,
            'availableRoles' => $availableRoles,
        ]);
    }

    /**
     * Approve user account and assign selected role.
     */
    public function approve(Request $request, User $user): RedirectResponse
    {
        $this->authorizeAdmin();

        $role = $request->input('role', 'finance_staff');
        $user->syncRoles([$role]);
        $user->update(['is_approved' => true]);

        return back()->with('success', "Akun {$user->name} ({$user->email}) telah berhasil disetujui sebagai {$role}!");
    }

    /**
     * Update user role.
     */
    public function updateRole(Request $request, User $user): RedirectResponse
    {
        $this->authorizeAdmin();

        $request->validate([
            'role' => 'required|string|in:super_admin,finance_staff,cashier,manager,hr_staff,doctor,employee',
        ]);

        $newRole = $request->input('role');

        if ($user->email === 'admin@simklinik.com' && $newRole !== 'super_admin') {
            return back()->with('error', 'Peran Administrator Utama tidak dapat diubah.');
        }

        $user->syncRoles([$newRole]);

        return back()->with('success', "Peran untuk {$user->name} berhasil diperbarui menjadi {$newRole}.");
    }

    /**
     * Reject or revoke user account approval.
     */
    public function reject(User $user): RedirectResponse
    {
        $this->authorizeAdmin();

        if ($user->email === 'admin@simklinik.com') {
            return back()->with('error', 'Akun Administrator Utama tidak dapat dinonaktifkan.');
        }

        $user->update(['is_approved' => false]);

        return back()->with('success', "Akses akun {$user->name} ({$user->email}) telah dinonaktifkan.");
    }

    /**
     * Delete user account completely.
     */
    public function destroy(User $user): RedirectResponse
    {
        $this->authorizeAdmin();

        if ($user->email === 'admin@simklinik.com') {
            return back()->with('error', 'Akun Administrator Utama tidak dapat dihapus.');
        }

        $user->delete();

        return back()->with('success', "Akun {$user->name} telah dihapus.");
    }

    private function authorizeAdmin(): void
    {
        $currentUser = Auth::user();
        if ($currentUser->email !== 'admin@simklinik.com' && !$currentUser->hasRole('super_admin')) {
            abort(403, 'Akses khusus Administrator.');
        }
    }
}

