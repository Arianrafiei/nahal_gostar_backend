<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    /**
     * Login with username and password.
     */
    public function login(Request $request)
    {
        $validated = $request->validate([
            'username' => [
                'required',
                'string',
            ],
            'password' => [
                'required',
                'string',
            ],
        ]);

        $user = User::where(
            'username',
            $validated['username']
        )->first();

        if (
            !$user ||
            !Hash::check($validated['password'], $user->password)
        ) {
            return ApiResponse::error(
                'نام کاربری یا رمز عبور اشتباه است.',
                401
            );
        }

        if (!$user->is_active) {
            return ApiResponse::error(
                'حساب کاربری شما غیرفعال است.',
                403
            );
        }

        $token = $user->createToken('auth-token')->plainTextToken;

        return ApiResponse::success([
            'user' => $user,
            'token' => $token,
            'token_type' => 'Bearer',
        ], 'ورود با موفقیت انجام شد.');
    }

    /**
     * Get authenticated user.
     */
    public function me(Request $request)
    {
        if (!$request->user()->is_active) {
            return ApiResponse::error('حساب کاربری شما غیرفعال است.', 403);
        }

        return ApiResponse::success(
            $request->user()->load(['organMembership.organ:id,name', 'organMembership.role.permissions']),
            'اطلاعات کاربر دریافت شد.'
        );
    }

    /**
     * Logout current user.
     */
    public function logout(Request $request)
    {
        $request->user()
            ->currentAccessToken()
            ->delete();

        return ApiResponse::success(
            null,
            'خروج با موفقیت انجام شد.'
        );
    }
}
