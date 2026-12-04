<?php

declare(strict_types=1);

// AiWazz: the expected values are the AiWazz Publish tokens, not TryPost's.
test('the shared tokens match the design system', function () {
    $styles = file_get_contents(resource_path('css/app.css'));
    $buttons = file_get_contents(resource_path('js/components/ui/button/index.ts'));

    expect($styles)
        ->toContain('--primary: #e0e3fc;')
        ->toContain('--primary-foreground: #0b1250;')
        ->toContain('--primary-hover: #cbd0fa;')
        ->toContain('--primary-strong: #2d36db;')
        ->toContain('--primary-subtle: #eef0fd;')
        ->toContain('--primary-text: #2d36db;')
        ->toContain('--ring: #2d36db;')
        ->toContain('--sidebar-primary: #e8eafc;')
        ->toContain('--success-subtle: #dcfce7;')
        ->toContain('--success-text: #166534;')
        ->toContain('--color-primary-strong: var(--primary-strong);')
        ->toContain('--foreground: #111729;')
        ->toContain('--border: #e3e7ef;')
        ->toContain('--border-strong: #cdd4e0;')
        ->toContain('--sidebar: #ffffff;')
        ->toContain('--success: #15803d;')
        ->toContain('--color-success: var(--success);')
        ->toContain('--destructive-text: #991b1b;')
        ->toContain('--color-destructive-text: var(--destructive-text);')
        ->toContain('--critical: #fecaca;')
        ->toContain('--critical-hover: #fca5a5;')
        ->toContain('--color-critical: var(--critical);')
        ->toContain("'Inter', ui-sans-serif")
        ->toContain("'Poppins', ui-sans-serif")
        ->toContain('--font-heading: var(--font-heading);')
        ->toContain('--radius: 0.625rem;')
        ->toContain('--text-sm: 14px;')
        ->toContain('--rating: #b45309;')
        ->toContain('--rating: #fbbf24;')
        ->toContain('--color-rating: var(--rating);');

    expect($styles)->not->toContain('#fa5d19');

    // AiWazz: fonts are self-hosted (resources/css/fonts.css), not Google Fonts.
    expect(file_get_contents(resource_path('views/app.blade.php')))
        ->not->toContain('fonts.googleapis.com');
    expect($styles)->toContain("@import './fonts.css';");

    expect(file_get_contents(resource_path('js/components/ui/badge/index.ts')))
        ->toContain('bg-success-subtle text-success-text');

    expect(file_get_contents(resource_path('js/components/ui/switch/Switch.vue')))
        ->toContain('data-[state=checked]:bg-primary-strong')
        ->not->toContain('bg-success');

    expect(file_get_contents(resource_path('js/components/app/command-palette/CommandPaletteItem.vue')))
        ->toContain('bg-primary-subtle')
        ->not->toContain('success');

    expect($buttons)
        ->toContain('bg-primary-strong text-primary-strong-foreground hover:bg-primary-text-hover')
        ->toContain('dark:bg-primary dark:text-primary-foreground dark:hover:bg-primary-hover')
        ->toContain('bg-critical text-foreground hover:bg-critical-hover')
        ->toContain('"default": "h-8 px-3"')
        ->toContain('"lg": "h-10 gap-2 px-4"');
});

test('post pages use the full-width design while retaining the composer', function () {
    $posts = file_get_contents(resource_path('js/pages/app/publish/Index.vue'));
    $tabs = file_get_contents(resource_path('js/components/app/publish/PublishTabs.vue'));
    $layout = file_get_contents(resource_path('js/layouts/AppSidebarLayout.vue'));

    expect($posts)
        ->toContain('<AppLayout full-width>')
        ->toContain('data-testid="posts-scroll"')
        ->toContain('<PublishTabs')
        ->toContain('<PostComposerDialog');

    expect($tabs)->toContain('data-testid="posts-tabs"');

    expect($layout)
        ->toContain('<SidebarProvider v-model:open="sidebarOpen"')
        ->toContain('<GlobalPostComposer />');
});
