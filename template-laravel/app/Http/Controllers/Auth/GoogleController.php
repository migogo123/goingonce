<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Administrator;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;

class GoogleController extends Controller
{
    //US16: send the user to Google to choose the account
    public function redirect()
    {
        return Socialite::driver('google')->redirect();
    }

    //US16: Google sends the user back here with the account data
    public function callback(Request $request)
    {
        try {
            $googleUser = Socialite::driver('google')->user();
        } catch (\Exception $e) {
            return redirect()->route('login')
                ->withErrors(['email' => 'Login with Google failed. Please try again.']);
        }

        //we use the email in lower case, so "Ana@mail.com" and "ana@mail.com" are the same
            $email = Str::lower($googleUser->getEmail());

            //an administrator email can not be used for a user account
            if (Administrator::whereRaw('LOWER(email) = ?', [$email])->exists()) {
                return redirect()->route('login')
                     ->withErrors(['email' => 'This email can not be used to log in with Google.']);
            }
        
            //first we look for the google_id, then for an account with the same email
            $user = User::where('google_id', $googleUser->getId())->first()
                ?? User::whereRaw('LOWER(email) = ?', [$email])->first();

        //the account was deleted: same rule as the normal login, it can not log in
        if ($user && $user->is_deleted) {
            return redirect()->route('login')
                 ->withErrors(['email' => 'This account was deleted.']);
            }

        if ($user) {
            //old account: we link it to Google, the first time only
            if (! $user->google_id) {
                $user->google_id = $googleUser->getId();
                $user->save();
            }
        } else {
            //new account: the password is random, the user never needs it
            $user = new User();
            $user->name = Str::limit($googleUser->getName() ?: Str::before($googleUser->getEmail(), '@'), 250, '');
            $user->email = $email;
            $user->google_id = $googleUser->getId();
            $user->password = Str::random(40);
            $user->save();
        }

        //log the user in and change the session id for security
        Auth::guard('web')->login($user);
        $request->session()->regenerate();

        return redirect()->route('home.index')
            ->withSuccess('You have successfully logged in with Google!');
    }
}