<?php

use App\Mail\OtpMail;

// Unit tests — pure mailable logic, no database or mail transport needed.

test('email verification mail uses the verification subject', function () {
    $mail = new OtpMail('123456', 'email_verification');
    expect($mail->envelope()->subject)->toBe('Verify your AdminView account');
});

test('password reset mail uses the reset subject', function () {
    $mail = new OtpMail('123456', 'password_reset');
    expect($mail->envelope()->subject)->toBe('AdminView password reset code');
});

test('two factor mail uses the login code subject', function () {
    $mail = new OtpMail('123456', 'two_factor');
    expect($mail->envelope()->subject)->toBe('AdminView login code');
});

test('unknown type falls back to the default subject', function () {
    $mail = new OtpMail('123456', 'something_else');
    expect($mail->envelope()->subject)->toBe('Your AdminView code');
});

test('mail content renders the otp email view', function () {
    $mail = new OtpMail('123456', 'two_factor');
    expect($mail->content()->view)->toBe('emails.otp');
});

test('mail exposes the otp and type it was built with', function () {
    $mail = new OtpMail('987654', 'password_reset');
    expect($mail->otp)->toBe('987654')
        ->and($mail->type)->toBe('password_reset');
});
