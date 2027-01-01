<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;

class ForgotPasswordController extends Controller
{
    public function create()
    {
        return view('auth.forgot-password');
    }

    /**
     * Send a reset link using Laravel's password broker. The response is
     * deliberately identical whether or not the email exists, so the flow
     * cannot be used to probe which addresses have accounts.
     */
    public function store(Request $request)
    {
        $request->validate([
            'email' => ['required', 'email'],
        ]);

        $user = User::where('email', $request->email)->first();

        if ($user) {
            $token = Password::createToken($user);
            $user->sendPasswordResetNotification($token);

            // Local development convenience: the prototype uses the log mail
            // driver (no SMTP server), so the emailed link would otherwise be
            // buried in the log file. Surfacing it on-screen is gated to the
            // local environment only — in production the link travels by email.
            if (app()->environment('local') && config('mail.default') === 'log') {
                return back()
                    ->with('status', 'If an account exists for that email address, a password reset link is on its way.')
                    ->with('dev_reset_url', route('password.reset', ['token' => $token, 'email' => $user->email]));
            }
        }

        return back()->with('status', 'If an account exists for that email address, a password reset link is on its way.');
    }
}
