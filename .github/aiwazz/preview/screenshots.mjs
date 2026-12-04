// AiWazz Publish preview: screenshot the key pages in light + dark mode at
// desktop and mobile widths. Usage: node screenshots.mjs <outDir> <seed.json>
import { createHash, randomBytes } from 'node:crypto';
import { mkdirSync, readFileSync, writeFileSync } from 'node:fs';

import { chromium } from 'playwright';

const BASE = process.env.PREVIEW_URL ?? 'http://localhost:8000';
const PASSWORD = process.env.DEMO_PASSWORD ?? 'preview-password';
const [outDir = 'screenshots', seedFile = 'seed.json'] = process.argv.slice(2);
const seed = JSON.parse(readFileSync(seedFile, 'utf8'));
mkdirSync(outDir, { recursive: true });

const verifier = randomBytes(48).toString('base64url');
const challenge = createHash('sha256').update(verifier).digest('base64url');
const authorizeQuery = new URLSearchParams({
    client_id: seed.clientId,
    redirect_uri: 'http://localhost:9999/callback',
    response_type: 'code',
    scope: 'mcp:use',
    state: 'preview',
    code_challenge: challenge,
    code_challenge_method: 'S256',
    prompt: 'consent',
});

const PAGES = [
    { name: '01-login', path: '/login', guest: true },
    { name: '01a-legal-privacy', path: '/legal/privacy', guest: true },
    { name: '01b-legal-terms', path: '/legal/terms', guest: true },
    {
        name: '01c-legal-data-deletion',
        path: '/legal/data-deletion',
        guest: true,
    },
    { name: '02-dashboard', path: '/dashboard' },
    { name: '03-calendar-week', path: '/schedule/calendar/week' },
    { name: '04-calendar-month', path: '/schedule/calendar/month' },
    { name: '05-queue', path: '/schedule' },
    { name: '06-composer', path: '/posts/create' },
    { name: '07-channels', path: '/settings/workspace/channels' },
    { name: '08-analytics', path: '/insights' },
    { name: '09-settings-workspace', path: '/settings/workspace' },
    { name: '10-api-keys', path: '/settings/workspace/api-keys' },
    { name: '11-mcp-authorize', path: `/oauth/authorize?${authorizeQuery}` },
];

const VIEWPORTS = [
    { name: 'desktop', width: 1440, height: 900, deviceScaleFactor: 1 },
    {
        name: 'mobile',
        width: 390,
        height: 844,
        deviceScaleFactor: 2,
        isMobile: true,
        hasTouch: true,
    },
];
const THEMES = ['light', 'dark'];

const failures = [];
const shots = [];
const browser = await chromium.launch();

async function settle(page) {
    await page.waitForLoadState('load');
    await page.evaluate(() => document.fonts.ready);
    await page.waitForTimeout(1200);
}

for (const vp of VIEWPORTS) {
    for (const theme of THEMES) {
        const context = await browser.newContext({
            viewport: { width: vp.width, height: vp.height },
            deviceScaleFactor: vp.deviceScaleFactor,
            isMobile: vp.isMobile ?? false,
            hasTouch: vp.hasTouch ?? false,
            colorScheme: theme,
            timezoneId: 'Asia/Kolkata',
            locale: 'en-IN',
        });
        const page = await context.newPage();
        const errors = [];
        page.on('pageerror', (e) => errors.push(e.message));

        // Guest pages first, then log in once per context.
        let loggedIn = false;
        for (const p of PAGES) {
            const file = `${p.name}-${theme}-${vp.name}.png`;
            errors.length = 0;
            try {
                if (!p.guest && !loggedIn) {
                    await page.goto(`${BASE}/login`);
                    await page.getByTestId('login-email').fill(seed.email);
                    await page.getByTestId('login-password').fill(PASSWORD);
                    await Promise.all([
                        page.waitForURL(
                            (u) => !u.pathname.startsWith('/login'),
                            { timeout: 20000 },
                        ),
                        page.getByTestId('login-submit').click(),
                    ]);
                    loggedIn = true;
                }
                const res = await page.goto(`${BASE}${p.path}`, {
                    waitUntil: 'load',
                    timeout: 30000,
                });
                const status = res?.status() ?? 0;
                if (p.guest && theme === 'dark') {
                    // Guests have no saved theme; force dark to check dark styles.
                    await page.evaluate(() =>
                        document.documentElement.classList.add('dark'),
                    );
                }
                await settle(page);
                await page.screenshot({
                    path: `${outDir}/${file}`,
                    fullPage: true,
                });
                shots.push({
                    page: p.name,
                    theme,
                    viewport: vp.name,
                    file,
                    url: page.url().replace(BASE, ''),
                });
                if (status >= 500 || errors.length) {
                    failures.push(
                        `${file}: HTTP ${status}${errors.length ? `, JS errors: ${errors.join(' | ')}` : ''}`,
                    );
                }
            } catch (e) {
                failures.push(`${file}: ${e.message.split('\n')[0]}`);
            }
        }
        await context.close();
    }
}
await browser.close();

writeFileSync(
    `${outDir}/manifest.json`,
    JSON.stringify({ shots, failures }, null, 2),
);
console.log(`Captured ${shots.length} screenshots.`);
if (failures.length) {
    console.error(`Problems:\n- ${failures.join('\n- ')}`);
    process.exit(1);
}
