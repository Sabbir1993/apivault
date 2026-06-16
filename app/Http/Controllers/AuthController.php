<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules;

class AuthController extends Controller
{
    public function create()
    {
        return view('auth.login');
    }

    public function store(Request $request)
    {
        $request->merge([
            'email' => $request->email . '@sslwireless.com'
        ]);

        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
        ]);

        if (Auth::attempt($credentials, $request->boolean('remember'))) {
            $user = Auth::user();

            if (!$user->is_approved) {
                Auth::logout();
                return back()->withErrors([
                    'email' => 'Your account is pending approval by an administrator.',
                ])->withInput();
            }

            $request->session()->regenerate();

            if ($request->input('source') === 'desktop') {
                $token = $user->createToken('desktop-access')->plainTextToken;
                return view('auth.desktop_callback', ['token' => $token]);
            }

            return redirect()->intended('dashboard');
        }

        return back()->withErrors([
            'email' => 'The provided credentials do not match our records.',
        ])->withInput();
    }

    public function registerView()
    {
        return view('auth.register');
    }

    public function register(Request $request)
    {
        $request->merge([
            'email' => $request->email . '@sslwireless.com'
        ]);

        $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users'],
            'password' => [
                'required', 
                'confirmed', 
                Rules\Password::min(8)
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

        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'role' => 'User',
            'is_approved' => false,
            'password_changed_at' => now(),
        ]);

        // Create default team
        $team = $user->ownedTeams()->create([
            'name' => $user->name . "'s Team",
            'slug' => \Illuminate\Support\Str::slug($user->name . "'s Team") . '-' . $user->id,
        ]);
        $team->users()->attach($user, ['role' => 'owner']);

        // Do not login automatically
        // Auth::login($user);

        return redirect('login')->with('status', 'Registration successful! Please wait for admin approval.');
    }

    public function destroy(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect('/');
    }
}
