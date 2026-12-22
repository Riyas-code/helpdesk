<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class TokenController extends Controller
{
    public const ABILITIES = ['tickets:read', 'tickets:write', 'comments:write'];

    public function store(Request $request)
    {
        $data = $request->validate([
            'email'       => ['required', 'email'],
            'password'    => ['required', 'string'],
            'device_name' => ['required', 'string', 'max:100'],
            'abilities'   => ['sometimes', 'array', 'min:1'],
            'abilities.*' => ['string', Rule::in(self::ABILITIES)],
        ]);

        $user = User::where('email', $data['email'])->first();

        if (! $user || ! Hash::check($data['password'], $user->password)) {
            throw ValidationException::withMessages([
                'email' => ['The provided credentials are incorrect.'],
            ]);
        }

        abort_if($user->organization_id === null, 403, 'Your account is not linked to an organization.');

        $abilities = $data['abilities'] ?? self::ABILITIES;

        $token = $user->createToken(
            $data['device_name'],
            $abilities,
            now()->addDays(config('helpdesk.token_ttl_days'))
        );

        return response()->json([
            'token'      => $token->plainTextToken,
            'abilities'  => $abilities,
            'expires_at' => $token->accessToken->expires_at->toIso8601String(),
        ]);
    }

    public function destroy(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return response()->noContent();
    }
}