<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use App\Models\ActivityLog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Redirect;
use Illuminate\View\View;

class ProfileController extends Controller
{
    /**
     * Display the user's profile form.
     */
    public function edit(Request $request): View
    {
        return view('profile.edit', [
            'user' => $request->user(),
        ]);
    }

    /**
     * Update the user's profile information.
     */
    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $previousEmail = $request->user()->email;
        $request->user()->fill($request->safe()->only('name', 'email'));

        if ($request->user()->isDirty('email')) {
            $request->user()->email_verified_at = null;
        }

        $request->user()->save();

        if ($request->user()->wasChanged('email')) {
            ActivityLog::record('profile.email', "Adresse e-mail changée : $previousEmail devient {$request->user()->email}");
            // A mail server problem must not undo the change.
            rescue(fn () => Mail::raw(
                "L'adresse e-mail de votre compte ".config('app.name')." vient d'être changée. Si ce n'est pas vous, prévenez votre responsable ou le support.",
                fn ($message) => $message->to($previousEmail)->subject('Votre adresse e-mail a été changée'),
            ));
        }

        return Redirect::route('profile.edit')->with('status', 'profile-updated');
    }

    /**
     * Delete the user's account.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $request->validateWithBag('userDeletion', [
            'password' => ['required', 'current_password'],
        ]);

        $user = $request->user();

        // The till keeps the name of the person who received each payment.
        if ($user->restaurant_id && ! $user->ownedRestaurant) {
            return back()->withErrors(['password' => 'Demandez au gérant de fermer votre compte.'], 'userDeletion');
        }

        // Deleting the account would also delete the restaurant and its sales.
        if ($user->ownedRestaurant?->orders()->exists()) {
            return back()->withErrors([
                'password' => 'Ce compte est lié à un restaurant qui a des ventes. Contactez le support pour le fermer.',
            ], 'userDeletion');
        }

        Auth::logout();

        $user->delete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return Redirect::to('/');
    }
}
