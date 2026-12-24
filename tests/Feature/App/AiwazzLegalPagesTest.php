<?php

declare(strict_types=1);

// AiWazz: the public legal pages are server-rendered text, reachable without a login.

test('each legal page is public and renders its policy text', function (string $path, array $headings) {
    $response = $this->get($path);

    $response->assertOk()
        ->assertHeader('Content-Type', 'text/html; charset=utf-8')
        ->assertSee('RadhaMadhav WebStore LLP')
        ->assertSee('accounts@radhamadhavwebstore.com');

    foreach ($headings as $heading) {
        $response->assertSee($heading, false);
    }
})->with([
    'privacy' => ['/legal/privacy', [
        '<h1>Privacy Policy</h1>',
        'When you connect Facebook or Instagram',
        'When you connect YouTube',
        'We do not sell your data or use it for advertising',
        'Disconnecting accounts and revoking access',
        'https://myaccount.google.com/permissions',
        'YouTube API Services',
        'https://www.youtube.com/t/terms',
        'https://policies.google.com/privacy',
        'Cookies',
        'only for people aged 18 or over',
        'Effective date and last updated: 24 December 2026',
        'https://developers.google.com/terms/api-services-user-data-policy',
        'YouTube data we access',
    ]],
    'terms' => ['/legal/terms', [
        '<h1>Terms of Service</h1>',
        'https://www.youtube.com/t/terms',
        'By connecting a YouTube channel you agree to the YouTube Terms of Service',
        'Acceptable use',
        'No warranty',
        'Limitation of liability',
        'governed by the laws of India',
        'courts in Thane, Maharashtra, India',
        'at least 18 years old',
    ]],
    'data deletion' => ['/legal/data-deletion', [
        '<h1>Data Deletion Instructions</h1>',
        'Disconnect a channel',
        'Delete a workspace',
        'Delete your account',
        'Data deletion request',
        'YouTube data is deleted within 30 days',
        'What gets deleted',
    ]],
]);

test('the shared legal links point at the pages this app serves', function () {
    expect(config('trypost.legal.privacy_url'))->toEndWith('/legal/privacy')
        ->and(config('trypost.legal.terms_url'))->toEndWith('/legal/terms')
        ->and(config('trypost.legal.data_deletion_url'))->toEndWith('/legal/data-deletion')
        ->and(config('trypost.legal.privacy_url'))->not->toContain('login.aiwazz.in');
});

test('the legal pages show the site address from APP_URL, not the request host', function (string $path) {
    config(['app.url' => 'https://publish.aiwazz.in']);

    $this->get($path)
        ->assertOk()
        ->assertSee('https://publish.aiwazz.in/', false)
        ->assertSee('publish.aiwazz.in')
        ->assertDontSeeText('localhost');
})->with(['/legal/privacy', '/legal/terms', '/legal/data-deletion']);
