<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AuditLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class UserController extends Controller
{
    public function __construct(private AuditLogService $auditLogService)
    {
    }

    public function index(Request $request): View
    {
        $query = User::query();
        $title = 'Daftar Pengguna Sistem';

        if ($request->filled('role')) {
            $role = $request->get('role');
            $query->where('role', $role);

            if ($role === 'operator') {
                $title = 'Kelola Operator Logistik';
            } elseif ($role === 'customer') {
                $title = 'Kelola Customer Aktif';
            } elseif ($role === 'admin') {
                $title = 'Kelola Administrator';
            }
        }

        $users = $query->latest()->get();

        return view('admin.users.index', compact('users', 'title'));
    }

    public function create(): View
    {
        return view('admin.users.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|min:6',
            'role' => 'required|in:admin,operator,customer',
        ]);

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'role' => $validated['role'],
        ]);

        $this->auditLogService->record(Auth::id(), 'CREATE', 'User', "Menambah user {$user->email} dengan role {$user->role}.");

        return redirect()->route('admin.users.index')->with('success', 'User berhasil ditambahkan.');
    }

    public function destroy(User $user): RedirectResponse
    {
        if (Auth::id() === $user->id) {
            return redirect()->route('admin.users.index')->withErrors(['user' => 'Anda tidak dapat menghapus akun sendiri.']);
        }

        $email = $user->email;
        $user->delete();

        $this->auditLogService->record(Auth::id(), 'DELETE', 'User', "Menghapus user {$email}.");

        return redirect()->route('admin.users.index')->with('success', 'User berhasil dihapus.');
    }
}
