<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\User;

class AuthController extends Controller
{
    // Show login form
    public function showLoginForm()
    {
        return view('auth.login');
    }

    // Login user (plain text password)
    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => 'required|email',
            'password' => 'required|min:1', // plain text
        ]);

        // Find user by email
        $user = User::where('email', $credentials['email'])->first();

        // Check plain text password
        if ($user && $user->password === $credentials['password']) {
            Auth::login($user);             // manually log in
            $request->session()->regenerate();

            return redirect()->route('reports.gms'); // redirect to reports
        }

        return back()->withErrors([
            'email' => 'Invalid credentials.',
        ])->onlyInput('email');
    }

    // GMS report page (protected)
    public function gmsReport()
    {
        $data = User::where('id', 2)->first(); // example
        return view('reports.gms', ['data' => $data]);
    }

    // Logout user
    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/login');
    }
}
