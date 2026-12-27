<?php

namespace App\Support;

use App\Models\Stage;
use InvalidArgumentException;

/**
 * The code each guide teaches, written the way its lessons write it: the "solution" of every build step.
 * The tests check that each one passes its workspace, and `php artisan demo:learner` saves them.
 */
class GuideSolutions
{
    /**
     * Stage 0 (Introduction to Web Development): one full page, one colour, one line of JavaScript.
     *
     * @return array{html_code: string, css_code: string, js_code: string}
     */
    public static function stageZero(): array
    {
        return [
            'html_code' => "<!DOCTYPE html>\n<html>\n<head>\n  <title>My page</title>\n</head>\n<body>\n  <h1>Hello</h1>\n  <p>Welcome.</p>\n</body>\n</html>",
            'css_code' => 'h1 { color: purple; }',
            'js_code' => "document.querySelector('h1').textContent = 'Hi!';",
        ];
    }

    /**
     * The guide's code for one part of a template.
     *
     * @return array{html_code: string, css_code: string, js_code: string|null}
     */
    public static function for(string $template, string $part): array
    {
        $code = self::all()[$template][$part] ?? throw new InvalidArgumentException("No guide solution for [{$template}:{$part}].");

        return ['html_code' => $code[0], 'css_code' => $code[1], 'js_code' => $code[2] ?? null];
    }

    /**
     * The code of a build step; null when it has none (a stage without a guide in this file).
     *
     * @return array{html_code: string, css_code: string, js_code: string|null}|null
     */
    public static function ofStage(Stage $stage): ?array
    {
        if ($stage->template_id === null) {
            return $stage->partSlug() === 'intro-web-dev' ? self::stageZero() : null;
        }

        return isset(self::all()[$stage->template->slug][$stage->partSlug()]) ? self::for($stage->template->slug, $stage->partSlug()) : null;
    }

    /**
     * Every part that has a solution, in roadmap order: template slug => list of part slugs.
     *
     * @return array<string, list<string>>
     */
    public static function parts(): array
    {
        return array_map(array_keys(...), self::all());
    }

