<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;

class ForgotPasswordController extends Controller
{
    public function showLinkRequestForm() { return view('auth.passwords.email'); }

    public function sendResetLinkEmail(Request $request)
    {
        $request->validate(['email' => 'required|string|email']);
        Password::sendResetLink($request->only('email'));

        // Avoid revealing whether an email address belongs to an account.
        return back()->with('status', 'If this account exists, a password reset link has been sent.');
    }
}
