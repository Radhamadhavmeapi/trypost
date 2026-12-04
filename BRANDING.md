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
| `resources/css/app.css` (Phase 3) | Dark `--primary`/`--primary-strong` → solid indigo `#3b45e3` with white text (6.7:1), hover `#4f58eb`; new `--canvas` (light Cloud `#f4f6fb`, dark = background); `brand-gradient` / `brand-gradient-text` utilities (not `bg-*`/`text-*`, so tailwind-merge keeps the solid fallback colour); gradient bar on the active sidebar row | User's design call: strong primary CTAs in both modes; Cloud app background with white cards; gradient only on New button, active-nav bar, logo, greeting word. |
| `resources/js/components/app/AppLogo.vue` | Inline TryPost SVG + "trypost.it" → AiWazz kit artwork (light/dark WebP) + "Publish" product word; `mark` = kit's colour icon SVG | Brand. Same props, test ids and em-based sizing, so call sites are unchanged. |
| `public/images/aiwazz/*` | New | Logo (light/dark, with/without tagline), icon, OG image: trimmed/resized from the kit PNG masters, never recoloured. |
| `public/favicon.*`, `favicon-16x16.png`, `favicon-32x32.png`, `apple-touch-icon.png`, `android-chrome-*.png`, `maskable-icon-512x512.png`, `safari-pinned-tab.svg`, `site.webmanifest` | Replaced / new | Kit favicon set; manifest named AiWazz Publish. |
| `public/images/trypost/{icon,logo-light,logo-dark}.png`, `public/images/emails/logo-header.png` | Same paths, AiWazz artwork | MCP server icon and email header keep upstream paths, so no code or template path changes. |
| `resources/views/app.blade.php` (Phase 3) | Title fallback, favicon/manifest/theme-color/description/OG meta, light first-paint `#f4f6fb` | Brand + link previews. GTM and Affonso partials left in place: both render nothing unless `GTM_ID`/Affonso ids are set (they are not set for AiWazz). |
| `resources/js/components/app/AppSidebar.vue` | New button: `brand-gradient`; sidebar gets a right border | Gradient signature; white sidebar on the Cloud canvas. 2 lines changed. |
| `resources/js/layouts/AppSidebarLayout.vue` | `bg-sidebar` → `bg-canvas`, panel gets left margin + soft shadow | Cloud background with a white content card. 2 lines changed. |
| `config/trypost.php` | `changelog.enabled` default false; new `mcp_prompt.enabled` (default false) | Hide TryPost's What's New and the "You haven't connected an AI yet" card. |
| `app/Http/Middleware/App/HandleInertiaRequests.php` | `mcpPrompt()` returns null when `mcp_prompt.enabled` is off | Same; the card only shows when this prop is set. 4 lines. |
| `phpunit.xml` | `CHANGELOG_ENABLED=true`, `MCP_PROMPT_ENABLED=true` | Upstream tests still cover both features. |
| `.env.example`, `resources/js/app.ts`, `docker/Dockerfile` | APP_NAME / fallback / `VITE_APP_NAME` default → AiWazz Publish; changelog + MCP prompt off | Brand. |
| `.github/aiwazz/lint-changed.sh` | New | Lint gate enforces style on our changed files, except files upstream main already fails (reformatting those would make merges painful). |
| `tests/Browser/App/SidebarMenuTest.php` (Phase 3) | Logo assertion: 2 images + "Publish" in Poppins | It pinned the TryPost wordmark. |
| `lang/*/*.php` (17 locales, 222 files) | Brand word only: "TryPost.it"/"TryPost" → "AiWazz Publish" in values; keys untouched. `channels.php` `signature` ("Paulo from TryPost.it", TryPost's founder) → "AiWazz Publish" | Brand, per the brief: nothing retranslated. |
| Tests quoting that copy: `AuthLanguageSwitcherTest`, `AuthTitlesTest`, `ComposerMediaSourcesTest`, `McpSettingsTest`, `PostingStreakTest`, `DeleteAccountCopyTest`, `ChatGptSignInTest`, `MailLocalizationTest`, `MailRenderingTest`, `AuthStandardFormTest`, `AuthReviewsTest` | Expected strings/links → AiWazz values | They assert the visible copy and links. |
| `app/Http/Middleware/Mcp/ChallengeChatGptToolCalls.php`, `config/app.php`, `config/mail.php`, `resources/views/vendor/mail/html/header.blade.php`, `resources/js/lib/app/streakShareImage.ts` | "TryPost" → "AiWazz Publish" in user-visible text/defaults | Brand. MCP tool descriptions (read by AI clients, not users), log messages and admin-only pages keep upstream wording to stay merge-friendly. |
| `resources/js/lib/app/aiwazzMark.ts` (new), `resources/js/lib/app/shareCard/frame.ts` | Share images draw the AiWazz mark instead of TryPost's | Brand on streak/insight share cards. |
| `maizzle/components/{header,footer}.html` → rebuilt `resources/views/mail/*.blade.php` | Logo links to the app; footer: "Sent by the AiWazz Publish team", WhatsApp + email support, © AiWazz · Powered by open-source TryPost · Source code. TryPost GitHub/X/YouTube/Discord/Instagram icons removed | Brand, support contacts (no phone), AGPL source link. Rebuilt with `cd maizzle && npm ci && npm run build`. |
| `resources/js/components/app/WorkspaceMenuContent.vue` | Help: WhatsApp chat + email; Community: fork source code. Discord, feature requests, TryPost docs links removed | Support is WhatsApp + email. Status/chat entries already hidden when self-hosted. |
| `resources/js/components/app/AiwazzFooter.vue` (new); used in `AuthSplitLayout.vue` and `AppSidebar.vue` | Privacy · Terms · Data deletion links + "Powered by open-source TryPost · Source code" | Legal pages (served by this app) and AGPL §13 notice, visible on auth pages and in the app sidebar. |
| `resources/js/components/app/auth/AiwazzAuthPanel.vue` (new), `resources/js/layouts/AuthSplitLayout.vue` | Login/register side panel: AiWazz logo, headline, scheduled-posts illustration; full logo above the form | Replaces TryPost's customer reviews and G2 badge (not ours to show). |
| `config/trypost.php` (legal), `HandleInertiaRequests.php` (`legal.dataDeletion`), `resources/js/types/index.d.ts` | Legal URLs default to `APP_URL/legal/{terms,privacy,data-deletion}` | The pages this app serves (routes/aiwazz.php). |
| `resources/js/pages/app/auth/Blocked.vue`, `resources/js/components/settings/BuildVersion.vue` | Support email → radhamadhavwebstore@gmail.com; commit links → this fork | Support contact; AGPL source. |
| `public/images/aiwazz/og-image.png` | Generated: kit logo + "Publish" + one line, Poppins | The kit's social image advertises the voice product ("Type it, hear it"), not Publish. |
| `routes/aiwazz.php` (new), `routes/web.php` (+1 require line) | Public routes `/legal/privacy`, `/legal/terms`, `/legal/data-deletion` (`Route::view`) | Real legal pages for users, Meta and Google review; no login, no JavaScript needed. |
| `resources/views/aiwazz/legal/*.blade.php` (new) | Brand-styled layout + Privacy Policy, Terms of Service, Data Deletion Instructions (RadhaMadhav WebStore LLP) | Required for Meta/YouTube app review. Retention figure is read from `trypost.posts.history_retention_days`, so the page matches the app's real setting. |
| `tests/Feature/App/AiwazzLegalPagesTest.php` (new) | Pages are public and contain the required sections and links | Guards the legal text. |
| `maizzle/components/footer.html` (+ rebuilt mails) | Privacy · Terms · Data deletion links from config | Legal links in every email. |
| `.github/aiwazz/preview/screenshots.mjs`, `aiwazz-preview.yml` | Legal pages screenshotted; CI step fetches each URL and checks for the policy headings | Proves the pages serve real text, not an empty shell. |
| `lang/*/{auth,mail,analytics,billing}.php` (5 keys) | "AiWazz Publish" → "AiWazz" in `auth.login.title`, `auth.register.title`, `mail.*.open_in_app`, `analytics.posting_streak.rank_tooltip`, `billing.plans.features.mcp` | Upstream's SingleLineCopyTest caps these one-line labels; the full name overflows them. |
| `tests/Browser/App/SidebarLanguageSwitchTest.php` | Expected support links → WhatsApp, email, fork source | Matches the new help menu. |
| `tests/Browser/App/ChangelogTest.php` (+1 wait) | "Back between two entries" waits until Inertia has written its page into `history.state` before copying the entry | The test raced Inertia's async history write (fails on upstream main too, 1 in 6; every time on our build). Real Back navigation is unaffected. |
| `.github/workflows/tests.yml` (input `browser`), `aiwazz-preview.yml` (`full_browser_suite`) | Pushes run lint, backend tests, legal-page check, screenshots; the upstream browser suite runs only from a manual "Run workflow" with `full_browser_suite` ticked | User's speed-up rule: full browser suite once, before the Phase 6 deploy. Upstream's own push/PR runs are unchanged (input defaults to true). |

## Known-flaky upstream browser tests

Checked against upstream `main` before treating as flaky. Re-run once; only fix failures our changes cause.

| Test | Upstream main | Our branch | Status |
|---|---|---|---|
| `ChangelogTest > a browser Back between two entries of the same page closes the modal too` | Fails 1 of last 6 runs | Failed every run | Race in the test (copied `history.state` before Inertia wrote it); fixed with one wait, see above. |
| `CalendarDragAndDropTest > two drops in a row both land` | Not seen failing in the last 10 runs | Failed once (a0ec1ee); earlier runs passed | Two back-to-back synthetic drags; re-run pending. Recheck in the pre-deploy full run. |
| `resources/js/components/app/AppTopBar.vue` (new), `AppSidebarLayout.vue` | Desktop top bar on the Cloud canvas: sidebar toggle, breadcrumb (workspace › section), search button opening the existing ⌘K palette, theme toggle, account menu. The page now sits in a white card below it (same test ids; mobile bar unchanged) | Phase 4 shell to the MsgCrm/MeAPI reference. Reuses existing translated strings, no new lang keys. |
| `resources/js/components/app/SidebarWorkspacePill.vue` (new), `AppSidebar.vue` (+2 lines) | Workspace switcher pill under the logo, opening the existing workspace menu | Phase 4 sidebar reference (MeAPI / WBoTCRM / WaBaCRM switching). |
| `resources/css/app.css` (Phase 4) | Sidebar group labels uppercase/small caps style, pill count badges, medium-weight active row | Reference style via data attributes, so the shadcn sidebar components stay untouched. |
| `app/Http/Controllers/App/AiwazzDashboardController.php` (new), `routes/aiwazz.php` | `/dashboard` (route `aiwazz.dashboard`): read-only counts and lists of the current workspace's posts (scheduled, published 30 days, drafts, failed, pending approval, daily series, next 6 posts, last 6 results). Same middleware as the calendar; authorises `view` on the workspace | Phase 4 dashboard. Upstream has none; no writes, no new tables, no API/MCP change. `/` still redirects to the calendar as upstream does. |
| `resources/js/pages/app/AiwazzDashboard.vue` (new) | Greeting with the first name in the brand gradient, KPI cards with SVG sparklines, 30-day published chart, channels card (from the shared `channels` prop), upcoming and recent lists, reconnect/approval banners. Buttons open the existing composer and connect dialog | Phase 4 dashboard to the reference. Plain SVG/CSS, no new chart dependency. |
| `lang/*/aiwazz.php` (new, 17 locales) | Dashboard strings | New file so upstream lang files stay untouched; counts use "Label: n" to avoid plural rules. |
| `AppSidebar.vue` (+7 lines), `AppTopBar.vue` | "Dashboard" first nav item; breadcrumb section for `/dashboard` | Reach the dashboard. |
| `tests/Feature/App/AiwazzDashboardTest.php` (new) | Guest redirect, workspace-scoped counts and lists, outsider forbidden | Covers the new route. |
