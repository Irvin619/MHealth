<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\MentalHealthSpecialization;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function register(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', Password::defaults(), 'confirmed'],
            'role' => ['required', 'in:patient,therapist'],
            'anonymous_alias' => ['sometimes', 'nullable', 'string', 'max:255', 'unique:patients,anonymous_alias'],
            'license_number' => ['required_if:role,therapist', 'prohibited_if:role,patient', 'string', 'max:255', 'unique:therapists,license_number'],
            'specialization' => [
                'required_if:role,therapist',
                'nullable',
                'string',
                Rule::in(MentalHealthSpecialization::OPTIONS),
            ],
        ]);

        $user = DB::transaction(function () use ($validated): User {
            $user = User::create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'password' => Hash::make($validated['password']),
                'role' => $validated['role'],
            ]);

            if ($user->role === 'patient') {
                $anonymousAlias = trim((string) ($validated['anonymous_alias'] ?? ''));
                $user->patient()->create([
                    'anonymous_alias' => $anonymousAlias !== ''
                        ? $anonymousAlias
                        : 'patient-'.Str::lower(Str::random(10)),
                    'has_custom_alias' => $anonymousAlias !== '',
                ]);
            } else {
                $user->therapist()->create([
                    'license_number' => $validated['license_number'],
                    'specialization' => $validated['specialization'] ?? null,
                ]);
            }

            return $user;
        });

        $token = $user->createToken('flutter')->plainTextToken;
        $user->load(['patient.therapist.user', 'therapist']);
        if ($user->role === 'patient') {
            $user->makeHidden('user_code');
        }

        return response()->json([
            'user' => $user,
            'token' => $token,
            'token_type' => 'Bearer',
        ], 201);
    }

    public function login(Request $request): JsonResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $user = User::where('email', $credentials['email'])->first();

        if (! $user || ! Hash::check($credentials['password'], $user->password)) {
            throw ValidationException::withMessages(['email' => ['The provided credentials are incorrect.']]);
        }

        $user->load(['patient.therapist.user', 'therapist']);
        if ($user->role === 'patient') {
            $user->makeHidden('user_code');
        }

        return response()->json([
            'user' => $user,
            'token' => $user->createToken('flutter')->plainTextToken,
            'token_type' => 'Bearer',
        ]);
    }

    public function profile(Request $request): JsonResponse
    {
        $user = $request->user();
        $patient = $user->patient;
        $accountDetails = $user->role === 'patient'
            ? [
                'anonymous_alias' => $patient?->has_custom_alias
                    ? $patient->anonymous_alias
                    : null,
                'specialization' => $patient?->specialization,
            ]
            : [
                'license_number' => $user->therapist?->license_number,
                'specialization' => $user->therapist?->specialization,
            ];

        return response()->json([
            'profile' => [
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role,
                'user_code' => $user->user_code,
                ...$accountDetails,
            ],
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()?->delete();

        return response()->json(['message' => 'Logged out successfully.']);
    }
}
