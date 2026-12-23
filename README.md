# Interactive Educational Website Builder

An educational platform designed to help students and beginners learn web development through hands-on experience. The platform combines interactive learning with a visual website-building environment, making it easier for users to understand and practice HTML, CSS, and JavaScript.

# About the Project

Learning web development can be challenging for beginners, especially when moving from theoretical concepts to writing actual code.

This project aims to simplify that journey by providing an interactive environment where users can build, customize, and preview websites while developing their programming skills.

Instead of focusing only on traditional coding lessons, the platform encourages learning by doing.

# Key Features

* Visual Website Builder: Create and customize web pages through a drag-and-drop interface.
* Live Preview: See changes instantly while building a website.
* Code Integration: Work with HTML, CSS, and JavaScript.
* AI-Powered Assistant: Get guidance and assistance throughout the website-building process.
* Beginner-Friendly Experience: Designed to make web development more approachable for students and newcomers.
* Learning Support: Encourage practical learning and experimentation.

# Technologies

* HTML
* CSS
* JavaScript
* Laravel
* React / Vite (if used in the current implementation)

# Project Goals

* Make web development easier to understand for beginners.
* Connect theoretical knowledge with practical application.
* Encourage experimentation and independent learning.
* Provide an accessible environment for students to create their first websites.

# Setup

Requirements: PHP 8.4 or newer, Composer, Node.js and a database (MySQL or SQLite).

1. Install the packages: `composer install` and `npm install`.
2. Copy the settings: `cp .env.example .env`, then `php artisan key:generate`.
3. Fill in the database settings in `.env`.
4. Choose the first admin account in `.env`:
   * `ADMIN_EMAIL` (default `admin@aurie.test`) and `ADMIN_NAME`.
   * `ADMIN_PASSWORD`: a strong password. It is never stored in the code.
     If you leave it empty, the seeder stops in production. Locally it makes a random password and prints it once in the console, so copy it then.
5. Create the tables and the content: `php artisan migrate --seed`.
   Running the seeder again never changes the password of an admin that already exists. It only makes sure the account is an active admin.
6. Build the assets: `npm run build`.
7. Run the tests: `php artisan test`.

# Target Audience

* University students.
* Beginner web developers.
* People interested in learning HTML, CSS, and JavaScript.
* Anyone looking for a practical introduction to website development.

# Project Status

This project is being developed as part of a Software Engineering graduation project.

Features and functionality are subject to ongoing development and improvement.

# Future Improvements

* Expand the AI learning assistant.
* Introduce more interactive learning resources.
* Improve the website editor and user experience.
* Add more customization and publishing capabilities.

# Contributing

Suggestions, feedback, and contributions are welcome. The goal is to continuously improve the platform and make learning web development more accessible.

# License

A license will be added once the project’s distribution terms are finalized.
