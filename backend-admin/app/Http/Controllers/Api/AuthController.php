<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function login(Request $request)
    {
        $request->validate([
            'email' => 'required|string',
            'password' => 'required',
            'device_name' => 'required',
        ]);

        $login = $request->email;
        $user = User::with(['roleRelation', 'division'])
            ->where(function ($query) use ($login) {
                $query->where('email', $login)
                      ->orWhere('username', $login);
            })
            ->first();

        if (! $user || ! Hash::check($request->password, $user->password)) {
            throw ValidationException::withMessages([
                'email' => ['Kredensial yang diberikan salah.'],
            ]);
        }

        $token = $user->createToken($request->device_name)->plainTextToken;

        $userArray = $user->toArray();
        $userArray['role'] = $user->roleRelation;

        return response()->json([
            'message' => 'Login berhasil',
            'token' => $token,
            'user' => $userArray,
        ]);
    }

    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json(['message' => 'Logout berhasil']);
    }

    public function updateProfile(Request $request)
    {
        $user = $request->user();
        
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => ['required', 'string', 'email', 'max:255', \Illuminate\Validation\Rule::unique('users')->ignore($user->id)],
            'password' => 'nullable|string|min:8',
        ]);

        if (!empty($validated['password'])) {
            $validated['password'] = Hash::make($validated['password']);
        } else {
            unset($validated['password']);
        }

        $validated['full_name'] = $validated['name'];
        unset($validated['name']);

        $user->update($validated);

        $user->load(['roleRelation', 'division']);
        
        $userArray = $user->toArray();
        $userArray['role'] = $user->roleRelation;

        return response()->json([
            'success' => true,
            'message' => 'Profil berhasil diperbarui',
            'user' => $userArray,
        ]);
    }
}
