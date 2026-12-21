<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function edit(Request $request): View
    {
        return view('account.profile', [
            'customer' => $request->user()->ensureCustomer(),
        ]);
    }

    /** Name and phone. The email is the login, so it is not changed here. */
    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'phone' => ['nullable', 'string', 'max:40', 'regex:/^[0-9+().\s\-]{7,40}$/'],
        ], [
            'phone.regex' => 'Use digits, spaces, + or - (7 to 40 characters).',
        ]);

        $user = $request->user();
        $name = trim($data['name']);

        DB::transaction(function () use ($user, $name, $data) {
            $user->update(['name' => $name]);

            $user->ensureCustomer()->update([
                ...Customer::splitName($name),
                'phone' => filled($data['phone'] ?? null) ? trim($data['phone']) : null,
            ]);
        });

        return redirect()->route('account.profile')->with('account_status', 'Your details are saved.');
    }

    /** FR-02: change the password after confirming the current one. */
    public function updatePassword(Request $request): RedirectResponse
    {
        $data = $request->validateWithBag('password', [
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', Password::min(8), 'different:current_password'],
        ], [
            'current_password.current_password' => 'That is not your current password.',
            'password.different' => 'Choose a password you have not used on this account just now.',
        ]);

        $user = $request->user();
        $user->forceFill([
            'password' => $data['password'], // hashed by the model cast
            'remember_token' => Str::random(60), // ends any "remember me" login on other devices
        ])->save();

        $request->session()->regenerate();

        return redirect()->route('account.profile')->with('account_status', 'Your password is changed.');
    }
}
