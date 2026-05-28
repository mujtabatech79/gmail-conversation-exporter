<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Laravel\Socialite\Facades\Socialite;
use Illuminate\Support\Facades\Log;

class GoogleAuthController extends Controller
{
    public function redirectToGoogle()
{
    return Socialite::driver('google')
        ->scopes(['https://www.googleapis.com/auth/gmail.readonly'])
        ->with(['access_type' => 'offline', 'prompt' => 'consent'])  // Force refresh_token
        ->redirect();
}

    public function handleGoogleCallback()
{
    try {
        Log::info('Google callback started');
        
        // Also use stateless here
        $googleUser = Socialite::driver('google')->stateless()->user();
        
        Log::info('Google user retrieved: ' . $googleUser->getEmail());
        
        $user = User::where('google_id', $googleUser->getId())->first();
        
        if (!$user) {
            $user = User::create([
                'google_id' => $googleUser->getId(),
                'name' => $googleUser->getName(),
                'email' => $googleUser->getEmail(),
                'avatar' => $googleUser->getAvatar(),
                'access_token' => $googleUser->token,
                'refresh_token' => $googleUser->refreshToken,
                'token_expires_at' => now()->addSeconds($googleUser->expiresIn),
            ]);
        } else {
            $user->update([
                'access_token' => $googleUser->token,
                'refresh_token' => $googleUser->refreshToken ?? $user->refresh_token,
                'token_expires_at' => now()->addSeconds($googleUser->expiresIn),
            ]);
        }
        
        Auth::login($user);
        Log::info('User logged in: ' . $user->email);
        return redirect()->route('dashboard');
        
    } catch (\Exception $e) {
        Log::error('Google Auth Error: ' . $e->getMessage());
        return redirect('/')->with('error', 'Authentication failed! ' . $e->getMessage());
    }
}
    public function logout()
    {
        Auth::logout();
        return redirect('/');
    }
}