<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

class ProfileController extends Controller
{
    // Show profile edit form
    public function edit()
    {
        $user = User::find(session('user_id'));
        
        if (!$user) {
            return redirect()->route('login')->with('error', 'Please login first.');
        }

        return view('profile.edit', compact('user'));
    }

    // Update profile
    public function update(Request $request)
    {
        $user = User::find(session('user_id'));
        
        if (!$user) {
            return redirect()->route('login')->with('error', 'Please login first.');
        }

        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email,' . $user->id,
            'current_password' => 'nullable|required_with:new_password',
            'new_password' => 'nullable|min:6|confirmed',
            'income' => 'required|integer|min:0',
            'savings_percentage' => 'required|integer|min:0|max:100',
            'budget_transportation' => 'nullable|integer|min:0|max:100',
            'budget_food' => 'nullable|integer|min:0|max:100',
            'budget_home_utilities' => 'nullable|integer|min:0|max:100',
            'budget_entertainment' => 'nullable|integer|min:0|max:100',
        ]);

        if ($validator->fails()) {
            return back()->withErrors($validator)->withInput();
        }

        // Validate that category budgets sum to 100 if provided
        if ($request->has('budget_transportation') && 
            $request->has('budget_food') && 
            $request->has('budget_home_utilities') && 
            $request->has('budget_entertainment')) {
            
            $total = $request->budget_transportation + 
                    $request->budget_food + 
                    $request->budget_home_utilities + 
                    $request->budget_entertainment;
            
            if ($total != 100) {
                return back()->withErrors([
                    'budget_total' => 'Category budget percentages must total exactly 100%. Current total: ' . $total . '%'
                ])->withInput();
            }
        }

        // Check current password if user wants to change password
        if ($request->filled('current_password')) {
            if (!Hash::check($request->current_password, $user->password)) {
                return back()->withErrors(['current_password' => __('messages.current_password_incorrect')])->withInput();
            }
        }

        // Update user data
        $user->name = $request->name;
        $user->email = $request->email;
        $user->income = $request->income;
        $user->savings_percentage = $request->savings_percentage;

        // Update category budgets if provided
        if ($request->has('budget_transportation')) {
            $user->budget_transportation = $request->budget_transportation;
        }
        if ($request->has('budget_food')) {
            $user->budget_food = $request->budget_food;
        }
        if ($request->has('budget_home_utilities')) {
            $user->budget_home_utilities = $request->budget_home_utilities;
        }
        if ($request->has('budget_entertainment')) {
            $user->budget_entertainment = $request->budget_entertainment;
        }

        // Update password if provided
        if ($request->filled('new_password')) {
            $user->password = Hash::make($request->new_password);
        }

        $user->save();

        // Update session name if changed
        session(['user_name' => $user->name]);

        return redirect()->route('profile.edit')->with('success', __('messages.profile_updated_success'));
    }
}