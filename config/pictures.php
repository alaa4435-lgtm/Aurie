<?php

/*
 * Learner pictures ("My pictures" in the workspace). The admin Settings page can change the switch,
 * the size and the count (App\Support\PictureSettings); these are the defaults.
 */
return [
    // Picture uploads on or off
    'enabled' => (bool) env('PICTURES_ENABLED', true),

    // Largest picture a learner may upload, in MB (the admin may choose 1 to 20)
    'max_mb' => (int) env('PICTURES_MAX_MB', 10),

    // Pictures per learner (starter pictures are not counted; the admin may choose 1 to 50)
    'max_count' => (int) env('PICTURES_MAX_COUNT', 15),

    // The longest side after re-encoding, in pixels
    'max_side' => 1920,

    // Encoder quality for JPG and WebP (0 to 100)
    'quality' => 82,

    // Private disk and folder of the stored pictures (never public: served by PictureFileController)
    'disk' => 'local',
    'folder' => 'pictures',

    // Ready-made starter photos (in public/, names start with "starter-", JPG or WebP): shown in My pictures
    // with the starter dot, beside the drawn starter backgrounds in images/starter, never counted
    'starter_photos_folder' => 'images/starter/photos',

    // Uploads per minute per user
    'uploads_per_minute' => 20,
];
