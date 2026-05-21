<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class PinController extends Controller
{
    public function showSetupForm()
    {
        if (!session()->has('auth_user_id')) {
            return redirect('/login');
        }

        return view('auth.pin-setup');
    }

    public function storePin(Request $request)
    {
        if (!session()->has('auth_user_id')) {
            return redirect('/login');
        }

        $request->validate([
            'pin' => ['required', 'string', 'min:6', 'max:6'],
        ]);

        $user = User::find(session('auth_user_id'));
        if ($user) {
            $user->pin = Hash::make($request->pin);
            $user->save();

            // Login the user
            Auth::login($user);
            session()->forget('auth_user_id');

            return redirect()->intended('/dashboard');
        }

        return redirect('/login')->with('error', 'Terjadi kesalahan, silakan login kembali.');
    }

    public function showVerifyForm()
    {
        if (!session()->has('auth_user_id')) {
            return redirect('/login');
        }

        return view('auth.pin-verify');
    }

    public function verifyPin(Request $request)
    {
        if (!session()->has('auth_user_id')) {
            return redirect('/login');
        }

        $request->validate([
            'pin' => ['required', 'string', 'min:6', 'max:6'],
        ]);

        $user = User::find(session('auth_user_id'));
        
        if ($user && Hash::check($request->pin, $user->pin)) {
            // PIN correct, login the user
            Auth::login($user);
            session()->forget('auth_user_id');

            return redirect()->intended('/dashboard');
        }

        return back()->withErrors(['pin' => 'PIN yang Anda masukkan salah.']);
    }
}
