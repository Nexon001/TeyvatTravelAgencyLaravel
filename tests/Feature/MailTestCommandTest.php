<?php

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;

it('sends a test email', function () {
    $this->artisan('mail:test', ['email' => 'someone@example.com'])
        ->expectsOutputToContain('accepted the message')
        ->assertSuccessful();
});

it('refuses an address that is not an address', function () {
    $this->artisan('mail:test', ['email' => 'nope'])->assertExitCode(Command::INVALID);
});

it('reports a mail server that cannot be reached instead of crashing', function () {
    config([
        'mail.default' => 'smtp',
        'mail.mailers.smtp.host' => '127.0.0.1',
        'mail.mailers.smtp.port' => 1,
    ]);
    Mail::forgetMailers();

    $this->artisan('mail:test', ['email' => 'someone@example.com'])
        ->expectsOutputToContain('could not be sent')
        ->assertFailed();
});
