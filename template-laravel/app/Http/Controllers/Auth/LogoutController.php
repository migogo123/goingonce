<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;

use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;

class LogoutController extends Controller
{
    //R103: runs when someone clicks "Logout".
    //it logs out the user or the administrator and sends them to the login page.
    public function logout(Request $request): RedirectResponse
    {
        //log out of both guards: users ('web') and administrators ('admin')
        Auth::guard('web')->logout();
        Auth::guard('admin')->logout();

        //delete the current session, so nobody can use it again
        $request->session()->invalidate();

        //create a new CSRF token for the next forms
        $request->session()->regenerateToken();

        //go back to the login page with a success message
        return redirect()->route('login')
            ->withSuccess('You have logged out successfully!');
    }
}
