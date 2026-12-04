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
| `resources/css/app.css` (Phase 3) | Dark `--primary`/`--primary-strong` → solid indigo `#3b45e3` with white text (6.7:1), hover `#4f58eb`; new `--canvas` (light Cloud `#f4f6fb`, dark = background); `bg-brand-gradient` / `text-brand-gradient` utilities; gradient bar on the active sidebar row | User's design call: strong primary CTAs in both modes; Cloud app background with white cards; gradient only on New button, active-nav bar, logo, greeting word. |
| `resources/js/components/app/AppLogo.vue` | Inline TryPost SVG + "trypost.it" → AiWazz kit artwork (light/dark WebP) + "Publish" product word; `mark` = kit's colour icon SVG | Brand. Same props, test ids and em-based sizing, so call sites are unchanged. |
| `public/images/aiwazz/*` | New | Logo (light/dark, with/without tagline), icon, OG image: trimmed/resized from the kit PNG masters, never recoloured. |
| `public/favicon.*`, `favicon-16x16.png`, `favicon-32x32.png`, `apple-touch-icon.png`, `android-chrome-*.png`, `maskable-icon-512x512.png`, `safari-pinned-tab.svg`, `site.webmanifest` | Replaced / new | Kit favicon set; manifest named AiWazz Publish. |
| `public/images/trypost/{icon,logo-light,logo-dark}.png`, `public/images/emails/logo-header.png` | Same paths, AiWazz artwork | MCP server icon and email header keep upstream paths, so no code or template path changes. |
| `resources/views/app.blade.php` (Phase 3) | Title fallback, favicon/manifest/theme-color/description/OG meta, light first-paint `#f4f6fb` | Brand + link previews. GTM and Affonso partials left in place: both render nothing unless `GTM_ID`/Affonso ids are set (they are not set for AiWazz). |
| `resources/js/components/app/AppSidebar.vue` | New button: `bg-brand-gradient`; sidebar gets a right border | Gradient signature; white sidebar on the Cloud canvas. 2 lines changed. |
| `resources/js/layouts/AppSidebarLayout.vue` | `bg-sidebar` → `bg-canvas`, panel gets left margin + soft shadow | Cloud background with a white content card. 2 lines changed. |
| `config/trypost.php` | `changelog.enabled` default false; new `mcp_prompt.enabled` (default false) | Hide TryPost's What's New and the "You haven't connected an AI yet" card. |
| `app/Http/Middleware/App/HandleInertiaRequests.php` | `mcpPrompt()` returns null when `mcp_prompt.enabled` is off | Same; the card only shows when this prop is set. 4 lines. |
| `phpunit.xml` | `CHANGELOG_ENABLED=true`, `MCP_PROMPT_ENABLED=true` | Upstream tests still cover both features. |
| `.env.example`, `resources/js/app.ts`, `docker/Dockerfile` | APP_NAME / fallback / `VITE_APP_NAME` default → AiWazz Publish; changelog + MCP prompt off | Brand. |
| `.github/aiwazz/lint-changed.sh` | New | Lint gate enforces style on our changed files, except files upstream main already fails (reformatting those would make merges painful). |
| `tests/Browser/App/SidebarMenuTest.php` (Phase 3) | Logo assertion: 2 images + "Publish" in Poppins | It pinned the TryPost wordmark. |
