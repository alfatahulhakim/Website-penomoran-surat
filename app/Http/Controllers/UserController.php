<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\NomorSuratService;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(): View
    {
        return view('master.users', ['users' => User::query()->orderBy('name')->paginate(15)]);
    }

    public function store(Request $request, NomorSuratService $service): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::defaults()],
            'role' => ['required', 'in:super_admin,operator'],
            'can_backdate' => ['nullable', 'boolean'],
        ]);
        $data['password'] = Hash::make($data['password']);
        $data['can_backdate'] = (bool) ($data['can_backdate'] ?? false);
        $user = User::query()->create($data);
        $service->audit($request->user(), 'pengguna_dibuat', null, ['user_id' => $user->id, 'role' => $user->role]);

        return back()->with('success', 'Pengguna berhasil ditambahkan.');
    }

    public function destroy(User $user, Request $request, NomorSuratService $service): RedirectResponse
    {
        abort_if($user->is($request->user()), 422, 'Akun yang sedang digunakan tidak dapat dihapus.');
        $service->audit($request->user(), 'pengguna_dihapus', null, ['user_id' => $user->id]);
        $user->delete();

        return back()->with('success', 'Pengguna dihapus.');
    }
}
