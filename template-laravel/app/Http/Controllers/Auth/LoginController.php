<?php
 
namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;

use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class LoginController extends Controller
{
    /**
     *R101: shows the login form.
     *only visitors can see it: users and admins who are already logged in
     *are sent away by the 'guest:web,admin' middleware in the route.
     */
    public function showLoginForm(): View
    {
        return view('auth.login');
    }

    /**
    *R102: handles the login of a user or an administrator.
    *they are in different tables, so we try the admin guard first and then the web guard.
    */
    public function authenticate(Request $request): RedirectResponse
    {
        //check that the email and the password were sent
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
        ]);

        //1) try to log in as an administrator (administrator table)
        if (Auth::guard('admin')->attempt($credentials)) {
            //new session ID, to prevent session fixation
            $request->session()->regenerate();

            return redirect()->route('admin.dashboard');
        }

        //2) try to log in as a normal user (users table), only if the account is not deleted
        //(attempt() adds 'is_deleted' => false to the search)
        if (Auth::guard('web')->attempt([...$credentials, 'is_deleted' => false])) {
            $request->session()->regenerate();

            //go back to the page the user wanted to open before the login, or to the home page
            return redirect()->intended(route('home.index'));
        }

        //3) login failed: go back to the form with an error, keeping only the email
        return back()->withErrors([
            'email' => 'The provided credentials do not match our records.',
        ])->onlyInput('email');
    }
}
