<?php

use App\Support\Rules;

it('accepts one line of text and refuses control characters in it', function () {
    expect(preg_match(Rules::SINGLE_LINE, 'Zoë O\'Brien-Smith Jr.'))->toBe(1)
        ->and(preg_match(Rules::SINGLE_LINE, "two\nlines"))->toBe(0)
        ->and(preg_match(Rules::SINGLE_LINE, "tab\there"))->toBe(0)
        ->and(preg_match(Rules::SINGLE_LINE, "bell\x07"))->toBe(0)
        ->and(preg_match(Rules::SINGLE_LINE, "nul\x00byte"))->toBe(0);
});

it('lets a text area keep its line breaks and tabs but nothing else odd', function () {
    expect(preg_match(Rules::MULTI_LINE, "line one\r\nline two\tindented"))->toBe(1)
        ->and(preg_match(Rules::MULTI_LINE, "bell\x07"))->toBe(0)
        ->and(preg_match(Rules::MULTI_LINE, "escape\x1B[31m"))->toBe(0);
});

it('wants a dot in the email domain', function () {
    expect(preg_match(Rules::EMAIL_SHAPE, 'ana@example.com'))->toBe(1)
        ->and(preg_match(Rules::EMAIL_SHAPE, 'ana.reyes+trip@mail.example.ph'))->toBe(1)
        ->and(preg_match(Rules::EMAIL_SHAPE, 'ana@localhost'))->toBe(0)
        ->and(preg_match(Rules::EMAIL_SHAPE, 'ana reyes@example.com'))->toBe(0)
        ->and(preg_match(Rules::EMAIL_SHAPE, 'ana@@example.com'))->toBe(0);
});

it('builds name, email and phone rule sets with the length it is given', function () {
    expect(Rules::personName(50))->toContain('max:50', 'required')
        ->and(Rules::email(80))->toContain('max:80', 'email:rfc')
        ->and(Rules::phone())->toContain('required');
});
