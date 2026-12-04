<?php

declare(strict_types=1);

// AiWazz: TryPost's customer reviews and G2 badge are replaced by a brand panel.
test('the login brand panel shows the AiWazz Publish logo, the legal links and the source link', function () {
    $page = visit(route('login'))->resize(1440, 900);

    $page->assertVisible('@auth-brand-panel')
        ->assertMissing('@auth-reviews')
        ->assertPresent('@aiwazz-footer-privacy')
        ->assertPresent('@aiwazz-footer-terms')
        ->assertPresent('@aiwazz-footer-data-deletion')
        ->assertAttribute('@aiwazz-footer-source', 'href', 'https://github.com/Radhamadhavmeapi/trypost')
        ->assertSeeIn('@aiwazz-footer', 'Powered by open-source TryPost');
    $page->assertNoJavaScriptErrors();
});

test('the brand panel sits beside login and register only', function (string $route, bool $hasPanel) {
    config(['trypost.self_hosted' => false]);

    $page = visit(route($route));

    $page->assertVisible('@auth-logo');

    $hasPanel
        ? $page->assertPresent('@auth-brand-panel')
        : $page->assertMissing('@auth-brand-panel');

    $page->assertNoJavaScriptErrors();
})->with([
    ['login', true],
    ['password.request', false],
]);

test('the auth column keeps a 16px gutter without overflow on phones', function (string $route) {
    config(['trypost.self_hosted' => false]);

    $page = visit(route($route))->resize(390, 844);
    $page->assertVisible('@auth-logo');

    $layout = $page->script(<<<'JS'
        (() => {
            const email = document.querySelector('#email').getBoundingClientRect();
            return {
                overflow: document.documentElement.scrollWidth > window.innerWidth,
                left: Math.round(email.left),
                right: Math.round(window.innerWidth - email.right),
                height: Math.round(email.height),
            };
        })()
    JS);

    expect($layout)->toBe(['overflow' => false, 'left' => 16, 'right' => 16, 'height' => 32]);
})->with(['login']);
