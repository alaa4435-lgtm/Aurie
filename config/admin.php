<?php

/*
 * The first admin account, made by Database\Seeders\AdminSeeder. Set these in .env; never in code.
 * An empty ADMIN_PASSWORD stops the seeder in production; locally it makes a random one and prints it once.
 */
return [
    'email' => env('ADMIN_EMAIL', 'admin@aurie.test'),
    'name' => env('ADMIN_NAME', 'Aurie Admin'),
    'password' => env('ADMIN_PASSWORD'),
];
