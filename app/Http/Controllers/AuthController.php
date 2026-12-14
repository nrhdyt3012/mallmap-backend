<?php
namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function login(Request $r)
    {
        $r->validate(['email' => 'required|email', 'password' => 'required']);
        $u = User::where('email', strtolower($r->email))->orWhere('email', $r->email)->first();
        if (!$u || !Hash::check($r->password, $u->password)) {
            return response()->json(['message' => 'Email atau kata sandi salah'], 401);
        }
        return $this->session($u);
    }

    public function me(Request $r)
    {
        return $r->user();
    }

    public function logout(Request $r)
    {
        $r->user()->currentAccessToken()->delete();
        return ['ok' => true];
    }

    private function session(User $u): array
    {
        return ['token' => $u->createToken('app')->plainTextToken] + $u->only(['id', 'name', 'email', 'gender', 'role']);
    }
}
