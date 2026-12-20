<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Database\QueryException;

class ProfileController extends Controller
{
    public function show(User $user){

        if ($user->is_deleted) abort(404);

        [$rating, $count] = $user->avg_ratings();

        return view('pages.profile', [
            'user' => $user,
            'rating' => $rating,
            'number_ratings' => $count,
            'active_auctions' => $user->active_auctions()
        ]);

    }

    public function edit(User $user){
        Gate::authorize('owner',$user);

        return view('pages.edit_profile', [
            'user' => $user,
        ]);
    }

    public function update(Request $request, User $user){

        Gate::authorize('owner',$user);

        $validated=$request->validate([
            'name'=>['required','string','max:250'],
            'email'=>['required','string',Rule::unique('users', 'email')->ignore($user->id),Rule::unique('administrator', 'email'),'email'],
            'password'=>['nullable','string','min:8','confirmed'],
            'bio'=>['nullable','string','max:1000'],
            'profile_picture'=>['nullable', File::image()->max(4 * 1024)]
        ]);

        if (empty($validated['password'])) unset($validated['password']);

        if (empty($validated['profile_picture'])) unset($validated['profile_picture']);
        else{

            $oldPicture = $user->profile_picture;
            $validated['profile_picture'] = $validated['profile_picture']->store('avatars', 'public');
        }

        $user->update($validated);

        if (!empty($oldPicture)) Storage::disk('public')->delete($oldPicture);

        return redirect()->route('users.show', $user)
            ->with('success', 'Profile updated successfully!');
    }

    public function auctions(User $user){
        Gate::authorize('owner',$user);

        return view('pages.my_auctions', [
            'user' => $user,
            'my_auctions'=> $user->my_auctions()
        ]);
    }

    public function bids(User $user){
        Gate::authorize('owner', $user);

        return view('pages.my_bids', [
            'user' => $user,
            'bids' => $user->bidding_history()
        ]);
    }

    public function destroy(Request $request, User $user) {
        //only the owner can delete the account (UserPolicy)
        Gate::authorize('owner', $user);

        //users created with Google do not know their password: they write their email to confirm
            if ($user->google_id) {
                if (strtolower((string) $request->input('email')) !== strtolower($user->email)) {
                    return back()->withErrors(['email' => 'The email is not correct.'], 'deleteAccount');
                }
            } else {
                //ask for the password again to confirm that is really the user
                $request->validateWithBag('deleteAccount', [
                    'password' => ['required', 'current_password:web'],
                ]);
            }

        // mark the account as deleted
        //the database trigger (TRG10) checks BR09 and hides the personal data
        try {
            $user->is_deleted = true;
            $user->save();
        } catch (QueryException $e) {

            //the trigger blocked the deletion: take its message and show it to the user
            preg_match('/ERROR:\s+([^\n]+)/', $e->errorInfo[2] ?? '', $matches);
            $message = preg_replace('/^BR\d+:\s*/', '', $matches[1] ?? 'Your account could not be deleted.');
            return back()->withErrors(['delete' => $message], 'deleteAccount');
        }

         //log out and delete the session 
         Auth::guard('web')->logout();
         $request->session()->invalidate();
         $request->session()->regenerateToken();
     
         return redirect()->route('home.index')
             ->with('success', 'Your account was deleted.');
    }

    public function addCredit(Request $request, User $user){
        Gate::authorize('owner', $user);

        if ($user->is_deleted) abort(404);

        $validated = $request->validate([
            'amount' => ['required', 'integer', 'min:1', 'max:100000'],
        ], [
            'amount.required' => 'Please enter a credit amount.',
            'amount.integer'  => 'The credit amount must be a whole number.',
            'amount.min'      => 'You must add at least 1 credit.',
            'amount.max'      => 'You can add at most 100,000 credits per transaction.',
        ]);

        // TRG06 (tr_update_user_balance) atualiza automaticamente o saldo do utilizador.
        DB::table('credit_transaction')->insert([
            'amount'     => (int) $validated['amount'],
            'type'       => 'Deposit',
            'date'       => now(),
            'id_holder'  => $user->id,
            'id_auction' => null,
        ]);

        return redirect()->route('users.show', $user)
            ->with('success', $validated['amount'] . ' credits added to your balance!');
    }
}