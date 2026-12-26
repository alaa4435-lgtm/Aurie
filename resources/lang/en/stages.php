<?php

return [
    'stage_guide' => 'Stage Guide',
    'objective' => 'Objective',
    'concepts' => 'Concepts',
    'examples' => 'Examples',
    'requirements' => 'Requirements',
    'learning_resources' => 'Learning Resources',
    'stage' => 'Stage',
    'current_stage' => 'Current Stage',
    'completed_stages' => 'Completed Stages',
    'locked' => 'Locked',
    'completed' => 'Completed',
    'stage_0' => 'Introduction to Web Development',
    'continue_to_workspace' => 'Continue to Workspace',
    'stage_completed' => 'Stage Completed!',
    'next_stage' => 'Next Stage',
    'congratulations' => 'Congratulations!',
    'all_stages_done' => 'You have completed all stages!',

    // Guide lessons
    'lesson_number' => 'Lesson :number',
    'lessons' => 'Lessons',
    'code' => 'Code',
    'what_it_does' => 'What it does',
    'use_it' => 'Use it',
    'not_shown' => 'Not shown on the page',
    'result' => 'Result',
    'before' => 'Before',
    'after' => 'After',
    'line_by_line' => 'Line by line',
    'how_it_works' => 'How it works',
    'challenge' => 'Challenge',
    'challenge_todo' => 'Not tried yet',
    // An optional lesson (a picture): never counted
    'optional' => 'Optional',
    'challenge_done' => 'Done',
    'try_it_yourself' => 'Try it yourself',
    'run' => 'Run',
    'result_updated' => 'Result updated',
    'try_goal' => [
        'or' => 'or',
        'css_value' => 'Not yet: in :selector { }, set :property to :values.',
        'css_new' => 'Not yet: in :selector { }, pick a new value for :property.',
        'css_absent' => 'Not yet: delete the :property line from :selector { }.',
        'text' => 'Not yet: write your own words in :selector.',
        'text_value' => 'Not yet: write :values in :selector.',
        'count' => 'Not yet: the page needs at least :min :selector.',
        'attr_value' => 'Not yet: set :attribute to :values.',
        'attr_link' => 'Not yet: put a full web address in :attribute, starting with https://.',
        'task' => 'Not yet. Read the task again: :task',
    ],
    'change_first' => 'Change the code first, then press Run.',
    'write_first' => 'Write something first, then press Run.',
    'reset' => 'Reset',
    'copy' => 'Copy',
    'copied' => 'Copied',

    // Lesson player (one lesson per slide)
    'next' => 'Next',
    'previous' => 'Previous',
    'slide_of' => 'Slide :current of :total',
    'lesson_menu' => 'Lessons',
    'lesson_of' => 'Lesson :current of :total',
    'step_of' => 'Step :current of :total',
    'visited' => 'Visited',
    'lesson_parts' => 'Parts of this lesson',
    'parts' => [
        'learn' => 'Learn',
        'steps' => 'Step by step',
        'practice' => 'Your turn',
        'full_code' => 'The full code',
    ],
    'full_code_lead' => 'All the steps together: the code you just built, and what the browser shows.',
    'untitled_page' => 'Untitled page',

    // Focus player: one idea per screen, one big button at the bottom
    'focus' => [
        'close' => 'Close the guide',
        'progress' => 'Your progress in this guide',
        'start' => 'Start',
        'start_building' => 'Start building',
        'continue' => 'Continue',
        'back' => 'Back',
        'skip' => 'Skip for now',
        'next_lesson' => 'Next lesson',
        'lessons_done' => ':done of :total lessons done',
        'close_menu' => 'Close the lessons list',
        'try_success' => 'Nice! You changed the page.',
        'need_hint' => 'Need a hint?',
        'more_resources' => 'Want to learn more?',
        'start_text' => ':lessons, about :minutes minutes. One small idea per screen.',
    ],

    // Stage guide page
    'guide_page' => [
        'part_of' => 'Stage :number of :total',
        'before_you_start' => 'Before you start',
        'whole_site' => 'Each stage builds one part of your website. After the last stage, all the parts work together as one complete site.',
        'stage_zero_site' => 'Your first web page',
        'blueprint_label' => 'Where this stage sits in your website',
        'this_stage' => 'This stage',
        'lesson_count' => '{1} :count lesson|[2,*] :count lessons',
        'build_next' => 'What you will build next',
        'gate_title' => 'Ready to build',
        'gate_ready' => 'You finished the guide. Now build this step yourself.',
        'gate_heading' => 'Build the :part',
        'gate_heading_intro' => 'Build your first page',
        'gate_result_label' => 'How your result will look',
        'gate_progress' => ':done of :total challenges tried',
        'gate_open' => 'No challenges in this guide. You can go straight to the workspace.',
        'unlocked' => 'Guide finished. The build step is unlocked.',
        'workspace_soon' => 'The workspace for building this stage is coming soon.',
        'back_to_roadmap' => 'Back to roadmap',
        'pending' => 'The written guide for this part is not ready yet. You can still continue to the build step.',
        'resource_types' => [
            'docs' => 'Docs',
            'article' => 'Article',
            'video' => 'Video',
        ],
    ],
    'intro-web-dev' => [
        'title' => 'Introduction to Web Development',
        'description' => 'Learn the basics of HTML, CSS, and JavaScript before starting the project.',
    ],

    // Portfolio Stages
    'navbar' => [
        'title' => 'Navigation Bar',
    ],

    'hero' => [
        'title' => 'Hero Section',
    ],

    'about' => [
        'title' => 'About Section',
    ],

    'projects' => [
        'title' => 'Projects',
    ],

    'contact' => [
        'title' => 'Contact',
    ],

    // Landing Page Stages
    'header' => [
        'title' => 'Header',
    ],

    'features' => [
        'title' => 'Features',
    ],

    'cta' => [
        'title' => 'Sign-up Section',
    ],

    'footer' => [
        'title' => 'Footer',
    ],

    // Ready to build: three short lines per stage, what the learner builds in the workspace
    'checklist' => [
        'intro-web-dev' => [
            'Write a heading and a paragraph in `index.html`',
            'Give the heading a color in `style.css`',
            'Change the heading text with `script.js`',
        ],
        'navbar' => [
            'Create a list of links in `index.html`',
            'Put the logo and links in one row',
            'Add a background color and a hover color',
        ],
        'hero' => [
            'Add a heading, a sentence and a button in `index.html`',
            'Choose where the text sits and add space around it',
            'Give the button a hover color',
        ],
        // The landing page hero has no hover step of its own (its button comes from the header)
        'landing-page-hero' => [
            'Add the main benefit, a sentence and a button in `index.html`',
            'Give the hero a background and choose where the text sits',
            'Make the title big and keep the sentence narrow',
        ],
        'about' => [
            'Add a heading, a paragraph and your skills in `index.html`',
            'Put the skills in a row that wraps',
            'Give each skill a background and round corners',
        ],
        'projects' => [
            'Add three project cards in `index.html`',
            'Lay the cards out in a grid',
            'Make the cards stand out and change on hover',
        ],
        'contact' => [
            'Add a form with name, email and message in `index.html`',
            'Give every field a label',
            'Stack the fields and style them on focus',
        ],
        'footer' => [
            'Add a footer with links in `index.html`',
            'Add a copyright line with the year',
            'Write the current year with `script.js`',
        ],
        'header' => [
            'Add the product name and the menu in `index.html`',
            'Put them in one row',
            'Make the sign-up button stand out',
        ],
        'features' => [
            'Add three feature cards in `index.html`',
            'Give the cards a background and round corners',
            'One column on phones, three on wide screens',
        ],
        'cta' => [
            'Add a heading and an email form in `index.html`',
            'Give the section a dark background',
            'Style the button on hover and focus',
        ],
    ],

    // Ready to build: the title of the last guide screen, one per part (Stage 0 uses guide_page.gate_heading_intro)
    'gate_headings' => [
        'navbar' => 'Build the navigation bar',
        'hero' => 'Build the hero section',
        'about' => 'Build the about section',
        'projects' => 'Build the projects section',
        'contact' => 'Build the contact section',
        'footer' => 'Build the footer',
        'header' => 'Build the header',
        'features' => 'Build the features section',
        'cta' => 'Build the sign-up section',
    ],
];
