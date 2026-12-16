<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\LoginRequest;
use App\Http\Requests\Api\RegisterRequest;
use App\Models\Order;
use App\Models\User;
use App\Models\Wallet;
use App\Support\ApiPayload;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Laravel\Sanctum\PersonalAccessToken;

class AuthController extends Controller
{
    /**
     * Register a new student/user account and initialize their campus wallet.
     */
    public function register(RegisterRequest $request): JsonResponse
    {
        $validated = $request->validated();

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'student_id' => $validated['student_id'] ?? null,
            'phone' => $validated['phone'] ?? null,
            'department' => $validated['department'] ?? null,
            'password' => Hash::make((string) $validated['password']),
        ]);

        Wallet::firstOrCreate(
            ['user_id' => $user->id],
            ['balance' => 0],
        );

        $deviceName = trim((string) ($validated['device_name'] ?? 'android-app')) ?: 'android-app';
        $token = $user->createToken($deviceName)->plainTextToken;

        return response()->json([
            'message' => 'Registration successful.',
            'user' => ApiPayload::user($request, $user->fresh('wallet') ?? $user),
            'token' => $token,
        ], 201);
    }

    /**
     * Login using Email, Student ID, Campus ID (USEA-XXXX), or university username prefix.
     */
    public function login(LoginRequest $request): JsonResponse
    {
        $identifier = $request->identifier();
        $password = (string) $request->input('password', '');

        $user = $this->resolveUserByIdentifier($identifier);

        if ($user === null || ! Hash::check($password, $user->password)) {
            throw ValidationException::withMessages([
                'email' => ['The provided credentials are incorrect.'],
            ]);
        }

        Wallet::firstOrCreate(
            ['user_id' => $user->id],
            ['balance' => 0],
        );

        $deviceName = trim((string) ($request->input('device_name') ?? 'android-app')) ?: 'android-app';
        $token = $user->createToken($deviceName)->plainTextToken;

        return response()->json([
            'message' => 'Login successful.',
            'user' => ApiPayload::user($request, $user->fresh('wallet') ?? $user),
            'token' => $token,
        ]);
    }

    /**
     * Logout and revoke the current Sanctum token.
     */
    public function logout(Request $request): JsonResponse
    {
        $user = $request->user();
        $token = $user?->currentAccessToken();

        if ($token instanceof PersonalAccessToken) {
            $token->delete();
        }

        return response()->json(['message' => 'Logged out successfully.']);
    }

    /**
     * Return the authenticated user's profile, wallet, stats, and role metadata.
     */
    public function me(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        return response()->json(ApiPayload::user($request, $user));
    }

    /**
     * Update the authenticated user's profile fields.
     */
    public function updateProfile(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $validated = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'phone' => ['sometimes', 'nullable', 'string', 'max:40'],
            'student_id' => [
                'sometimes',
                'nullable',
                'string',
                'max:64',
                Rule::unique('users', 'student_id')->ignore($user->id),
            ],
            'department' => ['sometimes', 'nullable', 'string', 'max:120'],
            'bio' => ['sometimes', 'nullable', 'string', 'max:400'],
            'preferred_service_mode' => ['sometimes', 'nullable', 'string', Rule::in(array_keys(Order::serviceModeOptions()))],
            'preferred_pickup_slot' => ['sometimes', 'nullable', 'string', Rule::in(array_keys(Order::pickupSlotOptions()))],
        ]);

        $user->fill($validated)->save();

        return response()->json([
            'message' => 'Profile updated successfully.',
            'user' => ApiPayload::user($request, $user->fresh('wallet') ?? $user),
        ]);
    }

    /**
     * Upload or replace the authenticated user's profile photo.
     */
    public function updateAvatar(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $request->validate([
            'avatar' => ['required', 'image', 'max:4096'],
        ]);

        if ($user->avatar_path && Storage::disk('public')->exists($user->avatar_path)) {
            Storage::disk('public')->delete($user->avatar_path);
        }

        $path = $request->file('avatar')->store('avatars', 'public');
        $user->forceFill(['avatar_path' => $path])->save();

        return response()->json([
            'message' => 'Profile photo updated successfully.',
            'user' => ApiPayload::user($request, $user->fresh('wallet') ?? $user),
        ]);
    }

    private function resolveUserByIdentifier(string $identifier): ?User
    {
        if ($identifier === '') {
            return null;
        }

        $lower = strtolower($identifier);

        $byEmail = User::query()->whereRaw('LOWER(email) = ?', [$lower])->first();
        if ($byEmail !== null) {
            return $byEmail;
        }

        $byStudentId = User::query()->whereRaw('LOWER(student_id) = ?', [$lower])->first();
        if ($byStudentId !== null) {
            return $byStudentId;
        }

        if (preg_match('/^usea-0*(\d+)$/i', $identifier, $matches) === 1) {
            $byCampusId = User::find((int) $matches[1]);
            if ($byCampusId !== null) {
                return $byCampusId;
            }
        }

        if (! str_contains($lower, '@')) {
            return User::query()->whereRaw('LOWER(email) = ?', [$lower.'@university.edu'])->first();
        }

        return null;
    }
}
