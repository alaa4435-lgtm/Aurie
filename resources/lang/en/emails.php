<?php

/*
 * Aurie's account emails (verify email, reset password). Sent in the user's language (users.locale).
 */
return [
    'greeting' => 'Hi :name,',
    'signoff' => 'See you soon,',
    'team' => 'The Aurie team',
    'subcopy' => 'If the button does not work, copy this link into your browser:',
    'footer_link' => 'Visit Aurie',
    'expires' => 'This link works for :count minutes.',

    'verify' => [
        'subject' => 'Confirm your email for Aurie',
        'intro' => 'Welcome to Aurie. Confirm your email address to start building your first website.',
        'button' => 'Confirm email',
        'ignore' => 'If you did not create an Aurie account, you can ignore this email.',
    ],

    'reset' => [
        'subject' => 'Reset your Aurie password',
        'intro' => 'We got a request to reset the password for your Aurie account.',
        'button' => 'Choose a new password',
        'ignore' => 'If you did not ask for this, you can ignore this email. Your password stays the same.',
    ],
];