    /**
     * @return array<string, array<string, array{0: string, 1: string, 2?: string}>>
     */
    private static function all(): array
    {
        $year = "const year = document.getElementById('year');\nyear.textContent = new Date().getFullYear();";

        return [
            'portfolio' => [
                'navbar' => [
                    '<nav><span class="logo">Sara</span><ul><li><a href="#about">About</a></li><li><a href="#projects">Projects</a></li><li><a href="#contact">Contact</a></li></ul></nav>',
                    "body { margin: 0; font-family: system-ui, \"Segoe UI\", Arial, sans-serif; }\n.logo { font-family: \"Pacifico\", system-ui, \"Segoe UI\", Arial, sans-serif; text-decoration: none; }\nnav { display: flex; justify-content: space-between; align-items: center; background: #2d2a26; padding: 16px 32px; }\nul { display: flex; gap: 20px; list-style: none; margin: 0; padding: 0; }\nnav a, .logo { color: white; text-decoration: none; }\nnav a:hover { color: #f6dbc0; }",
                ],
                'hero' => [
                    '<section class="hero"><h1>Hi, I am Sara</h1><p>I design simple websites.</p><a class="btn" href="#projects">See my work</a></section>',
                    ".hero { text-align: center; padding: 40px 20px; }\n.hero h1 { font-size: 48px; margin: 0 0 12px; }\n.hero p { font-size: 20px; color: darkslategray; }\n.hero { background-color: lavender; background-image: url(\"/images/guide/hero.svg\"); background-size: cover; background-position: center; }\n.btn { display: inline-block; background: purple; color: white; padding: 12px 28px; border-radius: 8px; text-decoration: none; }\n.btn:hover { background: indigo; }",
                ],
                'about' => [
                    '<section id="about"><h2>About me</h2><p>I am a student who loves design and code.</p><ul class="skills"><li>HTML</li><li>CSS</li><li>JavaScript</li></ul></section>',
                    "#about { padding: 40px 20px; }\n.skills { display: flex; flex-wrap: wrap; gap: 8px; list-style: none; padding: 0; }\n.skills li { background: peachpuff; padding: 4px 12px; border-radius: 999px; }",
                ],
                'projects' => [
                    '<section id="projects"><h2>Projects</h2><div class="grid"><article class="card"><h3>Recipe site</h3><p>A page for recipes.</p><a href="https://example.com">View project</a></article><article class="card"><h3>Weather app</h3><p>Today\'s weather.</p><a href="https://example.com">View project</a></article><article class="card"><h3>Photo gallery</h3><p>My best photos.</p><a href="https://example.com">View project</a></article></div></section>',
                    "#projects { padding: 40px 20px; }\n.grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(160px, 1fr)); gap: 16px; }\n.card { border: 1px solid lightgray; border-radius: 12px; padding: 16px; }\n.card:hover { border-color: indigo; }",
                ],
                'contact' => [
                    '<section id="contact"><h2>Contact</h2><form><label for="name">Name</label><input id="name" type="text" required><label for="email">Email</label><input id="email" type="email" required><label for="message">Message</label><textarea id="message" required></textarea><button type="submit">Send</button></form></section>',
                    "#contact { padding: 40px 20px; }\n#contact h2 { text-align: center; }\nform { display: grid; gap: 8px; max-width: 320px; margin: 0 auto; }\ninput,\ntextarea { padding: 8px; border: 1px solid lightgray; border-radius: 8px; font: inherit; }\ninput:focus,\ntextarea:focus { outline: 2px solid indigo; border-color: indigo; }\nbutton { background: purple; color: white; padding: 10px; border: none; border-radius: 8px; }\nbutton:hover { background: indigo; }",
                ],
                'footer' => [
                    '<footer><a href="https://github.com/" target="_blank">GitHub</a><a href="https://linkedin.com/" target="_blank">LinkedIn</a><p>&copy; <span id="year"></span> Sara</p></footer>',
                    "footer { background: black; color: white; text-align: center; padding: 24px; }\nfooter a { color: peachpuff; margin: 0 8px; }",
                    $year,
                ],
            ],
            'landing-page' => [
                'header' => [
                    '<header class="site-header"><a href="#" class="brand">Bloom</a><nav><a href="#features">Features</a><a href="#signup" class="button">Get started</a></nav></header>',
                    "body { margin: 0; font-family: system-ui, \"Segoe UI\", Arial, sans-serif; }\n.brand { font-family: \"Pacifico\", system-ui, \"Segoe UI\", Arial, sans-serif; color: inherit; text-decoration: none; }\n.site-header { display: flex; justify-content: space-between; align-items: center; padding: 16px 24px; }\nnav { display: flex; align-items: center; gap: 16px; }\n.button { background: purple; color: white; padding: 10px 20px; border-radius: 8px; text-decoration: none; }\n.button:hover { background: indigo; }\n.site-header { position: sticky; top: 0; background: white; }",
                ],
                'hero' => [
                    '<section class="hero"><h1>Water your plants on time, every time</h1><p>Bloom reminds you when each plant needs care.</p><a href="#signup" class="button">Get started</a></section>',
                    ".hero { background: ivory; padding: 48px 20px; text-align: center; }\n.hero h1 { font-size: 36px; margin: 0 0 12px; }\n.hero p { max-width: 280px; margin: 0 auto 24px; }",
                ],
                'features' => [
                    '<section id="features" class="features"><h2>Features</h2><div class="feature"><h3>Reminders</h3><p>Get a message.</p></div><div class="feature"><h3>Plant library</h3><p>Care tips.</p></div><div class="feature"><h3>Shared homes</h3><p>Split the watering.</p></div></section>',
                    ".features { display: grid; gap: 16px; }\n.features h2 { grid-column: 1 / -1; }\n#features { padding: 40px 20px; }\n.feature { background: ivory; padding: 16px; border-radius: 12px; }\n.features { grid-template-columns: 1fr; }\n@media (min-width: 600px) {\n  .features { grid-template-columns: repeat(3, 1fr); }\n}",
                ],
                'cta' => [
                    '<section id="signup" class="cta"><h2>Start caring for your plants today</h2><form><label for="email">Email</label><input id="email" type="email" required><button type="submit">Create my account</button></form></section>',
                    ".cta { background: purple; color: white; text-align: center; padding: 40px 20px; }\n.cta form { display: flex; flex-wrap: wrap; justify-content: center; align-items: center; gap: 8px; }\n.cta input,\n.cta button { padding: 10px 14px; border: none; border-radius: 8px; }\n.cta button { background: peachpuff; color: black; font-weight: bold; }\n.cta button:hover,\n.cta button:focus { background: white; }",
                ],
                'footer' => [
                    '<footer class="site-footer"><a href="#features">Features</a><a href="#signup">Sign up</a><a href="https://instagram.com/" target="_blank">Instagram</a><p>&copy; <span id="year"></span> Bloom</p></footer>',
                    ".site-footer { display: flex; flex-wrap: wrap; justify-content: center; gap: 16px; background: black; padding: 24px; }\n.site-footer a { color: ivory; }\n.site-footer p { width: 100%; text-align: center; color: peachpuff; }",
                    $year,
                ],
            ],
        ];
    }
}
