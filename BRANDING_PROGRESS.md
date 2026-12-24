# AiWazz Publish: branding progress

Fork of TryPost (AGPL-3.0) rebranded as **AiWazz Publish** for https://publish.aiwazz.in.
Branch `aiwazz`; upstream = https://github.com/trypostit/trypost. Every changed file and the reason is listed in [BRANDING.md](BRANDING.md).

## Phase 1: Setup and reading ✅
- [x] Clone fork (over HTTPS via `gh`: the local SSH key is not registered on GitHub), branch `aiwazz` from `main` (`71af9ad7`)
- [x] Remote `upstream` added; fork was level with upstream/main at start (0 behind / 0 ahead)
- [x] Brand kit unzipped to `../brand/kit/`; README + guidelines PDF read
- [x] `../brand/brand.json` written (colours, neutral scale, states, fonts, radius, logo paths, usage rules)
- [x] UI architecture read and summarised (see "File map" below)

## Preview pipeline (no local Docker; plan change 2026-12-04) ⏳
- [x] `aiwazz-preview.yml`: lint + upstream tests + compose preview + seeded demo data + screenshots
- [x] Screenshots → artifact and `aiwazz-screenshots` branch (baseline = first run, latest = each run)
- [x] `aiwazz-image.yml`: GHCR build gated on a green preview
- [x] Run 1 (20137c1): all upstream tests green; seed bug + strict-lint failures fixed in db2ca27
- [x] First green preview run (baseline = db2ca27, TryPost look)
- Lint gate = files changed vs upstream only: upstream main itself fails Prettier (428 files) and ESLint import/order (415) in check mode.

## Phase 2: Design direction ⏳
- [x] AiWazz tokens (light + dark) in `app.css`, self-hosted fonts (contrast-checked)
- [x] Preview screenshots with the new tokens (491d751): lint, backend tests, browser shards 1+3 and screenshots green
- [x] Direction approved by the user, with 4 adjustments (solid indigo dark CTA, gradient only as signature, Cloud canvas, hide the AI prompt)

