<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Laravel\Socialite\Facades\Socialite;
use Illuminate\Support\Str;

class SocialiteController extends Controller
{
    public function redirect()
    {
        return Socialite::driver('google')->redirect();
    }

    public function callback()
    {
        try {
            $googleUser = Socialite::driver('google')->user();
            
            $user = User::where('google_id', $googleUser->id)
                        ->orWhere('email', $googleUser->email)
                        ->first();

            if (!$user) {
                // User benar-benar baru
                $user = User::create([
                    'name' => $googleUser->name,
                    'email' => $googleUser->email,
                    'google_id' => $googleUser->id,
                    'avatar' => $googleUser->avatar,
                    'password' => Hash::make(Str::random(24)),
                ]);
            } elseif (empty($user->google_id)) {
                // User sudah ada via email (mungkin daftar manual sebelumnya), tapi belum link Google
                $user->google_id = $googleUser->id;
                $user->avatar = $user->avatar ?? $googleUser->avatar;
                $user->save();
            }

            // Simpan ID user ke session untuk proses PIN
            session(['auth_user_id' => $user->id]);

            // Cek apakah user sudah punya PIN
            if (empty($user->pin)) {
                return redirect()->route('pin.setup');
            }

            return redirect()->route('pin.verify');
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error('Google Login Error: ' . $e->getMessage(), ['trace' => $e->getTraceAsString()]);
            return redirect('/login')->with('error', 'Error: ' . $e->getMessage());
        }
    }
}
