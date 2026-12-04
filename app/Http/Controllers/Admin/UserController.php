<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class UserController extends Controller
{
    public function index()
    {
        $users = User::withCount(['assignedTasks as open_tasks_count' => fn ($q) => $q->where('status', '!=', 'Selesai')])
            ->orderBy('role')
            ->orderBy('name')
            ->paginate(15);

        return view('admin.users.index', compact('users'));
    }

    public function create()
    {
        return view('admin.users.form', ['user' => null]);
    }

    public function store(Request $request)
    {
        User::create($request->validate($this->rules()));

        return redirect()->route('admin.users.index')->with('success', 'User berhasil ditambahkan!');
    }

    public function edit(User $user)
    {
        return view('admin.users.form', compact('user'));
    }

    public function update(Request $request, User $user)
    {
        $validated = $request->validate($this->rules($user));

        // Admin tidak boleh menurunkan role dirinya sendiri, supaya tidak terkunci dari halaman admin
        if ($user->is(Auth::user()) && $validated['role'] !== 'admin') {
            return back()->withInput()->withErrors(['role' => 'Anda tidak bisa mengubah role akun Anda sendiri.']);
        }

        // Password kosong = tidak diubah
        if (blank($validated['password'] ?? null)) {
            unset($validated['password']);
        }

        $user->update($validated);

        return redirect()->route('admin.users.index')->with('success', 'User berhasil diperbarui!');
    }

    public function toggleActive(User $user)
    {
        if ($user->is(Auth::user())) {
            return back()->withErrors(['user' => 'Anda tidak bisa menonaktifkan akun Anda sendiri.']);
        }

        $user->update(['is_active' => ! $user->is_active]);

        return back()->with('success', $user->is_active
            ? "{$user->name} diaktifkan kembali."
            : "{$user->name} dinonaktifkan dan tidak bisa login.");
    }

    private function rules(?User $user = null): array
    {
        return [
            'name' => 'required|string|max:255',
            'email' => ['required', 'email', 'max:255', Rule::unique('users')->ignore($user)],
            'role' => 'required|in:admin,sales,collection',
            // Wajib saat membuat user, opsional saat edit (untuk reset password)
            'password' => [$user ? 'nullable' : 'required', 'confirmed', Password::min(8)],
        ];
    }
}
