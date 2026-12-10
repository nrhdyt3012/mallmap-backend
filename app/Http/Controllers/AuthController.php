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
        $u = User::where('email', $r->email)->first();
        if (!$u || !Hash::check($r->password, $u->password)) {
            return response()->json(['message' => 'Email atau kata sandi salah'], 401);
        }
        return ['token' => $u->createToken('admin')->plainTextToken, 'name' => $u->name];
    }

    public function logout(Request $r)
    {
        $r->user()->currentAccessToken()->delete();
        return ['ok' => true];
    }
}