<?php

use App\Models\Booking;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('exports all matching bookings across pages as a CSV', function () {
    Booking::factory()->count(17)->create(['nation' => 'liyue', 'check_in' => '2035-06-10']);
    Booking::factory()->create(['nation' => 'natlan', 'check_in' => '2035-06-10']);
    Booking::factory()->create(['nation' => 'liyue', 'check_in' => '2035-07-10']);

    $response = $this->actingAs(deskAdmin())->get(route('admin.bookings.export', [
        'bnation' => 'liyue', 'bfrom' => '2035-06-01', 'bto' => '2035-06-30',
    ]))->assertOk()->assertHeader('Content-Type', 'text/csv; charset=UTF-8');

    $stream = fopen('php://memory', 'r+');
    fwrite($stream, $response->streamedContent());
    rewind($stream);
    $header = fgetcsv($stream, escape: '');
    $rows = [];
    while (($row = fgetcsv($stream, escape: '')) !== false) {
        $rows[] = $row;
    }
    fclose($stream);

    expect($header[0])->toBe('Reference')
        ->and($rows)->toHaveCount(17)
        ->and(array_unique(array_column($rows, 3)))->toBe(['liyue']);
});

it('exports a header when no bookings match', function () {
    $response = $this->actingAs(deskAdmin())->get(route('admin.bookings.export', ['bnation' => 'natlan']))
        ->assertOk();
    expect(trim($response->streamedContent()))->toStartWith('Reference,');
});
