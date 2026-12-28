<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

class PasswordController extends Controller
{
    // Changement de mot de passe (formulaire de la page "Mon profil")
    public function update(Request $request)
    {
        $validated = $request->validateWithBag('updatePassword', [
            'current_password' => ['required', 'current_password'],
            'password'         => ['required', Password::defaults(), 'confirmed'],
        ]);

        DB::table('users')->where('id', $request->user()->id)->update([
            'password'   => Hash::make($validated['password']),
            'updated_at' => now(),
        ]);

        return back()->with('status', 'password-updated');
    }
}
