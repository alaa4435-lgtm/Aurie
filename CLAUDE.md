# Project Workflow

- Read `PROJECT_STATUS.md` before starting a task; don't re-explore the codebase — inspect only files relevant to the task.
- Update `PROJECT_STATUS.md` after any significant task or architecture change, and at the end of each session.

# House Rules (the owner's repeated instructions — always follow)

## UI style
- **Links are never underlined** — no `underline`, `hover:underline`, `[&_a]:underline`, not on hover, focus or while pressed. Hover = a colour change (plum → mauve on light backgrounds, ivory → peach/white on dark). Guarded by `tests/Feature/NoLinkUnderlinesTest.php`.
  - Standalone links ("Log in", "View all"): plum `#502D55`, semibold → mauve on hover, `transition-colors`.
  - Links inside a paragraph: mauve `#935073`, medium → plum on hover. Colour change only: no line, no background highlight.
  - Links on dark backgrounds: ivory → peach on hover. Keyboard focus is always a visible outline.
- **No decorative arrows** (→) on cards, buttons or links ("Continue", "Choose", …).
- **Buttons look plain and professional**, not "AI-made": solid colour, ~8px corners, optional small icon + label, slightly darker on hover. No pills, glows, gradients, rotating icons or bouncing effects unless the owner asks for them.
- **Brand palette only** (Violet Dusk): deep `#502D55`, mauve `#935073`, peach `#F6DBC0`, ivory `#F8F4E9`, ink `#2B1730`, muted `#6E5B70`, line `#ECE4DC`, dark `#2A1630`; errors `#B91C1C`. No Tailwind gray/slate on pages you touch. Text contrast ≥ 4.5:1.
  - Help sheet only (`.help-sheet` in `learner.css`), nowhere else: `--help-tint` `#FAF5FC`, `--help-line` `#E3D3EA`.
- **Clickable cards** give hover feedback (lift/border/cursor); the whole card is one link (stretched link), nested controls (rename, delete) sit above it with `relative z-10`.
- One primary action per screen; put a page's main button next to the content it acts on, not in the site-wide top bar.

## Keeping the rules up to date (do this yourself)
- When I give you an instruction that is a standing preference (I say "always", "never", "from now on", "I told you before", "every time", or I repeat something I already said in this project), add it to CLAUDE.md in the same turn. I should never have to give the same instruction twice.
- Where it goes:
  - Look, wording, language, workflow, or how I want you to behave -> the matching group in "House Rules" (UI style, Language, How to work).
  - Rules for a specific area of the code (a folder, a file type, a trap you hit) -> record-rule (.ai/rules) with the right glob.
- How to write it: one short line, in the same style as the other rules, with the exact value when there is one (a hex color, a class name, a file path). Do not write a story or a reason longer than one clause.
- Before adding: check that it is not already there. If it contradicts an older rule, replace the old line instead of adding a second one, and tell me which rule you replaced.
- Do NOT add one-time task instructions (for example "fix this bug", "make this page 20px wider"), things that only apply to the current task, or anything I say I am not sure about. If you are not sure whether something is standing or one-time, ask me one short question.
- After editing the file, tell me in one line what you added or changed (the rule text), so I can say "undo that" if it is wrong.
- Keep CLAUDE.md short: if the file gets long, merge rules that say the same thing and remove outdated ones (tell me what you removed). Never delete a rule only because it is old.
- Never put secrets, passwords, API keys or personal data in CLAUDE.md or .ai/rules.

