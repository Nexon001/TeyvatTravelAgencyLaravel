<?php

use App\Models\Customer;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('lets the director update customer contact details', function () {
    $director = deskAdmin();
    $user = User::factory()->create(['name' => 'Ana Reyes']);

    $this->actingAs($director)->get(route('admin.dashboard', ['tab' => 'customers']))
        ->assertOk()->assertSee(route('admin.customers.profile', $user));
    $this->get(route('admin.customers.profile', $user))->assertOk()->assertSee('Ana');
    $this->put(route('admin.customers.profile.update', $user), [
        'first_name' => 'Ana Maria', 'last_name' => 'Reyes', 'phone' => '09171234567',
    ])->assertRedirect(route('admin.dashboard', ['tab' => 'customers']));

    expect($user->fresh()->name)->toBe('Ana Maria Reyes')
        ->and(Customer::where('user_id', $user->id)->first())
        ->first_name->toBe('Ana Maria')->last_name->toBe('Reyes')->phone->toBe('09171234567');
});

it('validates contact names and leaves other account types unchanged', function () {
    $director = deskAdmin();
    $user = User::factory()->create();
    $this->actingAs($director)->put(route('admin.customers.profile.update', $user), ['first_name' => ''])
        ->assertSessionHasErrors('first_name');
    $this->get(route('admin.customers.profile', $director))->assertNotFound();
    $this->put(route('admin.customers.profile.update', $director), ['first_name' => 'Changed'])->assertNotFound();
});
