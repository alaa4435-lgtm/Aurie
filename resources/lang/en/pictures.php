<?php

/*
 * "My pictures" in the workspace, and the admin's picture tools.
 */
return [
    'button' => 'My pictures',
    'upload' => 'Add a picture',
    'limits' => 'JPG, PNG or WebP, up to :max MB',
    'drop' => 'Drop the picture to add it',
    'not_picture' => 'This file is not a picture',
    'uploading' => 'Adding :name...',
    'added' => 'Added as :name',
    'deleted' => ':name deleted',
    'copy_name' => 'Copy the name',
    'copied' => 'Name copied',
    'delete' => 'Delete this picture',
    'delete_confirm' => 'Delete :name? Code that uses it will no longer show it.',
    'delete_yes' => 'Delete',
    'keep' => 'Keep',
    'starter' => 'Starter picture',
    'try_again' => 'Try again',
    'close' => 'Close',
    'errors' => [
        'missing' => 'Choose a picture to add.',
        'too_big' => ':name is :size MB. The limit is :max MB.',
        'wrong_type' => ':name is not a JPG, PNG or WebP picture.',
        'too_many' => 'You have :count pictures. Delete one first.',
        'too_many_pixels' => ':name is too large to open. Use a smaller picture.',
        'broken' => ':name could not be opened as a picture.',
        'off' => 'Adding pictures is turned off.',
        'throttled' => 'Too many pictures at once. Wait a minute.',
        'server' => 'The picture was not added. Try again.',
        'offline' => 'No connection. The picture was not added.',
    ],
    'admin' => [
        'title' => 'Pictures',
        'usage' => ':count of :max · :size MB',
        'none' => 'No pictures yet.',
        'add' => 'Add a picture to this account',
        'delete' => 'Delete :name',
        'delete_confirm' => 'Delete :name from this account? Code that uses it will no longer show it.',
        'view' => 'View :name',
    ],
];
