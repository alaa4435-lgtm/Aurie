<?php

// The User Guide page (/guide). Every step names buttons exactly as the app shows them. No "please", no "!".
return [
    'title' => 'User Guide',
    'lead' => 'How to use Aurie, step by step: from your first account to a published website.',
    'footer_link' => 'Guide',
    'help_link' => 'Help',
    'video_title' => 'Watch Aurie in action',
    'video_text' => 'A short tour of the platform, from choosing a project to publishing it.',
    'video_fallback' => 'Your browser cannot play this video.',
    'steps_label' => 'Steps',
    'faq_label' => 'Questions and answers',
    'zoom_label' => 'Open the picture larger',
    'zoom_close' => 'Close',

    // The help sheet behind the "?" icon. It shows the sections and questions below, grouped by their 'topic';
    // a section's 'question' is its title there.
    'help' => [
        'title' => 'How Aurie works',
        'subtitle' => 'What learners ask us most.',
        'topics_label' => 'Topics',
        'topics' => [
            'all' => 'All',
            'start' => 'Start',
            'build' => 'Build',
            'publish' => 'Publish',
            'account' => 'Account',
        ],
        'open_guide' => 'Open the full guide',
    ],

    'sections' => [
        [
            'toc' => 'Account and login',
            'heading' => '1. Creating an account and logging in',
            'topic' => 'account',
            'question' => 'How do I create an account and log in?',
            'intro' => 'You need a free account to save your projects and your progress.',
            'steps' => [
                'account-open' => [
                    'text' => 'On the home page, press "Get Started".',
                    'alt' => 'The Aurie home page with the Get Started button.',
                ],
                'account-form' => [
                    'text' => 'Type your name, your email and a password of at least 8 characters, tick "I agree to", then press "Create Account". You can also press "Sign up with Google" instead.',
                    'alt' => 'The sign-up form with the Create Account button.',
                ],
                'account-confirm' => [
                    'text' => 'Open the email from Aurie and press "Confirm email"; the link works for 60 minutes. If it did not arrive, press "Resend Verification Email".',
                    'alt' => 'The Verify Email page with the Resend Verification Email button.',
                ],
                'account-login' => [
                    'text' => 'Next time, type your email and password and press "Sign In". "Forgot Your Password?" sends you a link to choose a new one.',
                    'alt' => 'The login form with the Sign In button.',
                ],
                'account-language' => [
                    'text' => 'Switch between EN and عربي at the top of any page.',
                    'alt' => 'The top of the home page with the language switcher, EN and Arabic.',
                ],
            ],
        ],
        [
            'toc' => 'My projects',
            'heading' => '2. My projects: starting a website',
            'topic' => 'start',
            'question' => 'How do I start a project?',
            'intro' => 'A project is one website that you build from the start to the end.',
            'steps' => [
                'project-new' => [
                    'text' => 'Open "My Projects" and press "New project".',
                    'alt' => 'The My Projects page with the New project button.',
                ],
                'project-template' => [
                    'text' => 'Choose a template, "Portfolio Website" or "Landing Page", and press "Select Project" on its card.',
                    'alt' => 'The New project page with the two templates and the Select Project button.',
                ],
                'project-name' => [
                    'text' => 'Give your project a name and choose the language of your website, English or Arabic. Then press "Create project".',
                    'alt' => 'The Name your project window with the project name and the website language.',
                ],
                'project-roadmap' => [
                    'text' => 'The Project Roadmap shows every stage in order. Press "Enter Stage Guide" on your current stage; the next stage opens when you finish it.',
                    'alt' => 'The Project Roadmap with the Enter Stage Guide button on the current stage.',
                ],
                'project-manage' => [
                    'text' => 'Come back to "My Projects" at any time. "Continue" opens a project, the pencil renames it and "Delete" removes it.',
                    'alt' => 'A project card with the rename pencil, the Continue button and the Delete button.',
                ],
            ],
        ],
        [
            'toc' => 'Reading a lesson',
            'heading' => '3. Stages and lessons: how to read a lesson',
            'topic' => 'start',
            'question' => 'How do I read a lesson?',
            'intro' => 'Every stage starts with a short guide: one small idea per screen.',
            'steps' => [
                'lesson-start' => [
                    'text' => 'The first screen of the guide says what you will build. Press "Start".',
                    'alt' => 'The first screen of a stage guide with the Start button.',
                ],
                'lesson-steps' => [
                    'text' => '"Step by step" builds the code a little at a time, with the code on one side and its result on the other. "The full code" then shows all of it.',
                    'alt' => 'A lesson screen with the code beside its result.',
                ],
                'lesson-turn' => [
                    'text' => 'In "Your turn", change the code and press "Run" to see what changes. Try every "Your turn" once before you build.',
                    'alt' => 'A Your turn screen with the code to change and the Run button.',
                ],
                'lesson-move' => [
                    'text' => '"Back" and the button next to it move between the screens. "Lessons" shows your progress and opens any lesson.',
                    'alt' => 'A lesson screen with the Lessons menu at the top and the two buttons at the bottom.',
                ],
            ],
        ],
        [
            'toc' => 'The workspace',
            'heading' => '4. The workspace, step by step',
            'topic' => 'build',
            'question' => 'How do I write and check my code?',
            'intro' => 'In the workspace you write the real code of one part of your website.',
            'steps' => [
                'workspace-open' => [
                    'text' => 'When you have tried every challenge, the "Ready to build" screen opens. Press "Start building" to open the workspace.',
                    'alt' => 'The last screen of a stage guide with the Start building button.',
                ],
                'workspace-overview' => [
                    'text' => 'This is the whole workspace. The numbers show its five parts.',
                    'alt' => 'The workspace with five numbers: the top bar, the files, the editor, the preview and the bottom bar.',
                    'legend' => [
                        'Top bar: go back, save, open the guide, change the language.',
                        'Files: index.html, style.css and, in some stages, script.js. Each file opens when the one before it passes.',
                        'Editor: you write your code here.',
                        'Live Preview: the result of your code.',
                        'Bottom bar: your to-do list, the AI mentor and "Check my work".',
                    ],
                ],
                'workspace-task' => [
                    'text' => 'Press the list in the bottom bar to read "Your goal" and what this file still needs. The bold item is the next one to do.',
                    'alt' => 'The open to-do list with the goal and its items, above the button that opens it.',
                ],
                'workspace-write' => [
                    'text' => 'Write your code in the editor. "Start this file again", the round arrow above it, puts the starter code back.',
                    'alt' => 'The workspace with the code editor highlighted.',
                ],
                'workspace-result' => [
                    'text' => '"Live Preview" shows your page and changes as you type.',
                    'alt' => 'The workspace with the live preview highlighted.',
                ],
                'workspace-pictures' => [
                    'text' => 'Press the picture icon to open "My pictures", then press "+" to add your own. Pictures with a peach dot are ready to use: copy a name and write it in your code.',
                    'alt' => 'The My pictures panel with the ready pictures and the + tile.',
                ],
                'workspace-help' => [
                    'text' => 'Stuck? The robot shows how many questions you have left today and opens your last answer again; "Explain" and "Hint" are next to it.',
                    'alt' => 'The bottom bar with the robot, Explain and Hint.',
                ],
                'workspace-check' => [
                    'text' => 'Press "Check my work". A red message tells you what to fix first and on which line.',
                    'alt' => 'The to-do list with a red message about a missing bracket, and the Check my work button.',
                ],
                'workspace-save' => [
                    'text' => 'Your code is saved as you type and "Saved" appears; "Save" or Ctrl+S saves it at once. The back arrow returns to the roadmap, and your code waits for you.',
                    'alt' => 'The top bar with the back arrow and the Saved button.',
                ],
                'workspace-finish' => [
                    'text' => 'When every file passes, press "Complete" to see your certificate. "Print or save as PDF" keeps a copy, and "Next stage" goes on.',
                    'alt' => 'The Stage complete window with the certificate, the Print or save as PDF button and the Next stage button.',
                ],
            ],
        ],
        [
            'toc' => 'The AI mentor',
            'heading' => '5. The AI mentor: Explain, Hint and the last answer',
            'topic' => 'build',
            'question' => 'How can the AI mentor help me?',
            'intro' => 'The AI mentor helps you understand. It never writes the code for you.',
            'steps' => [
                'mentor-explain' => [
                    'text' => 'Select a part of your code, then press "Explain". The mentor tells you what that code does.',
                    'alt' => 'The workspace with a selected line of code and the Explain button.',
                ],
                'mentor-hint' => [
                    'text' => 'Press "Hint" when you are stuck. You get up to 3 hints per stage, each one more direct than the one before.',
                    'alt' => 'The bottom bar of the workspace with the Hint button.',
                ],
                'mentor-last' => [
                    'text' => 'Press the robot to read your last answer again; this does not use a question. When "Check my work" finds something missing, the mentor also explains it in plain words.',
                    'alt' => 'The last answer of the mentor, open above the robot button.',
                ],
            ],
            'note' => 'To answer, the mentor sends your code to Google Gemini. Your name and your email are never sent.',
        ],
        [
            'toc' => 'Publishing',
            'heading' => '6. Publishing your website',
            'topic' => 'publish',
            'question' => 'How do I publish my website?',
            'intro' => 'When the last stage is done, all the parts come together as one website.',
            'steps' => [
                'publish-ready' => [
                    'text' => 'Complete the last stage and "Your website is ready" opens. Press "View full screen" to see the whole website in a new tab.',
                    'alt' => 'The Your website is ready page with the View full screen link.',
                ],
                'publish-deploy' => [
                    'text' => 'Press "Deploy Project" to put your website online at its own address. If you change your code later, press "Update my website" so visitors see the new version.',
                    'alt' => 'The Your website is ready page with the Deploy Project button.',
                ],
                'publish-share' => [
                    'text' => 'The "Live" badge appears. Press "Copy link" to share the address or "Open my website" to visit it; anyone with the link can open it.',
                    'alt' => 'A published website with the Copy link button and the Open my website button.',
                ],
            ],
        ],
        [
            'toc' => 'Certificates and profile',
            'heading' => '7. Certificates and your profile',
            'topic' => 'account',
            'question' => 'How do I find my certificates and change my profile?',
            'intro' => 'Each stage you finish gives you a certificate, and your profile collects them.',
            'steps' => [
                'profile-link' => [
                    'text' => 'On the roadmap, press "Certificate" next to a completed stage.',
                    'alt' => 'The Project Roadmap with the Certificate link on a completed stage.',
                ],
                'profile-certificate' => [
                    'text' => 'Press "Print or save as PDF" to keep a copy.',
                    'alt' => 'A certificate of completion for Sara Ahmed with the Print or save as PDF button.',
                ],
                'profile-open' => [
                    'text' => 'Press your picture at the top of the page, then "Profile".',
                    'alt' => 'The open menu under the profile picture with the Profile link.',
                ],
                'profile-visibility' => [
                    'text' => 'Your profile is private at first. Press "•••" and choose "Make profile public" to share it.',
                    'alt' => 'The profile page with the open menu and Make profile public.',
                ],
                'profile-pin' => [
                    'text' => 'In "Certificates", press "Pin" on up to 4 certificates. They show first on your profile.',
                    'alt' => 'The Certificates tab of the profile with the Pin button.',
                ],
                'profile-edit' => [
                    'text' => 'Press "Edit profile" to change your pictures, your name, your email or your password. You can also delete your account there.',
                    'alt' => 'The Edit profile page with the profile picture and the name field.',
                ],
            ],
        ],
        [
            'toc' => 'A website in Arabic',
            'heading' => '8. Building a website in Arabic',
            'topic' => 'start',
            'question' => 'How do I build a website in Arabic?',
            'intro' => 'Your website can be in Arabic even if you use Aurie in English.',
            'steps' => [
                'arabic-choose' => [
                    'text' => 'When you name a new project, choose "Arabic" under "Website language".',
                    'alt' => 'The Name your project window with Arabic chosen as the website language.',
                ],
                'arabic-page' => [
                    'text' => 'Your first page then starts with lang="ar" and dir="rtl". They tell the browser that the page is in Arabic and reads from right to left.',
                    'alt' => 'The code editor with the line that sets the page to Arabic, right to left.',
                ],
                'arabic-write' => [
                    'text' => 'Write your texts in Arabic and keep the tags in English. The preview reads from right to left.',
                    'alt' => 'Arabic text in the code editor and the same text in the preview, right to left.',
                ],
            ],
        ],
        [
            'toc' => 'On your phone',
            'heading' => '9. Aurie on your phone',
            'topic' => 'start',
            'question' => 'Can I use Aurie on my phone?',
            'intro' => 'Aurie works in the browser of your phone. For writing code, a computer is more comfortable.',
            'steps' => [
                'phone-login' => [
                    'text' => 'Open Aurie in your browser and log in with the same account.',
                    'alt' => 'The login page on a phone with the Sign In button.',
                ],
                'phone-projects' => [
                    'text' => '"My Projects" shows the same projects and the same progress.',
                    'alt' => 'The My Projects page on a phone with the New project button.',
                ],
                'phone-guide' => [
                    'text' => 'In this guide, press "Contents" to jump to any part.',
                    'alt' => 'The User Guide on a phone with the Contents button.',
                ],
            ],
        ],
        [
            'toc' => 'FAQ',
            'heading' => '10. Frequently asked questions',
            'faq' => [
                ['topic' => 'start', 'q' => 'Do I need to install anything?', 'a' => 'No. Everything happens in your browser: the lessons, the code editor and the preview.'],
                ['topic' => 'account', 'q' => 'I did not get the confirmation email.', 'a' => 'Look in your spam folder first. Then, on the "Verify Email" page, press "Resend Verification Email".'],
                ['topic' => 'build', 'q' => 'My page looks right, but a check does not pass.', 'a' => 'The checks look for the exact items in "Your to-do list". Open the list, read the item that is not ticked, and press "Hint" if you are stuck.'],
                ['topic' => 'build', 'q' => 'I used all my questions to the mentor.', 'a' => 'They come back at midnight. Until then you can still write code, press "Check my work" and complete the stage.'],
                ['topic' => 'build', 'q' => 'Can I start again?', 'a' => 'Yes. "Start this file again" puts the starter code back in one file, and "New project" starts a new website. You can have more than one project.'],
                ['topic' => 'publish', 'q' => 'Who can see my website and my profile?', 'a' => 'Your website can be opened by anyone with its link after you deploy it. Your profile is private until you make it public.'],
            ],
        ],
    ],
];
