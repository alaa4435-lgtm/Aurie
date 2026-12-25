"""
Retakes every User Guide screenshot, in English and Arabic, from a clean demo state.

    python tools/guide-screenshots/shoot.py                          all screenshots
    python tools/guide-screenshots/shoot.py --only workspace-check   some of them (comma separated), --locale en|ar

Run it from PowerShell, in the project folder. How it works and what it needs: PROJECT_STATUS.md, "User Guide, PART J".

The two languages run side by side. Neither touches the site's database: each makes its own (aurie_guide_screenshots_en,
_ar), starts its own server (port 8123, 8124) and removes both at the end. No request to the AI mentor leaves the browser.
Each step below says which page to open and which elements to ring; their places are measured on the page and written, in
percent, to resources/guide/screenshots-{en,ar}.json.
"""

import argparse
import base64
import json
import os
import secrets
import shutil
import socket
import subprocess
import sys
import tempfile
import time
from pathlib import Path

from playwright.sync_api import sync_playwright

ROOT = Path(__file__).resolve().parents[2]
PICTURES = ROOT / 'public' / 'images' / 'guide'
PLACES = ROOT / 'resources' / 'guide'
PORTS = {'en': 8123, 'ar': 8124}
BASE = 'http://aurie.test'  # shown in the pictures; the browser below maps it to our own server
MAX_BYTES = 150_000
DESKTOP = {'viewport': {'width': 1120, 'height': 700}, 'device_scale_factor': 1.25}  # 1400 x 875
PHONE = {'viewport': {'width': 390, 'height': 760}, 'device_scale_factor': 2, 'is_mobile': True, 'has_touch': True}

PASSWORD = secrets.token_urlsafe(24)  # for this run only: kept in memory, never printed or saved
ENV = {
    **os.environ,
    'APP_ENV': 'local',
    'APP_URL': BASE,
    'APP_DEBUG': 'false',
    'MAIL_MAILER': 'log',
    'QUEUE_CONNECTION': 'sync',
    'AI_ENABLED': 'true',
    'AI_FAKE': 'true',
    'AI_API_KEY': 'not-a-key',
    'GUIDE_SCREENSHOTS_PASSWORD': PASSWORD,
}


# ───────────────────────── Demo state and server ─────────────────────────

def php_binary():
    """Herd's `php` is a .bat file; the real program is needed to stop the server cleanly."""
    php = shutil.which('php') or sys.exit('php was not found. Run this from PowerShell.')
    return subprocess.run([php, '-r', 'echo PHP_BINARY;'], capture_output=True, text=True, check=True).stdout.strip()


def artisan(php, *arguments):
    run = subprocess.run([php, 'artisan', *arguments, '--no-interaction'], cwd=ROOT, env=ENV, capture_output=True, text=True, encoding='utf-8')
    if run.returncode != 0:
        # Only the last line: the seeder may print an account's first password above it
        sys.exit(f'artisan {arguments[0]} failed: {(run.stdout + run.stderr).strip().splitlines()[-1:]}')
    return run.stdout.strip()


def start_server(php, port):
    with socket.socket() as probe:
        if probe.connect_ex(('127.0.0.1', port)) == 0:
            sys.exit(f'Port {port} is already in use.')
    router = ROOT / 'vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php'
    server = subprocess.Popen([php, '-d', 'opcache.enable=1', '-d', 'opcache.enable_cli=1', '-S', f'127.0.0.1:{port}', str(router)], cwd=ROOT / 'public', env=ENV,
                              stdout=subprocess.DEVNULL, stderr=subprocess.DEVNULL)
    for _ in range(60):
        with socket.socket() as probe:
            if probe.connect_ex(('127.0.0.1', port)) == 0:
                return server
        time.sleep(0.25)
    server.kill()
    sys.exit('The server did not start.')


# ───────────────────────── The pages ─────────────────────────

