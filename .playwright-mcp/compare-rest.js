// Renders each page twice: as served (built learner.css) and with the old Tailwind CDN swapped in
// for the built stylesheet (in the browser only, no file changes), then counts differing pixels.
async (page) => {
  const B = 'http://final_year_project_git.test';
  const pages = [
    ['dashboard', '/learner/dashboard'], ['projects', '/projects'], ['new-project', '/projects/create'],
    ['roadmap', '/projects/3'], ['guide', '/projects/3/stages/1/guide'], ['profile', '/profile'],
    ['workspace', '/projects/3/stages/2/workspace'],
    ['terms', '/terms'], ['privacy', '/privacy'], ['contact', '/contact'],
  ];
  const CDN = `<script src="https://cdn.tailwindcss.com"></script><script>tailwind.config={theme:{extend:{colors:{deep:'#502D55',mauve:'#935073',peach:'#F6DBC0',ink:'#0F172A'},fontFamily:{serif:['Newsreader','Georgia','serif'],sans:['Inter','system-ui','sans-serif']}}}};</script>`;
  const browser = page.context().browser();
  const state = await page.context().storageState();
  const results = [];
  const differ = await page.context().newPage();
  await differ.goto(B + '/terms');

  const JOBS = [['en', 390, ['roadmap', 'guide', 'profile', 'workspace', 'terms', 'privacy', 'contact']], ['ar', 390, ['workspace', 'terms', 'privacy', 'contact']]];
  for (const [lang, width, only] of JOBS) {
    {
      const mobile = width === 390;
      const ctx = await browser.newContext({ storageState: state, viewport: { width, height: mobile ? 844 : 900 }, isMobile: mobile, hasTouch: mobile, deviceScaleFactor: 1, reducedMotion: 'reduce' });
      const p = await ctx.newPage();
      await p.goto(B + '/language/' + lang);
      let mode = 'build';
      let usesLearnerCss = {};
      await p.route(u => u.hostname === 'final_year_project_git.test', async (route) => {
        if (route.request().resourceType() !== 'document') return route.continue();
        const resp = await route.fetch();
        let body = await resp.text();
        // built file (learner-HASH.css) or the Vite dev server (resources/css/learner.css)
        const LEARNER = /<link[^>]*(?:learner-[^"'>]+|resources\/css\/learner)\.css[^>]*>/g;
        if (mode === 'cdn' && LEARNER.test(body)) {
          body = body.replace(LEARNER, '').replace('</head>', CDN + '</head>');
        }
        await route.fulfill({ response: resp, body });
      });
      for (const [name, path] of pages.filter(([n]) => only.includes(n))) {
       try {
        const shots = {};
        usesLearnerCss[name] = '';
        for (mode of ['build', 'cdn']) {
          await p.goto(B + path, { waitUntil: 'networkidle' });
          await p.waitForTimeout(name === 'workspace' ? 4000 : 1500);
          await p.mouse.move(0, 0);
          // what this screenshot really used: learner (built/dev), cdn, app (legal pages)
          const used = await p.evaluate(() => [
            document.querySelector('link[href*="learner"]') && 'learner',
            document.querySelector('script[src*="cdn.tailwindcss"]') && 'cdn',
            document.querySelector('link[href*="app."], link[href*="css/app"]') && 'app',
          ].filter(Boolean).join('+') || 'none');
          usesLearnerCss[name] = (usesLearnerCss[name] ? usesLearnerCss[name] + ' -> ' : '') + used;
          shots[mode] = await p.screenshot({ fullPage: true, path: mode === 'build' ? `.playwright-mcp/evidence/${name}-${lang}-${width}.png` : (name === 'roadmap' ? `.playwright-mcp/evidence/_cdn-${name}-${lang}-${width}.png` : undefined) });
        }
        const diff = await differ.evaluate(async ([a, b]) => {
          const load = (s) => new Promise((r) => { const i = new Image(); i.onload = () => r(i); i.src = 'data:image/png;base64,' + s; });
          const [x, y] = await Promise.all([load(a), load(b)]);
          if (x.width !== y.width || x.height !== y.height) return { sizeA: [x.width, x.height], sizeB: [y.width, y.height], pct: 'size differs' };
          const c = (img) => { const cv = document.createElement('canvas'); cv.width = img.width; cv.height = img.height; const g = cv.getContext('2d'); g.drawImage(img, 0, 0); return g.getImageData(0, 0, img.width, img.height).data; };
          const d1 = c(x), d2 = c(y); let n = 0;
          for (let i = 0; i < d1.length; i += 4) if (Math.abs(d1[i] - d2[i]) > 16 || Math.abs(d1[i + 1] - d2[i + 1]) > 16 || Math.abs(d1[i + 2] - d2[i + 2]) > 16) n++;
          return { size: [x.width, x.height], diffPixels: n, pct: +(100 * n / (x.width * x.height)).toFixed(3) };
        }, [shots.build.toString('base64'), shots.cdn.toString('base64')]);
        results.push({ page: name, lang, width, learnerCss: usesLearnerCss[name], ...diff });
       } catch (e) { results.push({ page: name, lang, width, learnerCss: usesLearnerCss[name] || '?', pct: 'ERROR ' + String(e.message).split(String.fromCharCode(10))[0] }); }
      }
      await ctx.close();
    }
  }
  await differ.close();
  return results.map(r => `${r.page.padEnd(12)} ${r.lang} ${String(r.width).padEnd(4)} css=${r.learnerCss.padEnd(16)} ${r.size ? r.size.join('x') : ''} diff=${r.pct}${r.diffPixels !== undefined ? '% (' + r.diffPixels + ' px)' : ' ' + JSON.stringify(r)}`).join('\n');
}
