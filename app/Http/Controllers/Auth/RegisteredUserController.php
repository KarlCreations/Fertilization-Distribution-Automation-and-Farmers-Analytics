<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class RegisteredUserController extends Controller
{
    /**
     * Show the registration page.
     */
    public function create(): Response
    {
        return Inertia::render('auth/register');
    }

    /**
     * Handle an incoming registration request.
     *
     * @throws ValidationException
     */
    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|lowercase|email|max:255|unique:'.User::class,
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
        ]);

        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
        ]);

        event(new Registered($user));

        Auth::login($user);

        return to_route('profile.edit');
    }

    public function createFarmer(): Response
    {
        return Inertia::render('auth/register', ['farmerRegistration' => true]);
    }

    public function storeFarmer(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:'.User::class],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
        ]);

        DB::transaction(function () use ($validated): void {
            $farmerId = DB::table('erp_farmers')->insertGetId([
                'national_id' => 'PENDING-'.Str::upper(Str::random(20)),
                'full_name' => $validated['name'],
                'status' => 'pending_verification',
                'biometric_verified' => false,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            User::create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'role' => 'farmer',
                'farmer_id' => $farmerId,
                'password' => Hash::make($validated['password']),
            ]);
        });

        return to_route('login')->with('status', 'Farmer account created. Please sign in to continue.');
    }
}