class Shooter:
    def __init__(self, browser, locale, demo, options):
        self.demo = demo
        self.opened = None
        self.scale = options['device_scale_factor']
        self.context = browser.new_context(reduced_motion='reduce', locale=locale, **options)
        # Every page starts like a first visit; the mentor is never asked
        self.context.add_init_script('try { localStorage.clear() } catch {}')
        self.context.route('**/stage-progress/*/ai/**', lambda route: route.abort())
        self.page = self.context.new_page()
        self.locale = locale
        self.go(f'/language/{locale}')

    def go(self, path):
        self.page.goto(BASE + path, wait_until='load')

    def log_in(self, email='demo@aurie.test'):
        self.go('/login')
        self.page.fill('#email', email)
        self.page.fill('#password', PASSWORD)
        self.page.press('#password', 'Enter')
        self.page.wait_for_url(lambda url: '/login' not in url)
        self.go(f'/language/{self.locale}')

    def workspace(self, project='current', todo=False, tab=None):
        """The workspace with Monaco ready and the first check answered; the to-do list opens by itself."""
        page = self.page
        self.go(f"/projects/{self.demo[project]}/stages/{self.demo[project + 'Stage']}/workspace")
        page.wait_for_selector('[data-editor-host] .monaco-editor .view-line', timeout=30_000)
        page.wait_for_selector('[data-checks] li', state='attached')
        if tab:
            page.click(f'[data-tab="{tab}"]')
        page.wait_for_timeout(500)
        if page.is_visible('[data-todo-panel]') != todo:
            page.click('[data-todo-toggle]')
        page.wait_for_timeout(300)

    def type_code(self, language, change):
        """Changes the open file through Monaco, then waits until it is saved and checked."""
        page = self.page
        page.evaluate("""([language, change]) => {
            const model = monaco.editor.getModels().find((item) => item.getLanguageId() === language);
            model.setValue(model.getValue() + change);
        }""", [language, change])
        page.wait_for_selector('[data-save-state="saved"]', timeout=10_000)
        page.wait_for_timeout(1500)

    def lesson(self, selector):
        """The Hero guide, forward until the screen that shows this element."""
        page = self.page
        self.go(f"/projects/{self.demo['current']}/stages/{self.demo['currentGuide']}/guide")
        page.wait_for_selector('[data-next]')
        for _ in range(40):
            if page.locator(f'{selector}:visible').count():
                page.wait_for_timeout(700)
                return
            page.click('[data-next]')
            page.wait_for_timeout(80)
        raise RuntimeError(f'No lesson screen shows {selector}')


def first_page(s):
    s.go('/')


def sign_up(s):
    s.go('/register')
    s.page.fill('#name', 'Sara Ahmed')
    s.page.fill('#email', 'sara@example.com')
    s.page.locator('input[type=checkbox]').first.check()
    s.page.evaluate('document.activeElement.blur(); scrollBy(0, 90)')  # the button with the Google one under it


def log_in_page(s):
    s.go('/login')
    s.page.fill('#email', 'sara@example.com')


def verify_email(s):
    s.log_in('sara@example.com')
    s.go('/verify-email')


def new_project_dialog(s, language):
    s.go('/projects/create')
    s.page.click('[data-template-card="portfolio"] .select-btn')
    s.page.click(f'#name-dialog label:has(input[value={language}])')


def hero(s):
    s.workspace(tab='css')


def explain(s):
    s.workspace(tab='css')
    s.page.evaluate("""() => {
        const editor = monaco.editor.getEditors()[0];
        editor.setSelection({ startLineNumber: 6, startColumn: 1, endLineNumber: 6, endColumn: 100 });
    }""")
    s.page.wait_for_selector('[data-ai="explain"][aria-disabled="false"]')


def last_answer(s):
    s.workspace(tab='css')
    s.page.click('[data-mentor-last]')
    s.page.wait_for_selector('[data-ai-card]:not(.hidden)')


def pictures(s):
    s.workspace(tab='css')
    s.page.click('[data-pictures-toggle]')
    s.page.wait_for_function("document.querySelectorAll('[data-pictures-panel] .ws-pic img').length > 5")
    s.page.wait_for_timeout(800)


def broken_code(s):
    """A missing } is found on the page itself: the red line shows without pressing Check (which would ask the mentor)."""
    s.workspace(tab='css', todo=True)
    s.type_code('css', '\n.btn:hover { background: indigo;')
    if not s.page.is_visible('[data-todo-panel]'):
        s.page.click('[data-todo-toggle]')
    s.page.wait_for_selector('[data-look-here]')
    s.page.locator('[data-look-here]').evaluate("(item) => item.scrollIntoView({ block: 'center' })")


def finish_stage(s):
    s.workspace('almost')
    s.page.click('[data-complete]:not([disabled])')
    s.page.wait_for_selector('[data-stage-completed]')


