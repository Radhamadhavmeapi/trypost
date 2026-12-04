# AiWazz Publish: changed files

AiWazz Publish is a modified version of [TryPost](https://github.com/trypostit/trypost), licensed under AGPL-3.0 (see `LICENSE.md`). The modified source is public at https://github.com/Radhamadhavmeapi/trypost (branch `aiwazz`).

Rule for this fork: restyle, don't rewrite. Only design tokens, layouts, shared components, logos and brand strings change. Business logic, migrations, API and MCP behaviour stay as upstream so upstream merges remain easy.

Design tokens source: `brand/brand.json` in the AiWazz project folder (outside this repo), derived from AiWazz Brand Kit v1.0.

| File | Change | Reason |
|---|---|---|
| `BRANDING.md` | New | This list |
| `BRANDING_PROGRESS.md` | New | Phase checklist |
| `.github/workflows/aiwazz-preview.yml` | New | On push to `aiwazz`: lint (check-only), upstream tests, build image, run with compose, seed demo data, Playwright screenshots → artifact + `aiwazz-screenshots` branch. No local Docker needed. |
| `.github/aiwazz/preview/*` | New | Preview-only compose stack, supervisord without workers/scheduler, demo seed script (refuses non-localhost APP_URL), screenshot + gallery scripts. Not shipped in the image (`.github` is in `.dockerignore`). |
| `.github/workflows/tests.yml` | +1 line `workflow_call:` | Lets the preview reuse the upstream test suite unchanged. |
| `resources/css/app.css` | Token values only (`:root`, `.dark`, dark dialog `--muted`) + `@import './fonts.css'`; added `--brand-gradient` | AiWazz colours (Royal Indigo primary, slate neutrals, Ink dark-mode background; other dark surfaces keep upstream luminance steps with a cool tint so DarkModeSurfacesTest holds), 10px radius, cool soft shadows, Poppins headings (logo font left as upstream until the logo swap). Self-hosted faces use the plain family names Inter and JetBrains Mono, which the test helper waitForWebFonts looks for. Variable names unchanged so components need no edits. |
| `resources/css/fonts.css`, `resources/fonts/*` | New | Self-hosted Inter, Poppins (500–700), JetBrains Mono woff2 (latin, latin-ext, cyrillic, greek) with `font-display: swap`; OFL licences included. No new npm dependency. |
| `resources/views/app.blade.php` | Removed Google Fonts links; dark first-paint colour `#0a0a0b` | Self-hosted fonts; match the new dark background. |
| `tests/Feature/App/DesignSystemTest.php` | Expected token values → AiWazz values; Google Fonts check → self-hosted fonts check | The test pins the design system; it now pins ours. Same assertions otherwise. |
| `tests/Browser/App/SidebarMenuTest.php`, `tests/Browser/App/ComposerPreviewTest.php` | Expected RGB colours / radius (8px → 10px) → AiWazz values | Same reason: they pin exact brand colours and the radius. |
| `.github/workflows/aiwazz-image.yml` | New (reusable) | Called as the last job of the preview, after lint + tests + screenshots pass: build `production` linux/amd64 and push `ghcr.io/radhamadhavmeapi/trypost:aiwazz` + `:<short-sha>` with AiWazz `VITE_*` build args. Skips with a warning until the `AIWAZZ_REVERB_APP_KEY` secret exists. |
