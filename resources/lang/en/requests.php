<?php

return [
    'store_project' => [
        'template_id.required' => 'Choose a website type first.',
        'template_id.integer' => 'The selected website type is invalid.',
        'template_id.exists' => 'The selected template is not available.',
        'title.required' => 'Enter a project name.',
        'title.string' => 'The project name must be text.',
        'title.max' => 'The project name must not exceed 255 characters.',
        'site_language.in' => 'Choose English or Arabic for the website.',
    ],
    'contact_message' => [
        'first_name.required' => 'Enter your first name.',
        'first_name.max' => 'Your first name must not exceed 100 characters.',
        'last_name.required' => 'Enter your last name.',
        'last_name.max' => 'Your last name must not exceed 100 characters.',
        'email.required' => 'Enter your email so we can reply.',
        'email.email' => 'Enter a valid email address.',
        'email.max' => 'The email must not exceed 255 characters.',
        'message.required' => 'Write your message.',
        'message.min' => 'Your message must be at least 10 characters.',
        'message.max' => 'Your message must not exceed 5000 characters.',
    ],
    'update_project' => [
        'title.required' => 'Enter a project name.',
        'title.string' => 'The project name must be text.',
        'title.max' => 'The project name must not exceed 255 characters.',
    ],
];
