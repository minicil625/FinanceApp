<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Expense;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class ProfileController extends Controller
{
    // Show profile edit form
    public function edit(Request $request)
    {
        $user = $request->user();
        $categories = $user->ensureDefaultCategories();

        return view('profile.edit', compact('user', 'categories'));
    }

    // Update personal information (name, email)
    public function updatePersonal(Request $request)
    {
        $user = $request->user();

        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email,' . $user->id,
        ]);

        if ($validator->fails()) {
            return back()->withErrors($validator)->withInput();
        }

        $user->name = $request->name;
        $user->email = $request->email;

        if ($user->isDirty('email')) {
            $user->email_verified_at = null;
        }

        $user->save();

        return redirect()->route('profile.edit')->with('success', __('messages.profile_updated_success'));
    }

    // Update financial settings (income, savings)
    public function updateFinancial(Request $request)
    {
        $user = $request->user();

        $validator = Validator::make($request->all(), [
            'income' => 'required|integer|min:0',
            'savings_percentage' => 'required|integer|min:0|max:100',
        ]);

        if ($validator->fails()) {
            return back()->withErrors($validator)->withInput();
        }

        $user->income = $request->income;
        $user->savings_percentage = $request->savings_percentage;
        $user->save();

        return redirect()->route('profile.edit')->with('success', __('messages.profile_updated_success'));
    }

    // Update category budget allocations (supports unlimited custom categories)
    public function updateCategories(Request $request)
    {
        $user = $request->user();
        $categories = $user->ensureDefaultCategories();

        $budgets = $request->input('budgets', []);

        if (!is_array($budgets) || empty($budgets)) {
            return back()->withErrors([
                'budget_total' => __('messages.category_total_error'),
            ])->withInput();
        }

        $rules = [];
        foreach ($categories as $cat) {
            $rules['budgets.' . $cat->id] = 'required|integer|min:0|max:100';
        }

        $validator = Validator::make($request->all(), $rules);

        if ($validator->fails()) {
            return back()->withErrors($validator)->withInput();
        }

        $total = 0;
        foreach ($categories as $cat) {
            $total += (int) ($budgets[$cat->id] ?? 0);
        }

        if ($total !== 100) {
            return back()->withErrors([
                'budget_total' => __('messages.category_total_error') . ' (' . $total . '%)',
            ])->withInput();
        }

        foreach ($categories as $cat) {
            $pct = (int) $budgets[$cat->id];
            $cat->budget_percentage = $pct;
            $cat->save();

            // Keep legacy columns in sync for built-in slugs if present
            if (in_array($cat->slug, ['transportation', 'food', 'home_utilities', 'entertainment'], true)) {
                $user->{'budget_' . $cat->slug} = $pct;
            }
        }
        $user->save();

        return redirect()->route('profile.edit')->with('success', __('messages.profile_updated_success'));
    }

    // Create a new custom category
    public function storeCategory(Request $request)
    {
        $user = $request->user();
        $existing = $user->ensureDefaultCategories();

        $data = $request->validate([
            'category_name' => 'required|string|max:60',
            'category_color' => ['required', Rule::in(array_keys(Category::COLOR_STYLES))],
            'category_icon' => ['required', Rule::in(array_keys(Category::ICON_PATHS))],
        ]);

        $user->categories()->create([
            'name' => trim($data['category_name']),
            'slug' => Category::makeUniqueSlug($user->id, $data['category_name']),
            'color' => $data['category_color'],
            'icon' => $data['category_icon'],
            'budget_percentage' => 0,
            'sort_order' => ($existing->max('sort_order') ?? 0) + 1,
        ]);

        return redirect()->route('profile.edit')->with('success', __('messages.category_added_success'));
    }

    // Delete a custom/existing category safely (reassigns expenses & budget percentage)
    public function destroyCategory(Request $request, Category $category)
    {
        Gate::authorize('delete', $category);

        $user = $request->user();
        $others = $user->categories()->where('id', '!=', $category->id)->get();

        if ($others->isEmpty()) {
            return redirect()->route('profile.edit')->with('error', __('messages.category_cannot_delete_last'));
        }

        $fallback = $others->first();

        // Reassign any expenses in the deleted category to the fallback category
        Expense::where('user_id', $user->id)
            ->where(function ($q) use ($category) {
                $q->where('category_id', $category->id)
                  ->orWhere('category', $category->slug);
            })
            ->update([
                'category_id' => $fallback->id,
                'category' => $fallback->slug,
            ]);

        // Transfer budget allocation so the user's categories still sum to 100%
        if ($category->budget_percentage > 0) {
            $fallback->budget_percentage = min(100, $fallback->budget_percentage + $category->budget_percentage);
            $fallback->save();
        }

        $category->delete();

        return redirect()->route('profile.edit')->with('success', __('messages.category_deleted_success'));
    }

    // Update password
    public function updatePassword(Request $request)
    {
        $user = $request->user();

        $validator = Validator::make($request->all(), [
            'current_password' => 'required',
            'new_password' => 'required|min:6|confirmed',
        ]);

        if ($validator->fails()) {
            return back()->withErrors($validator)->withInput();
        }

        if (!Hash::check($request->current_password, $user->password)) {
            return back()->withErrors(['current_password' => __('messages.current_password_incorrect')])->withInput();
        }

        $user->password = Hash::make($request->new_password);
        $user->save();

        return redirect()->route('profile.edit')->with('success', __('messages.password_updated_success'));
    }
}