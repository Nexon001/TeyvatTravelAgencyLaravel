<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;
use Throwable;

class SendTestMail extends Command
{
    protected $signature = 'mail:test {email : The address to send the test message to}';

    protected $description = 'Send a test email, to check the MAIL_ settings in .env';

    public function handle(): int
    {
        $email = (string) $this->argument('email');

        if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->error('"'.$email.'" is not a valid email address.');

            return self::INVALID;
        }

        $mailer = (string) config('mail.default');
        $host = config("mail.mailers.$mailer.host");

        $this->line('Mailer: '.$mailer.($host ? ' ('.$host.':'.config("mail.mailers.$mailer.port").')' : ''));
        $this->line('From:   '.config('mail.from.name').' <'.config('mail.from.address').'>');

        try {
            Mail::raw(
                'This is a test email from '.config('app.name').".\n\nIf you can read it, the email settings work.",
                fn ($message) => $message->to($email)->subject('Test email from '.config('app.name')),
            );
        } catch (Throwable $e) {
            $this->error('The email could not be sent: '.$e->getMessage());
            $this->line('Check the MAIL_ lines in .env (docs/MAIL_SETUP.md), then run `php artisan config:clear` and try again.');

            return self::FAILURE;
        }

        $this->info($mailer === 'log'
            ? 'Done. MAIL_MAILER is "log", so the email was written to storage/logs/laravel.log instead of being sent.'
            : 'The mail server accepted the message for '.$email.'. Check the inbox (and the spam folder).');

        return self::SUCCESS;
    }
}
