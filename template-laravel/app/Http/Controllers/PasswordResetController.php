<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\View\View;

class PasswordResetController extends Controller
{
    //US15: show the form where the user writes his email
    public function showForgotForm(): View
    {
        return view('auth.forgot-password');
    }

    //US15: send the email with the link to choose a new password
    public function sendResetLink(Request $request): RedirectResponse
    {
        $request->validate([
            'email' => ['required', 'email'],
        ]);

        //Laravel creates the token, saves it in password_reset_tokens and sends the email
        Password::sendResetLink($request->only('email'));

        //same answer in every case, so nobody can find out which emails exist
        return back()->with('status', 'If this email is registered, we sent a link to choose a new password.');
    }

    //US15: show the form with the new password (the link of the email opens it)
    public function showResetForm(Request $request, string $token): View
    {
        return view('auth.reset-password', [
            'token' => $token,
            'email' => $request->query('email'),
        ]);
    }

    //US15: check the token and save the new password
    public function reset(Request $request): RedirectResponse
    {
        $request->validate([
            'token' => ['required'],
            'email' => ['required', 'email'],
            'password' => ['required', 'min:8', 'confirmed'],
        ]);

        $status = Password::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function ($user, $password) {
                //the model User hashes the password by itself (cast hashed)
                $user->password = $password;
                $user->save();
            }
        );

        if ($status === Password::PASSWORD_RESET) {
            return redirect()->route('login')->with('status', 'Your password was changed. You can log in now.');
        }

        //wrong or expired link
        return back()->withInput($request->only('email'))
            ->withErrors(['email' => 'This link is not valid or it has expired.']);
    }
}