<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Business;
use App\Models\BusinessMember;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class PublicWebController extends Controller
{
    /**
     * Show the public marketing landing page.
     */
    public function index(): View
    {
        return view('welcome');
    }

    /**
     * Show user login form.
     */
    public function showLogin(): View|RedirectResponse
    {
        if (Auth::guard('web')->check()) {
            return redirect()->route('profile');
        }

        return view('auth.login');
    }

    /**
     * Authenticate public application user via email.
     */
    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['nullable', 'string'],
        ]);

        $user = User::where('email', strtolower(trim($credentials['email'])))->first();

        if (!$user) {
            return back()->withErrors([
                'email' => 'No account found with this email. Please register below.',
            ])->onlyInput('email');
        }

        if (!$user->isActive()) {
            return back()->withErrors([
                'email' => 'Your account is suspended. Please contact support.',
            ])->onlyInput('email');
        }

        // Web session login
        Auth::guard('web')->login($user, $request->boolean('remember'));
        $request->session()->regenerate();

        $user->update([
            'last_login_at' => now(),
            'last_login_ip' => $request->ip(),
        ]);

        return redirect()->intended(route('profile'));
    }

    /**
     * Show user registration form.
     */
    public function showRegister(): View|RedirectResponse
    {
        if (Auth::guard('web')->check()) {
            return redirect()->route('profile');
        }

        return view('auth.register');
    }

    /**
     * Register a new business owner user account.
     */
    public function register(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:20'],
            'business_name' => ['required', 'string', 'max:150'],
            'category' => ['nullable', 'string', 'max:50'],
        ]);

        $user = User::create([
            'name' => $validated['name'],
            'email' => strtolower(trim($validated['email'])),
            'phone' => $validated['phone'] ?? null,
            'status' => 'active',
            'last_login_at' => now(),
            'last_login_ip' => $request->ip(),
        ]);

        // Create initial default business
        $business = Business::create([
            'name' => $validated['business_name'],
            'category' => $validated['category'] ?? 'Retail Store',
            'currency' => 'INR',
            'created_by' => $user->id,
        ]);

        // Associate owner membership
        BusinessMember::create([
            'business_id' => $business->id,
            'user_id' => $user->id,
            'role' => 'owner',
            'status' => 'active',
        ]);

        Auth::guard('web')->login($user);
        $request->session()->regenerate();

        return redirect()->route('profile')->with('status', 'Welcome to CashBook One! Your digital khata is ready.');
    }

    /**
     * Show authenticated user profile and business accounts.
     */
    public function profile(): View
    {
        $user = Auth::guard('web')->user();
        $businesses = $user->businesses()->withCount('members')->get();

        return view('auth.profile', compact('user', 'businesses'));
    }

    /**
     * Logout web user session.
     */
    public function logout(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home')->with('status', 'You have been logged out.');
    }
}