def publish(s):
    s.go(f"/projects/{s.demo['finished']}/complete")
    s.page.wait_for_timeout(1500)
    if s.page.is_visible('[data-publish]'):
        s.page.click('[data-publish]')
    s.page.wait_for_selector('[data-live-badge]:visible')
    s.page.wait_for_function("getComputedStyle(document.querySelector('[data-toast]')).display === 'none'", timeout=15_000)


def ready_page(s):
    s.go(f"/projects/{s.demo['finished']}/complete")
    s.page.wait_for_timeout(1500)


def menu(s):
    s.go('/profile')
    s.go(f"/u/sara_ahmed")
    s.page.locator('header button[aria-haspopup], header [data-user-menu] summary, header details summary').first.click()
    s.page.wait_for_selector('[data-menu-profile]:visible')


def visibility(s):
    s.go('/u/sara_ahmed')
    s.page.click('[data-profile-menu] summary')


def pins(s):
    s.go('/u/sara_ahmed')
    s.page.click('[data-profile-tab="certificates"]')
    s.page.wait_for_selector('[data-pin-toggle]')


SUBMIT = 'main form button[type=submit], form button[type=submit]'
MAIN = lambda path: (lambda s: s.go(path.format(**s.demo)))  # noqa: E731

# name: (open the page, the elements to ring). A list inside the list is one ring around all of them; (element, x, y) is the
# place of a numbered marker in that element, from its start side and its top (0 to 1).
# Steps in a row with the same opening function share one opened page.
# The order matters: finishing the stage changes the roadmap, publishing changes the "ready" page.
GUEST = {
    'account-open': (first_page, ['a.btn-primary[href$="/register"]:visible']),
    'account-form': (sign_up, [SUBMIT]),
    'account-login': (log_in_page, [SUBMIT]),
    'account-language': (first_page, ['header nav:has(a[hreflang="ar"])']),
}
UNCONFIRMED = {
    'account-confirm': (verify_email, [SUBMIT]),
}
LEARNER = {
    'project-new': (MAIN('/projects'), ['[data-new-project]']),
    'project-template': (MAIN('/projects/create'), ['[data-template-card="portfolio"] .select-btn']),
    'project-name': (lambda s: new_project_dialog(s, 'en'), ['#title-input', '#name-dialog fieldset div']),
    'project-manage': (MAIN('/projects'), ['[data-project-card] [data-title-edit]', '[data-project-card] [data-project-continue]', '[data-project-card] [data-project-delete]']),
    'lesson-start': (lambda s: s.lesson('[data-slide-intro]'), ['[data-next]']),
    'lesson-steps': (lambda s: s.lesson('[data-step]'), ['[data-panels]:visible']),
    'lesson-turn': (lambda s: s.lesson('[data-run]'), ['[data-run]:visible']),
    'lesson-move': (lambda s: s.lesson('[data-step]'), ['[data-prev]', '[data-next]', '[data-lessons-open]']),
    'workspace-open': (lambda s: s.lesson('[data-gate]'), ['[data-gate-form] button, [data-finish-actions] a[href$="/workspace"]']),
    'workspace-overview': (hero, [('[data-ws-header-row]', 0.5, 0.5), ('[role=tablist]', 0.85, 0.5), ('[data-editor-host]', 0.5, 0.9), ('[data-pane="result"]', 0.5, 0.92), ('[data-ws-bar-row]', 0.5, 0.5)]),
    'workspace-write': (hero, ['[data-editor-host]']),
    'workspace-result': (hero, ['[data-pane="result"]']),
    'workspace-help': (hero, [['[data-mentor-last]', '[data-mentor-left]', '[data-ai="explain"]', '[data-ai="hint"]']]),
    'workspace-save': (hero, ['[data-workspace-back]', '[data-save-now]']),
    'mentor-hint': (hero, ['[data-ai="hint"]']),
    'workspace-task': (lambda s: s.workspace(tab='css', todo=True), ['[data-todo-toggle]', '[data-todo-panel]']),
    'workspace-pictures': (pictures, ['[data-pictures-toggle]', '[data-pictures-add]']),
    'mentor-explain': (explain, ['.monaco-editor .selected-text', '[data-ai="explain"]']),
    'mentor-last': (last_answer, [['[data-mentor-last]', '[data-mentor-left]'], '[data-ai-card]']),
    'workspace-check': (broken_code, ['[data-look-here]', '[data-primary]']),
    'workspace-finish': (finish_stage, ['[data-stage-completed-print]', '[data-stage-completed-next]']),
    'project-roadmap': (MAIN('/projects/{almost}'), ['[data-part="projects"] a[href$="/guide"]']),
    'publish-ready': (ready_page, ['a[href$="/site"]']),
    'publish-deploy': (ready_page, ['[data-publish]']),
    'publish-share': (publish, ['[data-copy-link]', '[data-site-open]']),
    'profile-link': (MAIN('/projects/{almost}'), ['a[href*="/certificates/"]']),
    'profile-certificate': (MAIN('/certificates/{certificate}'), ['[data-certificate-print]']),
    'profile-open': (menu, ['[data-menu-profile]']),
    'profile-visibility': (visibility, ['[data-profile-menu] summary', '[data-visibility-toggle]']),
    'profile-pin': (pins, ['[data-pin-toggle="pin"]']),
    'profile-edit': (MAIN('/profile'), ['#avatar-preview', '#name']),
    'arabic-choose': (lambda s: new_project_dialog(s, 'ar'), ['#name-dialog label:has(input[value=ar])']),
    'arabic-page': (lambda s: s.workspace('arabic', tab='html'), ['.monaco-editor .view-line:has-text("lang=") > span']),
    'arabic-write': (lambda s: s.workspace('arabic', tab='html'), [['.monaco-editor .view-line:has-text("h1") > span', '.monaco-editor .view-line:has-text("<p>") > span'], '[data-preview-box]']),
}
PHONE_GUEST = {'phone-login': (log_in_page, [SUBMIT])}
PHONE_LEARNER = {'phone-projects': (MAIN('/projects'), ['[data-new-project]'])}
PHONE_GUIDE = {'phone-guide': (MAIN('/guide'), ['[data-toc-fab]'])}  # last: the guide shows the other pictures

