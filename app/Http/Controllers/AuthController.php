<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\ModuleAccess;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    public function show() { return view('auth.login'); }

    public function showForgotPasswordForm()
    {
        return view('auth.forgot-password');
    }

    public function sendResetLinkEmail(Request $request)
    {
        $email = strtolower($request->validate(['email' => 'required|email'])['email']);

        // Keep the response identical for unknown and inactive accounts so an
        // attacker cannot use this endpoint to discover registered addresses.
        if (User::query()->where('email', $email)->where('is_active', true)->exists()) {
            Password::sendResetLink(['email' => $email]);
        }

        return back()->with('status', 'If an active account matches that email address, a password reset link has been sent.');
    }

    public function showResetPasswordForm(Request $request, string $token)
    {
        return view('auth.reset-password', ['token' => $token, 'email' => $request->query('email')]);
    }

    public function resetPassword(Request $request)
    {
        $credentials = $request->validate([
            'token' => 'required',
            'email' => 'required|email',
            'password' => 'required|confirmed|min:8',
        ]);
        $credentials['email'] = strtolower($credentials['email']);

        if (! User::query()->where('email', $credentials['email'])->where('is_active', true)->exists()) {
            return back()->withErrors(['email' => 'This password reset link is invalid or has expired.'])->onlyInput('email');
        }

        $status = Password::reset($credentials, function (User $user, string $password): void {
            $user->forceFill([
                'password' => Hash::make($password),
                'remember_token' => Str::random(60),
            ])->save();

            event(new PasswordReset($user));
        });

        if ($status !== Password::PASSWORD_RESET) {
            return back()->withErrors(['email' => __($status)])->onlyInput('email');
        }

        return redirect()->route('login')->with('status', 'Your password has been reset. You can now sign in.');
    }

    public function showChangePasswordForm()
    {
        return view('auth.change-password');
    }

    public function changePassword(Request $request)
    {
        $credentials = $request->validate([
            'current_password' => 'required',
            'password' => 'required|confirmed|min:8|different:current_password',
        ]);
        $user = $request->user();

        if (! Hash::check($credentials['current_password'], $user->password)) {
            return back()->withErrors(['current_password' => 'The current password is incorrect.']);
        }

        $user->forceFill([
            'password' => Hash::make($credentials['password']),
            'remember_token' => Str::random(60),
        ])->save();

        $request->session()->regenerate();

        return back()->with('success', 'Your password has been changed.');
    }

    public function login(Request $request)
    {
        $credentials=$request->validate(['email'=>'required|email','password'=>'required']);
        if (!Auth::attempt($credentials, $request->boolean('remember')) || !$request->user()->is_active) {
            Auth::logout(); return back()->withErrors(['email'=>'Invalid or inactive account.'])->onlyInput('email');
        }
        $request->session()->regenerate(); return redirect()->route(ModuleAccess::firstRoute($request->user()));
    }
    public function logout(Request $request)
    {
        Auth::logout(); $request->session()->invalidate(); $request->session()->regenerateToken(); return redirect()->route('login');
    }
}
