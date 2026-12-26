<?php

return [

    // App\ActivityAction::label()
    'actions' => [
        'user_registered' => 'Signed up',
        'user_login' => 'Logged in',
        'user_login_failed' => 'Failed login',
        'user_logout' => 'Logged out',
        'email_verified' => 'Verified email',
        'password_reset' => 'Reset password',
        'project_created' => 'Created a project',
        'project_deleted' => 'Deleted a project',
        'project_published' => 'Deployed a website',
        'project_unpublished' => 'Stopped sharing a website',
        'guide_completed' => 'Finished a guide',
        'stage_completed' => 'Completed a stage',
        'user_suspended' => 'Suspended a user',
        'user_reactivated' => 'Reactivated a user',
        'user_deleted' => 'Deleted a user',
        'guide_updated' => 'Edited a stage guide',
        'workspace_updated' => 'Edited a stage workspace',
        'resource_added' => 'Added a resource',
        'resource_updated' => 'Edited a resource',
        'resource_deleted' => 'Deleted a resource',
        'settings_updated' => 'Changed the settings',
        'picture_settings_updated' => 'Changed the picture settings',
        'picture_added' => 'Added a picture',
        'picture_deleted' => 'Deleted a picture',
        'profile_updated' => 'Updated the profile',
    ],

    // App\ActivityAction::sentence(): :user did it, :target is the account it was done to
    'sentences' => [
        'user_registered' => ':user signed up',
        'user_login' => ':user logged in',
        'user_login_failed' => 'Failed login: :target',
        'user_logout' => ':user logged out',
        'email_verified' => ':user verified their email',
        'password_reset' => ':user reset their password',
        'project_created' => ':user created a project',
        'project_deleted' => ':user deleted a project',
        'project_published' => ':user deployed a website',
        'project_unpublished' => ':user stopped sharing a website',
        'guide_completed' => ':user finished a guide',
        'stage_completed' => ':user completed a stage',
        'user_suspended' => ':user suspended :target',
        'user_reactivated' => ':user reactivated :target',
        'user_deleted' => ':user deleted the account :target',
        'guide_updated' => ':user edited guide text',
        'workspace_updated' => ':user edited a stage workspace',
        'resource_added' => ':user added a resource',
        'resource_updated' => ':user saved resources',
        'resource_deleted' => ':user deleted a resource',
        'settings_updated' => ':user changed the settings',
        'picture_settings_updated' => ':user changed the picture settings',
        'picture_added' => ':user added a picture to a learner account',
        'picture_deleted' => ':user deleted a picture from a learner account',
        'profile_updated' => ':user updated their profile',
    ],

    'portfolio' => [
        'name' => 'Portfolio Website',
        'description' => 'Build your personal website to showcase your skills and projects.',
    ],

    'landing_page' => [
        'name' => 'Landing Page',
        'description' => 'Build a professional landing page for a product or service.',
    ],
];