STILL = '*,*::before,*::after{transition:none!important;animation:none!important;caret-color:transparent!important}' \
        '::-webkit-scrollbar{display:none}'


# ───────────────────────── One screenshot ─────────────────────────

def measure(page, targets):
    """The ring around each target, in percent of the picture (x, y, width, height), measured from its left edge."""
    size = page.viewport_size
    boxes = []
    for target in targets:
        if isinstance(target, tuple):
            selector, x, y = target
            place = page.locator(selector).first
            box = place.bounding_box(timeout=5000)
            if place.evaluate("(item) => getComputedStyle(item).direction === 'rtl'"):
                x = 1 - x
            boxes.append([round((box['x'] + box['width'] * x) / size['width'] * 100, 2),
                          round((box['y'] + box['height'] * y) / size['height'] * 100, 2), 0, 0])
            continue
        found = [page.locator(selector).first.bounding_box(timeout=5000) for selector in ([target] if isinstance(target, str) else target)]
        if not all(found):
            raise RuntimeError(f'Not on the page: {target}')
        left, top = min(box['x'] for box in found), min(box['y'] for box in found)
        right, bottom = max(box['x'] + box['width'] for box in found), max(box['y'] + box['height'] for box in found)
        if left < -1 or top < -1 or right > size['width'] + 1 or bottom > size['height'] + 1:
            raise RuntimeError(f'Outside the picture: {target} ({left:.0f}, {top:.0f}, {right:.0f}, {bottom:.0f})')
        # A small target gets some air, and every ring needs room for its line at the edges of the picture
        air = 4 if bottom - top < 24 else 0
        left, top = max(left - air, 4), max(top - air, 4)
        right, bottom = min(right + air, size['width'] - 4), min(bottom + air, size['height'] - 4)
        boxes.append([round(left / size['width'] * 100, 2), round(top / size['height'] * 100, 2),
                      round((right - left) / size['width'] * 100, 2), round((bottom - top) / size['height'] * 100, 2)])
    return boxes


