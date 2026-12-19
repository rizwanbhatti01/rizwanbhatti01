<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\ProductionGuard;
use App\Support\Roles;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function login(Request $r)
    {
        $d = $r->validate(['email' => 'required|email', 'password' => 'required|string']);
        $u = User::where('email', $d['email'])->first();
        if (!$u || !$u->active || !Hash::check($d['password'], $u->password)) {
            AuditLogger::log('auth.login_failed', 'user', null, ['email' => $d['email']]);
            return response()->json(['message' => 'Invalid credentials'], 401);
        }
        $token = $u->createToken('spa', ['*'], now()->addHours(8))->plainTextToken;
        AuditLogger::log('auth.login', 'user', $u->id, [], $u->id);
        return ['token' => $token, 'user' => $this->userPayload($u)];
    }

    public function logout(Request $r)
    {
        AuditLogger::log('auth.logout', 'user', $r->user()->id);
        $r->user()->currentAccessToken()->delete();
        return response()->noContent();
    }

    public function me(Request $r) { return $this->userPayload($r->user()); }

    private function userPayload(User $u): array
    {
        return ['id' => $u->id, 'name' => $u->name, 'email' => $u->email, 'role' => $u->role,
            'abilities' => Roles::abilities($u->role), 'mode' => ProductionGuard::status()];
    }
}
