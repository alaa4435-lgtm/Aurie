<?php

// The Admin Guide (/admin/guide), for admins only. Every step names buttons exactly as the admin area shows them (admin.php).
// A step's key names its picture and its places: App\Support\AdminGuide. Shared labels are in guide.php.
return [
    'title' => 'Admin Guide',
    'lead' => 'How to run Aurie, step by step: learners, content, messages and settings.',

    'sections' => [
        [
            'toc' => 'Getting started',
            'heading' => '1. Getting started',
            'intro' => 'The admin area is where you follow the learners and edit what they read.',
            'steps' => [
                'start-sections' => [
                    'text' => 'Log in with your admin account and "Overview" opens. The menu beside the page opens every section.',
                    'alt' => 'The admin area with its menu of six sections.',
                ],
                'start-help' => [
                    'text' => 'Switch between EN and عربي at the top of any page. The "?" beside it opens this guide.',
                    'alt' => 'The top bar with the language switcher and the question mark.',
                ],
                'start-account' => [
                    'text' => 'Press your picture to open "Edit profile", where you change your name and password. "Log out" is in the same menu.',
                    'alt' => 'The open account menu with Edit profile and Log out.',
                ],
            ],
        ],
        [
            'toc' => 'Overview',
            'heading' => '2. Overview: how learners are doing',
            'intro' => 'This page only shows numbers; nothing here can be changed.',
            'steps' => [
                'overview-cards' => [
                    'text' => 'The six cards count learners, projects, completed stages, deployed websites and AI mentor requests. "Inactive learners" had no activity for 7 days or more.',
                    'alt' => 'The six number cards of the Overview page.',
                ],
                'overview-charts' => [
                    'text' => 'The charts show the sign-ups and the completed stages of the last 14 days. Point at a bar to read the number of that day.',
                    'alt' => 'The Sign-ups chart with one bar for each day.',
                ],
            ],
        ],
        [
            'toc' => 'Users',
            'heading' => '3. Users: helping and managing learners',
            'intro' => 'Every account is here, with its progress and its last activity.',
            'steps' => [
                'users-find' => [
                    'text' => 'Type a name or an email in the search box, or press "Learners", "Admins" or "Suspended". Press a column name to sort the list.',
                    'alt' => 'The Users page with the search box and the filters.',
                ],
                'users-open' => [
                    'text' => 'Press a row to open the learner. The three dots at its end hold the same actions in a short menu.',
                    'alt' => 'One learner in the list, with the three dots at the end of the row.',
                ],
                'users-details' => [
                    'text' => 'The learner\'s page shows the account, the projects with their progress, the pictures and the recent activity. Look here first when a learner asks for help.',
                    'alt' => 'A learner\'s page with the account and the projects.',
                ],
                'users-suspend' => [
                    'text' => '"Suspend" stops the account and takes its deployed websites offline; nothing is deleted. "Reactivate" brings everything back.',
                    'alt' => 'The question before an account is suspended.',
                ],
                'users-delete' => [
                    'text' => '"Delete user" removes the account, its projects and its websites for good. Type the email of the account to confirm; if you are not sure, suspend it instead.',
                    'alt' => 'The question before an account is deleted, with the box for its email.',
                ],
                'users-pictures' => [
                    'text' => 'Under "Pictures" you see what the learner uploaded. The plus adds a picture to the account, and the small X on a picture deletes it.',
                    'alt' => 'The Pictures part of a learner\'s page with the box that adds a picture.',
                ],
            ],
            'note' => 'Admin accounts and your own account can’t be suspended or deleted here.',
        ],
        [
            'toc' => 'Activity log',
            'heading' => '4. Activity log: what happened and when',
            'intro' => 'Sign-ins, projects, stages, and every change to accounts, content and settings are written here.',
            'steps' => [
                'activity-find' => [
                    'text' => 'Search for a person, then choose a type of activity, such as "Sign-ins" or "Content edits". The newest activity comes first.',
                    'alt' => 'The Activity log with the search box and the types of activity.',
                ],
                'activity-dates' => [
                    'text' => 'Choose the last 7 or 30 days, or "Custom" for your own dates. "Go to date" jumps straight to one day.',
                    'alt' => 'The Activity log with the list of dates and the Go to date box.',
                ],
            ],
        ],
        [
            'toc' => 'Editing a stage',
            'heading' => '5. Content: opening and saving a stage',
            'intro' => 'All the texts of a stage are edited on one page.',
            'steps' => [
                'content-open' => [
                    'text' => 'Open "Content" and press the stage you want to edit. "Stage 0" is shared by every project.',
                    'alt' => 'The Content page with one stage highlighted.',
                ],
                'content-editor' => [
                    'text' => 'This is the stage editor. The numbers show its four parts.',
                    'alt' => 'The stage editor with four numbers: the tabs, the language, Save all and the text boxes.',
                    'legend' => [
                        'Tabs: the name and objective, the requirements, the lessons, the workspace and the resources.',
                        'EN and ع: which language of the texts you are editing.',
                        '"Save all": saves every tab at once.',
                        'The text boxes of the open tab.',
                    ],
                ],
                'content-arabic' => [
                    'text' => 'Press ع to write the Arabic text; the English text stays above it to help you. A small dot on EN or ع means that language still has empty boxes.',
                    'alt' => 'A lesson text in Arabic with the English text above it, and the language switch.',
                ],
                'content-save' => [
                    'text' => 'Learners see nothing until you press "Save all". The count beside it says how many changes are waiting.',
                    'alt' => 'The stage editor with one unsaved change and the Save all button.',
                ],
                'content-restore' => [
                    'text' => '"Edited" marks a text that is not the original any more. "Restore original" brings the first text back; press "Save all" to keep it.',
                    'alt' => 'An edited text with Restore original and the Edited label.',
                ],
            ],
            'note' => 'If another admin saved the same stage after you opened it, nothing is saved and your text stays on the page. Compare it with the saved version first.',
        ],
        [
            'toc' => 'Lessons',
            'heading' => '6. Lessons: what the learner reads',
            'intro' => 'The "Lessons" tab holds the lessons of the stage, in the order learners read them.',
            'steps' => [
                'lessons-choose' => [
                    'text' => 'Choose a lesson in the list; its texts open beside it. A green dot means edited, and a mauve one means that a text is missing.',
                    'alt' => 'The list of lessons in the Lessons tab.',
                ],
                'lessons-arrange' => [
                    'text' => '"Add lesson" makes a new one. The arrows under the open lesson move it, and the bin hides an original lesson or deletes one you added.',
                    'alt' => 'The Add lesson button, and the arrows and the bin of the open lesson.',
                ],
                'lessons-steps' => [
                    'text' => '"Add" puts a new step with code or a note into the lesson. Every step has its own code and its own explanation.',
                    'alt' => 'The open Add menu with its two choices: a step with code, and a note.',
                ],
                'lessons-code' => [
                    'text' => '"The full code" follows the steps by itself while it is "Locked". Press "Unlocked" only when you want to write it by hand.',
                    'alt' => 'The full code of a lesson with the Locked and Unlocked buttons.',
                ],
                'lessons-preview' => [
                    'text' => '"Preview" opens the saved lesson as a learner sees it, in a new tab. Save first, or your new changes are not there.',
                    'alt' => 'A lesson with the Preview button.',
                ],
            ],
        ],
        [
            'toc' => 'Workspace',
            'heading' => '7. Workspace: the to-do list and the starter code',
            'intro' => 'The "Workspace" tab holds what the learner reads while writing the code of the stage.',
            'steps' => [
                'build-file' => [
                    'text' => 'Each step belongs to one file, such as index.html or style.css. Choose one to edit its instruction and its to-do list.',
                    'alt' => 'The list of workspace steps, one for each file.',
                ],
                'build-checks' => [
                    'text' => 'You can change the words of an original to-do. "What the app checks" is fixed, so the words must still ask for the same thing.',
                    'alt' => 'An original to-do with its text and what the app checks.',
                ],
                'build-add' => [
                    'text' => '"Add to-do" under the list makes your own to-do. With "Required" off it is only advice and never stops a learner.',
                    'alt' => 'An added to-do with the Required switch off, and the Add to-do button.',
                ],
                'build-required' => [
                    'text' => 'Turn on "Required" when the learner must do it to complete the stage. Choose the check, write a short example that passes it, and confirm when you save.',
                    'alt' => 'A required to-do with its check and its example.',
                ],
                'build-starter' => [
                    'text' => '"Starter files" holds the code a learner starts with. Learners who already started keep their own code.',
                    'alt' => 'The Starter files part with the code of index.html.',
                ],
            ],
            'note' => 'Each file holds at most 5 required and 5 guidance to-dos, the original ones included. In script.js an added to-do can only be guidance.',
        ],
        [
            'toc' => 'Resources',
            'heading' => '8. Resources: links for more reading',
            'intro' => 'Resources are the articles, videos and docs that a stage recommends.',
            'steps' => [
                'resources-edit' => [
                    'text' => 'In the "Resources" tab, press a resource to change its two titles, its link and its type. Drag the dots at its start to change the order.',
                    'alt' => 'An open resource with its titles, link and type.',
                ],
                'resources-add' => [
                    'text' => '"Add resource" adds a new link at the end, and the bin deletes one. Both happen when you press "Save all".',
                    'alt' => 'The list of resources with the bin and the Add resource button.',
                ],
            ],
        ],
        [
            'toc' => 'Messages',
            'heading' => '9. Messages: answering people',
            'intro' => 'Messages from the Contact page arrive here.',
            'steps' => [
                'messages-open' => [
                    'text' => 'The number beside "Messages" counts the unread ones, and they come first in the list. Press a message to read it.',
                    'alt' => 'The Messages page with an unread message, and the number in the menu.',
                ],
                'messages-reply' => [
                    'text' => '"Reply by email" opens your own email app. Then press "Mark as read", because opening a message does not mark it.',
                    'alt' => 'An open message with Mark as read and Reply by email.',
                ],
            ],
        ],
        [
            'toc' => 'Settings',
            'heading' => '10. Settings: the AI mentor and pictures',
            'intro' => 'These settings work for every learner at once.',
            'steps' => [
                'settings-mentor' => [
                    'text' => 'Turn the AI mentor on or off and choose how many requests a learner has each day. Press "Save settings"; "Check my work" works even when the mentor is off.',
                    'alt' => 'The AI mentor settings with the switch, the daily limit and Save settings.',
                ],
                'settings-pictures' => [
                    'text' => 'Under "Pictures", choose whether learners can upload, how large a picture may be and how many each learner may keep. This part has its own button, "Save picture settings".',
                    'alt' => 'The Pictures settings with their own save button.',
                ],
            ],
        ],
        [
            'toc' => 'Common questions',
            'heading' => '11. Common questions',
            'faq' => [
                [
                    'q' => 'A learner can’t log in. What do I check?',
                    'a' => 'Open the learner in "Users". "Suspended" means the account was stopped, and "Not verified" means the email is not confirmed yet; for a forgotten password, the learner presses "Forgot Your Password?" on the login page.',
                ],
                [
                    'q' => 'I saved a wrong text. Can I go back?',
                    'a' => 'Yes, for the texts that came with Aurie: open the stage and press "Restore original" or "Reset to default" beside the text, then "Save all". Your own earlier versions are not kept.',
                ],
                [
                    'q' => 'I changed the concepts or the requirements, but learners don’t see it. Why?',
                    'a' => 'These two lists are not shown to learners at the moment; a line at each box says so. The name, the objective, the lessons, the workspace and the resources are shown.',
                ],
                [
                    'q' => 'Does editing a stage change a learner’s code?',
                    'a' => 'No. A learner’s saved code is never changed; new texts and new to-dos appear the next time the learner opens the stage.',
                ],
                [
                    'q' => 'Can I get a deleted account back?',
                    'a' => 'No. Deleting is for good, so suspend an account when you are not sure.',
                ],
                [
                    'q' => 'How do I add another admin?',
                    'a' => 'There is no page for this. The person who runs the server creates admin accounts.',
                ],
                [
                    'q' => 'Can learners see this guide?',
                    'a' => 'No. Only admins can open it; learners have their own guide.',
                ],
            ],
        ],
    ],
];