def shoot(shooter, name, open_page, targets, places):
    page = shooter.page
    if open_page is not shooter.opened:
        shooter.opened = None
        open_page(shooter)
        shooter.opened = open_page
    page.add_style_tag(content=STILL)
    page.mouse.move(0, 0)
    page.evaluate('document.fonts.ready.then(() => true)')
    page.wait_for_timeout(500)

    # Bring the target into view; the top of the page stays when it already is
    first = targets[0] if isinstance(targets[0], str) else targets[0][0]  # the first of a list or of a marker
    page.locator(first).first.scroll_into_view_if_needed(timeout=5000)
    page.wait_for_timeout(250)

    boxes = measure(page, targets)
    session = shooter.context.new_cdp_session(page)
    # Without the scale the picture has CSS pixels, not the sharper device pixels
    clip = {**page.evaluate('({ x: scrollX, y: scrollY })'), **page.viewport_size, 'scale': shooter.scale}
    for quality in (84, 76, 66):
        picture = base64.b64decode(session.send('Page.captureScreenshot', {'format': 'webp', 'quality': quality, 'clip': clip})['data'])
        if len(picture) <= MAX_BYTES:
            break
    else:
        raise RuntimeError(f'{name} is larger than {MAX_BYTES} bytes')
    session.detach()

    (PICTURES / f'{name}-{shooter.locale}.webp').write_bytes(picture)
    places[name] = boxes
    print(f'{name}-{shooter.locale}  {len(picture) // 1024} KB', flush=True)


GROUPS = [(GUEST, DESKTOP, None), (UNCONFIRMED, DESKTOP, None), (LEARNER, DESKTOP, 'demo@aurie.test'),
          (PHONE_GUEST, PHONE, None), (PHONE_LEARNER, PHONE, 'demo@aurie.test'), (PHONE_GUIDE, PHONE, None)]


def shoot_language(locale, wanted):
    """Every wanted screenshot in one language, with its own database and server. Returns the ones that failed."""
    ENV['DB_DATABASE'] = f'aurie_guide_screenshots_{locale}'
    port = PORTS[locale]
    places_file = PLACES / f'screenshots-{locale}.json'
    places = json.loads(places_file.read_text(encoding='utf-8')) if places_file.exists() else {}
    php = php_binary()
    failed = []
    server = None
    artisan(php, 'migrate', '--seed', '--force')
    try:
        demo = json.loads(artisan(php, 'guide:screenshots-demo', locale).splitlines()[-1])
        server = start_server(php, port)
        with sync_playwright() as playwright:
            browser = playwright.chromium.launch(args=[f'--host-resolver-rules=MAP aurie.test:80 127.0.0.1:{port}'])
            for group, device, email in GROUPS:
                steps = {name: step for name, step in group.items() if not wanted or name in wanted}
                if not steps:
                    continue
                shooter = Shooter(browser, locale, demo, device)
                if email:
                    shooter.log_in(email)
                for name, (open_page, targets) in steps.items():
                    try:
                        shoot(shooter, name, open_page, targets, places)
                    except Exception as error:  # the others still go on; the run ends with an error
                        seen = Path(tempfile.gettempdir()) / f'guide-failed-{name}-{locale}.png'
                        shooter.page.screenshot(path=seen)
                        failed.append(f'{name}-{locale}: {str(error).splitlines()[0]} (the page: {seen})')
                shooter.context.close()
            browser.close()
    finally:
        if server:
            server.kill()
            server.wait()
        artisan(php, 'guide:screenshots-demo', '--drop')

    PLACES.mkdir(parents=True, exist_ok=True)
    order = [name for group, _, _ in GROUPS for name in group]
    lines = [f'    {json.dumps(name)}: {json.dumps(places[name])}' for name in order if name in places]
    places_file.write_text('{\n' + ',\n'.join(lines) + '\n}\n', encoding='utf-8', newline='\n')
    return failed


def main():
    options = argparse.ArgumentParser()
    options.add_argument('--only', default='', help='names, comma separated')
    options.add_argument('--locale', choices=['en', 'ar'])
    options = options.parse_args()
    wanted = [name for name in options.only.split(',') if name]
    unknown = [name for name in wanted if not any(name in group for group, _, _ in GROUPS)]
    if unknown:
        sys.exit(f'Unknown: {", ".join(unknown)}')

    if options.locale:
        failed = shoot_language(options.locale, wanted)
        sys.exit('\n'.join(['Not taken:', *failed]) if failed else 0)

    runs = [subprocess.Popen([sys.executable, __file__, '--locale', locale, '--only', options.only]) for locale in PORTS]
    sys.exit(max([run.wait() for run in runs]))


if __name__ == '__main__':
    main()
