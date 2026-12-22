---
name: aurie-certificate-design
description: Use when designing, changing or implementing the Aurie stage-completion certificate: the dialog preview, the printable certificate page, its texts, Arabic RTL and print rules.
---

# Aurie certificate design

The certificate is given once per learner per stage, when the learner completes the last step of a stage. Follow this spec so the dialog preview, the printable page and any future profile card look the same. CLAUDE.md house rules win over anything here.

## Look
- Violet Dusk palette only, no Tailwind gray/slate: card white on an ivory `#F8F4E9` background; one accent colour, plum `#502D55`; text ink `#2B1730`, secondary/muted `#6E5B70`; dividers line `#ECE4DC`.
- Double border: outer 1.5px plum `#502D55`, inner 0.5px plum `#502D55`, 5px gap, small radius (10px outer, 6px inner).
- Centred layout, top to bottom:
  1. Aurie logo in serif italic (`font-serif italic`, Newsreader), plum `#502D55`, about 22px (larger on the print page).
  2. Small caps label, letter-spaced, sans (Inter): "CERTIFICATE OF COMPLETION" (muted `#6E5B70`).
  3. "This certifies that" (muted `#6E5B70`).
  4. Learner name in serif (`font-serif`, Newsreader; Tajawal in Arabic through `html[lang="ar"] .font-serif`), about 24px, ink `#2B1730`.
  5. "completed the stage", then the stage title (medium weight, ink), then the project name (muted, small).
  6. Footer row: issue date on one side, certificate ID on the other (muted `#6E5B70`, 11px), above a line `#ECE4DC` divider.
- No gradients, shadows, glows, icons or clip-art. Flat and calm.

## Texts
- Every string exists in English and Arabic (`resources/lang/{en,ar}`), flash and validation messages included.
- English: "Certificate of completion", "This certifies that", "completed the stage", "Stage complete", "You finished <stage title>".
- Buttons: "Print or save as PDF", "All stages", "Next stage". No arrows (→) in buttons or links.
- System text never uses "please", "successfully" or "!".
- Arabic: simple Modern Standard Arabic that readers in every Arab country understand, no dialect, no «الـ» before a Latin word. Stage = مرحلة, project = مشروع. Do not write final Arabic yourself: list each new or changed key in `arabic_strings.txt` as "key = text" for the owner to rewrite.
- The learner name is shown exactly as written, in whichever language it is in.

## Buttons and links
- Buttons are plain: solid colour, ~8px corners (`rounded-lg`), optional small icon + label, slightly darker on hover, `transition-colors`. No pills, gradients, glows or bounce.
- "Next stage" is the one primary button: plum `#502D55` background, ivory/white text, darker on hover. Hidden on the last stage of a project, and then "All stages" becomes the primary.
- "All stages" and "Print or save as PDF" are secondary: white or ivory background, plum `#502D55` text, line `#ECE4DC` border.
- The "Certificate" link on the stage list is a standalone link: plum `#502D55`, semibold, mauve `#935073` on hover. Never underlined (not on hover, focus or press); keyboard focus is a visible outline.

## Certificate ID and data
- Format AUR-<year>-<5 digit number>, unique.
- Table certificates: id, user_id, stage_id, unique code, issued_at, unique(user_id, stage_id).
- Issue once, idempotent: completing again never creates a second certificate or changes the date.

## Pages
- Dialog "Stage complete": check circle (peach `#F6DBC0` circle with a plum `#502D55` check; no green), title, subtitle, certificate preview, then the three buttons.
- Page /certificates/{code}: owner only (auth required), built for printing.
- Reopen from the stage list through a small "Certificate" link on completed stages.
- Profile display is postponed: do not build it until asked. Keep the data ready for it.

## Building it
- Learner pages use `layouts/project`: no Alpine and no app.js, plain JS only; toggle visibility with the `hidden` class (the `hidden` attribute loses to `flex`/`grid`).
- Styles come from `resources/css/learner.css`; write full class names in views or `public/js` and run `npm run build` after changing classes.
- RTL with logical properties only (`ms-/me-/ps-/pe-`, `text-start/end`, `inset-inline-*`).

## Print and PDF
- No PDF library (Arabic text breaks in most PHP PDF tools). Use print CSS and a button that calls window.print().
- Print CSS: A4 landscape, hide all app chrome, exact colours (print-color-adjust: exact), no page break inside the card, centred with margins.

## RTL and accessibility
- In Arabic RTL mirror the footer row (date and ID swap sides); the centred layout stays.
- Text contrast is at least 4.5:1 (ink and muted on white/ivory pass; check any new pairing). The certificate is meant to be printed, so it is always light even when the app is dark.
- The dialog traps focus, closes with Esc, first focus goes to "Next stage" (or "All stages" on the last stage).

## Tests
- Pest feature tests; run `vendor/bin/pint --dirty --format agent` after PHP changes.
- Certificate created on completion, only once.
- Only the owner can open it.
- Dialog data is correct.
- "Next stage" hidden on the last stage.
- Page renders in English and Arabic.
- `NoLinkUnderlinesTest` still passes.
- Screenshots at desktop 1440 and mobile 390, English and Arabic, dialog and print page; report what looks wrong.
