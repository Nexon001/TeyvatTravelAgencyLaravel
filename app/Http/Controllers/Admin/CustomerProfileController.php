<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class CustomerProfileController extends Controller
{
    public function edit(User $user): View
    {
        abort_unless($user->role === User::ROLE_CUSTOMER, 404);
        $profile = Customer::where('user_id', $user->id)->first()
            ?? Customer::whereNull('user_id')->where('email', strtolower($user->email))->first();
        $parts = preg_split('/\s+/u', trim($user->name), 2);

        return view('admin.customer-profile', compact('user', 'profile', 'parts'));
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        abort_unless($user->role === User::ROLE_CUSTOMER, 404);
        $data = $request->validate([
            'first_name' => ['required', 'string', 'max:120'],
            'last_name' => ['nullable', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:40'],
        ]);

        DB::transaction(function () use ($user, $data) {
            $name = trim($data['first_name'].' '.($data['last_name'] ?? ''));
            $profile = Customer::forContact($name, $user->email, $data['phone'] ?? null, $user->id);
            if ((int) $profile->user_id !== (int) $user->id) {
                throw ValidationException::withMessages(['first_name' => 'This contact is linked to another account.']);
            }
            $profile->update($data);
            $user->update(['name' => $name]);
        });

        return redirect()->route('admin.dashboard', ['tab' => 'customers'])->with('customer_status', 'Customer contact updated.');
    }
}
