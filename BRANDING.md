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
| `.github/workflows/aiwazz-image.yml` | New | After a green preview: build `production` linux/amd64 and push `ghcr.io/radhamadhavmeapi/trypost:aiwazz` + `:<short-sha>` with AiWazz `VITE_*` build args. |
