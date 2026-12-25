<?php

namespace App\Http\Controllers\Api\V1;

use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\AuthenticateUserRequest;
use App\Http\Resources\UserResource;
use Illuminate\Http\Request;
use App\Models\User;
use Symfony\Component\HttpFoundation\Response;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    // Fungsi Login
    public function login(AuthenticateUserRequest $request)
    {
        $credentials = $request->validated();
        $user = User::where('email', $credentials['email'])->first();
        if(!$user || !Hash::check($credentials['password'], $user->password)) {
            return ApiResponse::error(
                message: 'Invalid credentials',
                status: Response::HTTP_UNAUTHORIZED
            );
        }

        $token = $user->createToken('auth_token')->plainTextToken;
        return ApiResponse::success(
            [
                'token' => $token,
                'user' => new UserResource($user)
            ],
            'Login Successfull'
        );
    }

    // Fungsi Get Profile
    public function me(Request $request)
    {
        return ApiResponse::success(
            new UserResource($request->user()),
            'User data'
        );
    }

    // Fungsi Logout
    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return ApiResponse::success(
            null,
            'Logout sucessfull'
        );
    }
}