## Phase 3: Branding ⏳ (pushed, preview running)
- [x] The 4 adjustments: dark CTA solid indigo #3b45e3 + white text; gradient on New button, active-nav bar, logo (greeting word comes with the Phase 4 dashboard); Cloud canvas + white panel; "connect an AI" card hidden (`MCP_PROMPT_ENABLED`, default off)
- [x] APP_NAME / VITE_APP_NAME, `<title>`, meta tags, OG image, PWA manifest
- [x] `lang/*`: brand word only (TryPost → AiWazz Publish), 17 locales
- [x] Logos: sidebar (full + icon), auth, MCP authorise, emails (maizzle rebuilt), favicon set, share images
- [x] Changelog/What's New off by default; Discord/community/docs links replaced; GTM/Affonso render nothing without ids (none set)
- [x] Support links → WhatsApp https://wa.me/919167696213 + accounts@radhamadhavwebstore.com (changed 24 Dec 2026)
- [x] Footer: privacy, terms, data deletion + "Powered by open-source TryPost · Source code"
- [x] Real legal pages served by the app: /legal/privacy, /legal/terms, /legal/data-deletion (login.aiwazz.in/legal/* is only the voice app's empty shell, so not used). Data-deletion URL is the one to give Meta.
- [x] Login: TryPost testimonials + G2 badge replaced by an AiWazz brand panel
- [ ] Screenshots checked

## CI rule (user, 2026-12-04)
- Every push: lint, backend tests, legal-page check, screenshots. Full browser suite once before Phase 6 (Actions → AiWazz preview → Run workflow → tick "full browser suite"); failures re-run once, then compared with upstream main; known-flaky list in BRANDING.md.
- Phase 4 in batches: (1) shell + sidebar + top bar, (2) dashboard, (3) pages.

## Phase 4: UI restyle
- [ ] Tokens (light + dark), self-hosted fonts
- [x] Batch 1: sidebar (workspace pill, uppercase labels, pill badges, gradient active bar) + top bar (toggle, breadcrumb, ⌘K search, theme, account). No usage meter / upgrade card: self-hosted has no plans or limits to show.
- [x] Batch 2: dashboard at /dashboard (greeting, KPI sparklines, 30-day chart, channels, upcoming/recent, banners); read-only controller; 17-locale copy in lang/*/aiwazz.php
- [ ] Shared components, auth split layout, MCP authorise screen
- [ ] Key pages, responsive, dark mode
- [ ] Local Docker run, seeded data, Playwright screenshots → `screenshots/`
- [ ] Tests + linters pass

## Phase 5: Build pipeline
- [ ] GH Actions: build `production` linux/amd64 on push to `aiwazz` → `ghcr.io/radhamadhavmeapi/trypost:aiwazz` + `:<short-sha>`
- [ ] `VITE_REVERB_APP_KEY` as Actions secret
- [ ] First green build

## Phase 6: Deploy
User decisions (2026-12-04): no disk upgrade; make room safely; **stop line is now 2 GB free** (was 3 GB).
- [ ] Before snapshot (disk, RAM, containers, image tag **and digest** of the running TryPost image; AiWazz URLs return 200)
- [ ] Backup `/opt/aiwazz-video/trypost/` (compose, env, overrides) + Postgres dump to `/root/backups/<date>-branding/`
- [ ] Free space, Docker first: `docker builder prune`, remove dangling images
- [ ] Free space outside Docker, **list items + sizes and get the user's OK first**: `apt-get clean`, journald vacuum to 200 MB, rotated/compressed logs older than 7 days in `/var/log` and `/www/wwwlogs`, aaPanel temp/backup files only if clearly temporary. Never AiWazz data.
- [ ] Rollback = re-pull the recorded old tag/digest from the registry; the old local image may be removed before the pull if space needs it. Note: Docker won't remove an image a running container uses, so that path means stopping TryPost briefly (short downtime) before the pull.
- [ ] Stop and tell the user if free space would drop under 2 GB at any point
- [ ] Pull `:<sha>`, point compose at it, keep overrides, APP_NAME, Reverb, migrate, caches, health checks; roll back at once on failure
- [ ] After: report disk free + RAM; aiwazz.in, login.aiwazz.in, 127.0.0.1:8100 return 200; /legal/* serve their text
- [ ] `scripts/update-aiwazz-publish.sh`

## Open items / blockers
- Upstream browser tests are flaky on upstream main too (7 of 10 recent runs red). `ChangelogTest > a browser Back between two entries` fails upstream as well (run 47150167645). Re-run the failed job before treating a browser failure as ours.
- Phase 3: login page shows TryPost customer testimonials and a G2 badge; remove or replace (not ours to show). MCP "connect an AI" prompt also shows over pages.
- No local Docker by decision: all builds and previews run on GitHub Actions.
- WhatsApp support: https://wa.me/919167696213 (Phase 3).
- `AIWAZZ_REVERB_APP_KEY` repo secret not set yet (image workflow stops until it is).
- No dashboard page exists upstream: `/` redirects to the calendar. A home dashboard means one new page + route (see Phase 4 note in BRANDING.md once decided).

## File map (what controls what)
| Area | Files |
|---|---|
| Colours, radius, fonts, shadows (light + dark) | `resources/css/app.css` (`:root` / `.dark` variables + `@theme inline`) |
| shadcn-vue primitives | `resources/js/components/ui/*` (style `new-york-v4`, `components.json`) |
| App shell | `resources/js/layouts/AppSidebarLayout.vue`, `components/app/AppSidebar.vue`, `NavMain.vue`, `NavChannels.vue`, `AppHeader.vue`, `AppHeaderActions.vue`, `WorkspaceMenuContent.vue` (help/Discord/GitHub/status links) |
| Logo | `resources/js/components/app/AppLogo.vue` (inline SVG + "trypost.it" text, used everywhere) |
| Auth / OAuth | `layouts/AuthSplitLayout.vue`, `AuthLayout.vue`, `AuthorizeLayout.vue`, `pages/app/auth/*`, `pages/app/mcp/Authorize.vue` |
| Command palette | `components/app/command-palette/*` (already exists) |
| Changelog / tours | `components/app/changelog/*`, `components/app/tours/*`; config `trypost.changelog.enabled`, `trypost.tours.enabled` |
| HTML shell, `<title>`, favicons, fonts, GTM, Affonso | `resources/views/app.blade.php`, `resources/views/partials/{gtm,affonso}.blade.php` |
| Emails | Source `maizzle/` (layouts, components, templates) → compiled into `resources/views/mail/*.blade.php` |
| Static assets | `public/favicon.*`, `public/apple-touch-icon.png`, `public/images/trypost/` |
| Copy (17 locales) | `lang/<locale>/*.php` (~63 "TryPost" strings per locale) |
| App settings | `config/trypost.php` (self-hosted, changelog, tours, legal URLs default to trypost.it) |
| Image build | `.github/workflows/release-docker.yml` (tags only, multi-arch), `docker/Dockerfile` (`VITE_*` build args) |
| CI checks | `.github/workflows/lint.yml` (pint, prettier, eslint), `tests.yml` (pest + browser tests) |

### Phase 6 extra checks (added 4 Dec 2026)
- [ ] Server env `APP_URL=https://publish.aiwazz.in` (check without printing other values), then `/legal/privacy`, `/legal/terms`, `/legal/data-deletion` show "publish.aiwazz.in" and no "localhost".
- [ ] After login the app lands on `/dashboard`; `/` redirects there.

### Phase 4 batch 3 (done)
- [x] Screenshot review fixes: sidebar footer wrap, single auth footer block, IG/FB/YT panel rows, legal pages use APP_URL, dashboard is home
- [x] MCP authorise screen, page header style
- [x] Reviewed screenshots of calendar, queue, composer, channels, insights, settings, API keys, MCP authorise in light/dark, desktop/mobile: all sit cleanly in the new shell; no per-page overrides needed
- [ ] Phase 5: `AIWAZZ_REVERB_APP_KEY` secret not set yet; image job skips the build until it is

## Phase 5 + 6 result (4 Dec 2026)
- [x] `AIWAZZ_REVERB_APP_KEY` set (new random key; the app key is public). First image `ghcr.io/radhamadhavmeapi/trypost:85c720d`, digest `sha256:7fbe909f7423be14d6b4c8855d7e62cc51ed967343be8e7f478e2ce686593c9f`.
- [x] Full browser suite run before deploy: 3 failures caused by "dashboard is home" fixed in the tests; `CalendarDragAndDropTest > two drops in a row` failed twice, same file fails on upstream main (known-flaky, not ours).
- [x] Backup `/root/backups/2026-12-04-branding/` (compose, .env, overrides, scripts, secrets, Postgres dump, storage volume, ROLLBACK.txt). Rollback image: `ghcr.io/trypostit/trypost@sha256:de002279037d8c86eec16f2caad9ed8bb02ac259a25b0abfc43f3d18738777e6`.
- [x] Cleanup (user-approved): 23 rotated logs in /var/log, apt cache, aaPanel panel/tmp. Docker had nothing to reclaim. Free 3.6 → 3.8 GB.
- [x] Deploy: 2 automatic rollbacks (deploy-script bugs: HTTP/2 WebSocket check; Reverb section not added because the comment line matched), then success at 09:08 server time. Each rollback was clean (env, overrides, old image).
- [x] Reverb enabled (override section + BROADCAST_CONNECTION=reverb + new private REVERB_APP_SECRET); public WebSocket handshake 101.
- [x] Passport keys rotated (new 4096-bit pair in .env and secrets/oauth-*.key, never printed). The three "aiwazz-studio" API keys regenerated and stored only in `secrets/admin-and-keys.env` (600); old keys revoked (401).
- [x] Checks: publish.aiwazz.in/login 200, legal pages 200 with publish.aiwazz.in and no localhost, `/` → login, Reverb 101, aiwazz.in 200, login.aiwazz.in 200, voice 127.0.0.1:8100/api/health 200. Disk free 3.8 GB, RAM available 1.2 GB, app 512 MB / 800 MB.
- [x] `scripts/update-aiwazz-publish.sh` for future updates (backup, image swap, checks, automatic rollback, 2 GB stop line).
- [x] Backup scrubbed: the exposed Passport pair in `/root/backups/2026-12-04-branding/` (.env and secrets/oauth-*.key) replaced with the current pair; no file on the server holds the old private key. ROLLBACK.txt updated (old API keys in the backup are revoked; regenerate after a rollback).

## YouTube API audit (24 Dec 2026)
- [x] Legal pages, auth footer line, support email → accounts@radhamadhavwebstore.com
- [x] Daily `youtube:prune-data` (04:00 UTC) with tests
- [x] Deployed and checked on publish.aiwazz.in (24 Dec 2026, image 51495bd)

## Media retention stop-gap (24 Dec 2026)
- [x] `POST_MEDIA_RETENTION_DAYS` + hourly `posts:prune-media` with tests; privacy policy states it
- [x] Set to 2 on publish.aiwazz.in and deployed (24 Dec 2026, image 9ed5306, first run freed 1.7 GB)
- [ ] Review the 2 days once the server disk is bigger
