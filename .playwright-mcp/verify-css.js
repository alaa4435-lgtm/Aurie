// Screenshots every learner page twice: with the built learner.css (what ships) and with the old
// Tailwind CDN + its config swapped back in by rewriting the HTML inside the browser (no file is
// touched), then counts the pixels that differ. LOCALE / WIDTH are replaced per run.
async (page) => {
  const LOCALE = '__LOCALE__';
  const WIDTH = __WIDTH__;
  const B = 'http://final_year_project_git.test';
  const PAGES = [
    ['dashboard', '/dashboard', true],
    ['projects', '/projects', true],
    ['new-project', '/projects/create', true],
    ['roadmap', '/projects/3', true],
    ['guide', '/projects/3/stages/1/guide', true],
    ['workspace', '/projects/3/stages/2/workspace', true],
    ['profile', '/profile', true],
    ['terms', '/terms', false],
    ['privacy', '/privacy', false],
    ['contact', '/contact', false],
  ];
  const CDN = `<script src="https://cdn.tailwindcss.com"></script><script>tailwind.config = { theme: { extend: {
      colors: { deep: '#502D55', mauve: '#935073', peach: '#F6DBC0', ink: '#0F172A' },
      fontFamily: { serif: ['Newsreader', 'Georgia', 'serif'], sans: ['Inter', 'system-ui', 'sans-serif'] } } } };</script>`;
  const STILL = '.monaco-editor .cursor, .monaco-editor .cursors-layer { visibility: hidden !important; } *, *::before, *::after { caret-color: transparent !important; }';

  // Every learner page gets ONE stylesheet: the real build file ("built") or the old CDN ("cdn").
  // The Vite dev server tags (public/hot) are taken out so neither run uses it.
  const BUILT = '<link rel="stylesheet" href="/build/assets/__BUILT_CSS__">';
  let mode = 'built';
  await page.route(B + '/**', async (route) => {
    if (route.request().resourceType() !== 'document') {
      return route.continue();
    }
    const response = await route.fetch();
    let html = await response.text();
    if (/resources\/css\/learner\.css|\/learner-[^"]+\.css/.test(html)) {
      html = html
        .replace(/<script[^>]+@vite\/client[^>]*><\/script>/g, '')
        .replace(/<link[^>]+(resources\/css\/learner\.css|\/learner-[^"]+\.css)"[^>]*>/g, '')
        .replace('</head>', (mode === 'cdn' ? CDN : BUILT) + '</head>');
    }
    return route.fulfill({ response, body: html });
  });

  await page.emulateMedia({ reducedMotion: 'reduce' });
  await page.goto(B + '/language/' + LOCALE);
  await page.setViewportSize({ width: WIDTH, height: WIDTH === 1440 ? 900 : 844 });

  const pending = [];
  for (const [name, url, onLayout] of PAGES) {
    const row = { page: name, locale: LOCALE, width: WIDTH };
    for (const current of onLayout ? ['built', 'cdn'] : ['built']) {
      mode = current;
      try {
        await page.goto(B + url);
        await page.addStyleTag({ content: STILL });
        await page.waitForTimeout(url.includes('workspace') ? 5500 : 1800);
        row[current + 'Styles'] = await page.evaluate(() => ({
          buildFile: !!document.querySelector('link[href*="/build/assets/learner-"]'),
          cdn: !!document.querySelector('script[src*="cdn.tailwindcss"]'),
          devServer: !!document.querySelector('[href*=":5173"],[src*=":5173"]'),
        }));
        const file = `.playwright-mcp/verify/${name}-${LOCALE}-${WIDTH}${current === 'cdn' ? '-cdn' : ''}.png`;
        row[current] = (await page.screenshot({ path: file, fullPage: !url.includes('workspace'), timeout: 90000 })).toString('base64');
      } catch (error) {
        row.error = `${current}: ${String(error.message).slice(0, 120)}`;
      }
    }
    pending.push(row);
  }
  await page.unroute(B + '/**');

  // Compare in this same tab
  await page.goto('about:blank');
  const results = [];
  for (const row of pending) {
    if (row.built && row.cdn) {
      row.diff = await page.evaluate(async ([a, b]) => {
        const load = (src) => new Promise((ok) => { const i = new Image(); i.onload = () => ok(i); i.src = 'data:image/png;base64,' + src; });
        const [ia, ib] = await Promise.all([load(a), load(b)]);
        if (ia.width !== ib.width || ia.height !== ib.height) {
          return { sameSize: false, built: [ia.width, ia.height], cdn: [ib.width, ib.height] };
        }
        const pixels = (img) => { const c = document.createElement('canvas'); c.width = img.width; c.height = img.height; const x = c.getContext('2d'); x.drawImage(img, 0, 0); return x.getImageData(0, 0, img.width, img.height).data; };
        const da = pixels(ia), db = pixels(ib);
        let n = 0, minX = 1e9, minY = 1e9, maxX = -1, maxY = -1;
        for (let p = 0; p < da.length; p += 4) {
          if (Math.abs(da[p] - db[p]) + Math.abs(da[p + 1] - db[p + 1]) + Math.abs(da[p + 2] - db[p + 2]) > 24) {
            n++; const k = p / 4, x = k % ia.width, y = Math.floor(k / ia.width);
            minX = Math.min(minX, x); maxX = Math.max(maxX, x); minY = Math.min(minY, y); maxY = Math.max(maxY, y);
          }
        }
        return { sameSize: true, size: [ia.width, ia.height], differentPixels: n, box: n ? [minX, minY, maxX, maxY] : null };
      }, [row.built, row.cdn]);
    }
    delete row.built; delete row.cdn;
    results.push(row);
  }

  return results;
}
