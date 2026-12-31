<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

class AuthController extends Controller
{
    // show welcome
    public function showWelcome()
    {
        return view('welcome');
    }

    // show login form
    public function showLogin()
    {
        return view('auth.login');
    }

    // show register form
    public function showRegister()
    {
        return view('auth.register');
    }

    // handle registration
    public function register(Request $request)
    {
        $v = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|min:6|confirmed',
            'income' => 'nullable|integer|min:0',
        ]);

        if ($v->fails()) {
            return back()->withErrors($v)->withInput();
        }

        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'income' => $request->income ?? 0, // Default to 0 if not provided
        ]);

        // Regenerate session ID to prevent session fixation before authenticating
        $request->session()->regenerate();
        $request->session()->put('user_id', $user->id);
        $request->session()->put('user_name', $user->name);

        return redirect()->route('home')->with('success', __('messages.auth_register_success'));
    }

    // handle login
    public function login(Request $request)
    {
        $v = Validator::make($request->all(), [
            'email' => 'required|email',
            'password' => 'required',
        ]);

        if ($v->fails()) {
            return back()->withErrors($v)->withInput();
        }

        $user = User::where('email', $request->email)->first();

        if (! $user || ! Hash::check($request->password, $user->password)) {
            return back()->withErrors(['email' => __('messages.auth_invalid_credentials')])->withInput();
        }

        // Regenerate session ID to prevent session fixation
        $request->session()->regenerate();
        $request->session()->put('user_id', $user->id);
        $request->session()->put('user_name', $user->name);

        return redirect()->route('home')->with('success', __('messages.auth_login_success', ['name' => $user->name]));
    }

    // handle logout
    public function logout(Request $request)
    {
        $locale = $request->session()->get('locale');

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        if ($locale) {
            $request->session()->put('locale', $locale);
        }

        return redirect()->route('welcome')->with('success', __('messages.auth_logout_success'));
    }
}