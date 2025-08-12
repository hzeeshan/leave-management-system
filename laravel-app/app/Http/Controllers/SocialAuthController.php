<?php

namespace App\Http\Controllers;

use App\Models\User;
use Laravel\Socialite\Facades\Socialite;

class SocialAuthController extends Controller
{
    public function redirectToGoogle()
    {
        // Initialize session if not already started
        if (!session()->has('_token')) {
            session()->regenerate();
        }

        // Debug logging disabled for production
        // \Log::info('🔍 Google OAuth redirect initiated', [...]);

        try {
            // Use stateless to avoid state parameter issues
            $redirectUrl = Socialite::driver('google')->stateless()->redirect();
            // OAuth redirect created successfully
            return $redirectUrl;
        } catch (\Exception $e) {
            \Log::error('🔍 Google OAuth redirect failed', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            return redirect('/login?error=oauth_config_error');
        }
    }

    public function handleGoogleCallback()
    {
        \Log::info('🔍 /auth/google/callback route hit', [
            'url' => request()->fullUrl(),
            'query_params' => request()->query(),
            'session_id' => session()->getId(),
            'has_error' => request()->has('error'),
            'error_message' => request()->get('error'),
            'has_code' => request()->has('code')
        ]);

        // Check if Google returned an error
        if (request()->has('error')) {
            \Log::error('Google OAuth error received', [
                'error' => request()->get('error'),
                'error_description' => request()->get('error_description')
            ]);
            return redirect(url('/login?error=' . request()->get('error')));
        }

        try {
            \Log::info('🔍 Google OAuth callback initiated - attempting to get user');
            // Use stateless to match the redirect
            $googleUser = Socialite::driver('google')->stateless()->user();

            $user = User::where('google_id', $googleUser->getId())
                ->orWhere('email', $googleUser->getEmail())
                ->first();
            //dd($user);

            if ($user) {
                if (!$user->google_id) {
                    $user->update([
                        'google_id' => $googleUser->getId(),
                    ]);
                }
            } else {
                // Get default department (first one or create IT department)
                $defaultDepartment = \App\Models\Department::first() ?:
                    \App\Models\Department::create(['name' => 'IT', 'description' => 'Information Technology']);

                $user = User::create([
                    'name' => $googleUser->getName(),
                    'email' => $googleUser->getEmail(),
                    'google_id' => $googleUser->getId(),
                    // Don't store Google avatar URL - use initials instead
                    // 'avatar' => $googleUser->getAvatar(),
                    'email_verified_at' => now(),
                    'role' => 'employee',
                    'department_id' => $defaultDepartment->id,
                ]);
            }

            $token = $user->createToken('auth_token')->plainTextToken;

            \Log::info('🔍 Token created successfully, redirecting to frontend', [
                'user_id' => $user->id,
                'user_email' => $user->email,
                'token_length' => strlen($token)
            ]);

            // Redirect to Vue.js frontend with token
            return redirect(url('/auth/callback?token=' . $token));
        } catch (\Exception $e) {
            \Log::error('🔍 Google OAuth callback failed', [
                'error' => $e->getMessage(),
                'code' => $e->getCode(),
                'file' => $e->getFile(),
                'line' => $e->getLine()
            ]);

            // More specific error message
            $errorMessage = 'oauth_failed';
            if (strpos($e->getMessage(), 'state') !== false) {
                $errorMessage = 'state_mismatch';
            }

            return redirect(url('/login?error=' . $errorMessage . '&details=' . urlencode($e->getMessage())));
        }
    }
}
