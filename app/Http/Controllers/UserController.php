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

        $users = $query->get()->map(function ($user) {
            return [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'is_approved' => (bool) $user->is_approved,
                'created_at' => $user->created_at ? $user->created_at->format('d M Y H:i') : '-',
                'roles' => $user->roles->pluck('name'),
            ];
        });

        $pendingCount = User::where('is_approved', false)->count();

        return Inertia::render('Users/Index', [
            'users' => $users,
            'filters' => [
                'search' => $search,
                'status' => $status,
            ],
            'pendingCount' => $pendingCount,
        ]);
    }

    /**
     * Approve user account.
     */
    public function approve(User $user): RedirectResponse
    {
        $this->authorizeAdmin();

        $user->update(['is_approved' => true]);

        return back()->with('success', "Akun {$user->name} ({$user->email}) telah berhasil disetujui!");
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
