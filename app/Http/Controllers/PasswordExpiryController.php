<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use App\Models\PasswordHistory;

class PasswordExpiryController extends Controller
{
    public function show()
    {
        return view('auth.passwords.expired');
    }

    public function update(Request $request)
    {
        $request->validate([
            'current_password' => 'required|current_password',
            'password' => [
                'required', 
                'confirmed', 
                Password::min(8)
                    ->mixedCase()
                    ->symbols()
                    ->uncompromised(),
                function ($attribute, $value, $fail) {
                    // Check for sequential characters (e.g., 123, abc)
                    $sequences = ['0123456789', '9876543210', 'abcdefghijklmnopqrstuvwxyz', 'zyxwvutsrqponmlkjihgfedcba'];
                    $valueLower = strtolower($value);
                    foreach ($sequences as $seq) {
                        for ($i = 0; $i <= strlen($seq) - 3; $i++) {
                            if (str_contains($valueLower, substr($seq, $i, 3))) {
                                $fail('The password must not contain sequential characters.');
                                return;
                            }
                        }
                    }
                }
            ],
        ]);

        $user = $request->user();

        // Check password history (last 3)
        $lastPasswords = $user->passwordHistories()->latest()->take(3)->get();
        foreach ($lastPasswords as $history) {
            if (Hash::check($request->password, $history->password)) {
                return back()->withErrors(['password' => 'You cannot reuse your last 3 passwords.']);
            }
        }

        // Save old password to history
        $user->passwordHistories()->create([
            'password' => $user->password, // Store the OLD password hash
        ]);

        // Keep only last 3
        $ids = $user->passwordHistories()->latest()->take(3)->pluck('id');
        $user->passwordHistories()->whereNotIn('id', $ids)->delete();

        // Update user password
        $user->update([
            'password' => Hash::make($request->password),
            'password_changed_at' => now(),
            'force_password_change' => false,
        ]);

        return redirect()->route('dashboard')->with('status', 'Password changed successfully.');
    }
}