## Language
- Every user-facing string exists in **English and Arabic** (`resources/lang/{en,ar}`), including validation and flash messages. Check RTL: logical properties (`ms-/me-/ps-/pe-`, `text-start/end`, `inset-inline-*`), mirrored arrows/slides.
- English UI text names the code files ("index.html", "this file"), never "tab".
- Do not rewrite Arabic yourself: list new or changed Arabic strings in `arabic_strings.txt` as "key = text" for the owner to rewrite.
- Arabic text is simple Modern Standard Arabic that readers in every Arab country understand: no Gulf/local dialect (شنو، عشان، الحين، يخلي، اللي…). Header = "رأس الصفحة", phone = "الهاتف", dark = "داكن", hero = «القسم الرئيسي» (never «قسم hero»). The AI mentor = «المرشد الذكي» (never «المساعد الذكي»). The admin role = «المشرف» (never «المدير»). No «الـ» before a Latin word (not «الـ id»); a code file is «الملف», never «التبويب».

## How to work
- For design work use the `ui-ux-pro-max` skill. When a style choice is genuinely open, ask with 2–4 concrete options (with previews); otherwise pick and proceed.
- **Look at UI changes**: take screenshots (desktop 1440 + mobile 390, English + Arabic) and report what looks wrong. If the Chrome extension isn't connected, drive the installed Chrome headless through the DevTools protocol (real mobile emulation; plain `--window-size` can't go below ~500px).
- Every change is tested (Pest) and formatted (`vendor/bin/pint --dirty --format agent`); run `npm run build` after Blade/Tailwind changes on Vite pages.
- Don't commit unless the owner asks.
- Never merge or push into `main` unless the owner asks for that merge.
- Test as a learner on a scratch account (delete it afterwards); never use or change `demo@aurie.test`.
- `layouts/project` (learner pages) loads **no Alpine and no app.js**: use plain JS there, and toggle visibility with the `hidden` class (the `hidden` attribute loses to `flex`/`grid`).
- Learner pages use `resources/css/learner.css`; run `npm run build` after changing classes on them.
- Workspace CSS and JS checks are semantic: `css_selector_matches` / `js_selector_matches` (the selector must match the target element in the learner's HTML), never a fixed selector list.
- A workspace file has at most 5 required and 5 guidance to-do items; merge related checks (`all_of`, `links_to`).
- Every code editor is syntax-coloured: Monaco, or a textarea with `public/js/editor/colored-textarea.js`; never plain text.
- Guide lessons play the steps first, then "The full code", then "Your turn".
- Every guide code + result screen uses `x-guide.panels` (code | result side by side, same h-10 header strip, beige card under both); no per-lesson styles.
- A guide lesson has 4 to 7 explain rows; each guide has at most one optional (non-blocking) build challenge; a new concept is taught in the lesson that needs it, not in Stage 0.
- Lessons, hints and to-do messages use CSS colour names (`purple`, `peachpuff`, `gold`), never hex codes (guarded by `ColorNamesTest`).
- PHP only runs from PowerShell on this machine (not Git Bash).
- The database is the single source of truth for lessons (the admin edits it); seeders fill fresh installs only. Every lesson or starter change goes live through a migration that updates a value only while it still holds the old seeder value (admin edits kept and listed), via `App\Support\LessonUpdater` + `database/migrations/data/lesson-updates/`; never a reseed. Keep the seeders in sync; anything new must be admin-editable (workspace texts and starter code: the stage editor's Workspace tab).

<laravel-boost-guidelines>
=== foundation rules ===

# Laravel Boost Guidelines

The Laravel Boost guidelines are specifically curated by Laravel maintainers for this application. These guidelines should be followed closely to ensure the best experience when building Laravel applications.

## Foundational Context

This application is a Laravel application running on PHP 8.5. You are an expert with the Laravel ecosystem. Always use the APIs that match the installed major version of each package — do not assume a version.

Before relying on a package's API, confirm its installed version:
- PHP packages: run `composer show --direct` to list direct dependencies with versions, or `composer show <vendor/package>` for a single package.
- JS packages: check `package.json` for the installed versions.

## Skills Activation

This project has domain-specific skills available in `**/skills/**`. You MUST activate the relevant skill whenever you work in that domain—don't wait until you're stuck.

## Conventions

- You must follow all existing code conventions used in this application. When creating or editing a file, check sibling files for the correct structure, approach, and naming.
- Use descriptive names for variables and methods. For example, `isRegisteredForDiscounts`, not `discount()`.
- Check for existing components to reuse before writing a new one.

## Verification Scripts

- Do not create verification scripts or tinker when tests cover that functionality and prove they work. Unit and feature tests are more important.

## Application Structure & Architecture

- Stick to existing directory structure; don't create new base folders without approval.
- Do not change the application's dependencies without approval.

## Frontend Bundling

- If the user doesn't see a frontend change reflected in the UI, it could mean they need to run `npm run build`, `npm run dev`, or `composer run dev`. Ask them.

## Documentation Files

- You must only create documentation files if explicitly requested by the user.

## Replies

- Be concise in your explanations - focus on what's important rather than explaining obvious details.

=== boost rules ===

# Laravel Boost

## Tools

- Laravel Boost is an MCP server with tools designed specifically for this application. Prefer Boost tools over manual alternatives like shell commands or file reads.
- Use `database-query` to run read-only queries against the database instead of writing raw SQL in tinker.
- Use `database-schema` to inspect table structure before writing migrations or models.
- Use `get-absolute-url` to resolve the correct scheme, domain, and port for project URLs. Always use this before sharing a URL with the user.
- Use `browser-logs` to read browser logs, errors, and exceptions. Only recent logs are useful, ignore old entries.

## Searching Documentation (IMPORTANT)

- Always use `search-docs` before making code changes. Do not skip this step. It returns version-specific docs based on installed packages automatically.
- Pass a `packages` array to scope results when you know which packages are relevant.
- Use multiple broad, topic-based queries: `['rate limiting', 'routing rate limiting', 'routing']`. Expect the most relevant results first.
- Do not add package names to queries because package info is already shared. Use `test resource table`, not `filament 4 test resource table`.

### Search Syntax

1. Use words for auto-stemmed AND logic: `rate limit` matches both "rate" AND "limit".
2. Use `"quoted phrases"` for exact position matching: `"infinite scroll"` requires adjacent words in order.
3. Combine words and phrases for mixed queries: `middleware "rate limit"`.
4. Use multiple queries for OR logic: `queries=["authentication", "middleware"]`.

## Project Rules

- This project contains committed, area-grouped rules in `.ai/rules` when that directory exists (settled decisions, non-obvious traps, standing constraints). Framework and package guidelines that only apply to specific paths (testing, frontend, components) also live there, under `.ai/rules/boost` — this is not just recorded decisions, it is load-bearing guidance you have not seen inline. Before you enter plan mode or create/edit any file, you MUST first: open @.ai/rules/index.md (it maps file globs to rule files), read every rule file whose globs cover the path(s) in scope, and run `grep -rin 'keyword' .ai/rules` to catch what a path match alone misses. Do not write code until you have read and are following every matching rule. If `.ai/rules` does not exist, continue without it.
- Record durable rules with `record-rule` so the next agent or teammate inherits them instead of working them out again. Pass a `glob` (e.g. `app/Http/Controllers/**`), a short `title`, and a few-line `note`. Always use `record-rule`, never your native memory or notes tool — native memory is personal and session-scoped; only `.ai/rules` is shared with the team and persists in the repo.

## Artisan

- Run Artisan commands directly via the command line (e.g., `php artisan route:list`). Use `php artisan list` to discover available commands and `php artisan [command] --help` to check parameters.
- Inspect routes with `php artisan route:list`. Filter with: `--method=GET`, `--name=users`, `--path=api`, `--except-vendor`, `--only-vendor`.
- Read configuration values using dot notation: `php artisan config:show app.name`, `php artisan config:show database.default`. Or read config files directly from the `config/` directory.

## Tinker

- Execute PHP in app context for debugging and testing code. Do not create models without user approval, prefer tests with factories instead. Prefer existing Artisan commands over custom tinker code.
- Always use single quotes to prevent shell expansion: `php artisan tinker --execute 'Your::code();'`
  - Double quotes for PHP strings inside: `php artisan tinker --execute 'User::where("active", true)->count();'`

=== php rules ===

# PHP

- Always use curly braces for control structures, even for single-line bodies.
- Use PHP 8 constructor property promotion: `public function __construct(public GitHub $github) { }`. Do not leave empty zero-parameter `__construct()` methods unless the constructor is private.
- Use explicit return type declarations and type hints for all method parameters: `function isAccessible(User $user, ?string $path = null): bool`
- Use TitleCase for Enum keys: `FavoritePerson`, `BestLake`, `Monthly`.
- Prefer PHPDoc blocks over inline comments. Only add inline comments for exceptionally complex logic.
- Use array shape type definitions in PHPDoc blocks.

=== deployments rules ===

# Deployment

- Laravel can be deployed using [Laravel Cloud](https://cloud.laravel.com/), which is the fastest way to deploy and scale production Laravel applications.

=== herd rules ===

# Laravel Herd

- The application is served by Laravel Herd at `https?://[kebab-case-project-dir].test`. Use the `get-absolute-url` tool to generate valid URLs. Never run commands to serve the site. It is always available.
- Use the `herd` CLI to manage services, PHP versions, and sites (e.g. `herd sites`, `herd services:start <service>`, `herd php:list`). Run `herd list` to discover all available commands.

=== tests rules ===

# Test Enforcement

- Every change must be programmatically tested. Write a new test or update an existing test, then run the affected tests to make sure they pass.
- Run the minimum number of tests needed to ensure code quality and speed. Use `php artisan test --compact` with a specific filename or filter.

=== laravel/core rules ===

# Do Things the Laravel Way

- Use `php artisan make:` commands to create new files (i.e. migrations, controllers, models, etc.). You can list available Artisan commands using `php artisan list` and check their parameters with `php artisan [command] --help`.
- If you're creating a generic PHP class, use `php artisan make:class`.
- Pass `--no-interaction` to all Artisan commands to ensure they work without user input. You should also pass the correct `--options` to ensure correct behavior.

### Model Creation

- When creating new models, create useful factories and seeders for them too. Ask the user if they need any other things, using `php artisan make:model --help` to check the available options.

## APIs & Eloquent Resources

- For APIs, default to using Eloquent API Resources and API versioning unless existing API routes do not, then you should follow existing application convention.

## URL Generation

- When generating links to other pages, prefer named routes and the `route()` function.

## Testing

- When creating models for tests, use the factories for the models. Check if the factory has custom states that can be used before manually setting up the model.
- Faker: Use methods such as `$this->faker->word()` or `fake()->randomDigit()`. Follow existing conventions whether to use `$this->faker` or `fake()`.
- When creating tests, make use of `php artisan make:test [options] {name}` to create a feature test, and pass `--unit` to create a unit test. Most tests should be feature tests.

## Vite Error

- If you receive an "Illuminate\Foundation\ViteException: Unable to locate file in Vite manifest" error, you can run `npm run build` or ask the user to run `npm run dev` or `composer run dev`.

=== pint/core rules ===

# Laravel Pint Code Formatter

- If you have modified any PHP files, you must run `vendor/bin/pint --dirty --format agent` before finalizing changes to ensure your code matches the project's expected style.
- Do not run `vendor/bin/pint --test --format agent`, simply run `vendor/bin/pint --format agent` to fix any formatting issues.

=== pest/core rules ===

## Pest

- This project uses Pest for testing. Create tests: `php artisan make:test --pest {name}`.
- The `{name}` argument should not include the test suite directory. Use `php artisan make:test --pest SomeFeatureTest` instead of `php artisan make:test --pest Feature/SomeFeatureTest`.
- Run tests: `php artisan test --compact` or filter: `php artisan test --compact --filter=testName`.
- Do NOT delete tests without approval.

</laravel-boost-guidelines>

- headings are always like this example 'Portfolio Website | Introduction to Web Development'
