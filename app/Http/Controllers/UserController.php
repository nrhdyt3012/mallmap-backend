<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

// Hanya superadmin (lihat routes/api.php)
class UserController extends Controller
{
    public function index()
    {
        return User::orderBy('name')->get(['id', 'name', 'email', 'gender', 'role']);
    }

    public function store(Request $r)
    {
        $d = $this->data($r);

        return response()->json(User::create($d)->only(['id', 'name', 'email', 'gender', 'role']), 201);
    }

    public function update(Request $r, User $user)
    {
        $d = $this->data($r, $user);
        // superadmin tidak bisa menurunkan perannya sendiri, jadi selalu ada minimal satu superadmin
        abort_if($user->is($r->user()) && $d['role'] !== $user->role, 422, 'Anda tidak bisa mengubah peran akun sendiri');

        if (empty($d['password'])) unset($d['password']);
        $cabutSesi = !$user->is($r->user()) && ($d['role'] !== $user->role || isset($d['password']));
        $user->update($d);
        if ($cabutSesi) $user->tokens()->delete();

        return $user->only(['id', 'name', 'email', 'gender', 'role']);
    }

    public function destroy(Request $r, User $user)
    {
        abort_if($user->is($r->user()), 422, 'Anda tidak bisa menghapus akun sendiri');
        $user->tokens()->delete();
        $user->delete();

        return ['ok' => true];
    }

    private function data(Request $r, ?User $user = null): array
    {
        $r->merge(['email' => strtolower((string) $r->input('email'))]);

        return $r->validate([
            'name' => 'required|string|max:100',
            'gender' => 'required|in:laki-laki,perempuan',
            // hanya satu superadmin: akun baru dan akun lain selalu admin
            'role' => ['required', Rule::in($user?->role === 'superadmin' ? ['superadmin'] : ['admin'])],
            'email' => ['required', 'email', 'max:190', Rule::unique('users', 'email')->ignore($user?->id)],
            'password' => [$user ? 'nullable' : 'required', 'string', 'min:8'],
        ], ['email.unique' => 'Email sudah terdaftar']);
    }
}
