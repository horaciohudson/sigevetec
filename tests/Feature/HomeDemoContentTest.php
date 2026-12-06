<?php

use App\Models\SiteSection;
use App\Services\HomeDemoContentService;
use Illuminate\Support\Facades\Artisan;

test('home demo installation is idempotent and creates no business records', function (): void {
    $service = app(HomeDemoContentService::class);

    expect($service->install())->toMatchArray(['created' => true, 'count' => 8])
        ->and(SiteSection::query()->where('page', 'home')->count())->toBe(8)
        ->and(SiteSection::query()->where('page', 'home')->get()->every(fn (SiteSection $section): bool => $section->settings['is_demo'] === true))->toBeTrue();

    expect($service->install())->toMatchArray(['created' => false, 'count' => 0])
        ->and(SiteSection::query()->where('page', 'home')->count())->toBe(8);
});

test('home demo installation preserves existing home content', function (): void {
    SiteSection::query()->create([
        'page' => 'home',
        'key' => 'hero',
        'title' => 'Conteúdo personalizado',
        'settings' => ['is_demo' => false],
        'sort_order' => 1,
        'is_enabled' => true,
    ]);

    expect(app(HomeDemoContentService::class)->install())->toMatchArray(['created' => false, 'count' => 0])
        ->and(SiteSection::query()->where('page', 'home')->count())->toBe(1)
        ->and(SiteSection::query()->firstOrFail()->title)->toBe('Conteúdo personalizado');
});

test('home demo restoration changes only demo sections', function (): void {
    $service = app(HomeDemoContentService::class);
    $service->install();

    $demoHero = SiteSection::query()->where('page', 'home')->where('key', 'hero')->firstOrFail();
    $demoHero->update(['title' => 'Alteração Demo']);

    $real = SiteSection::query()->create([
        'page' => 'home',
        'key' => 'real-section',
        'title' => 'Conteúdo real',
        'settings' => ['is_demo' => false],
        'sort_order' => 20,
        'is_enabled' => false,
    ]);

    expect($service->restore())->toMatchArray(['restored' => 8])
        ->and($demoHero->fresh()->title)->toBe('Tecnologia para operações que precisam evoluir.')
        ->and($real->fresh()->title)->toBe('Conteúdo real')
        ->and($real->fresh()->is_enabled)->toBeFalse();
});

test('home demo command is registered but not run by the test suite', function (): void {
    expect(array_key_exists('home:install-demo', Artisan::all()))->toBeTrue()
        ->and(SiteSection::query()->where('page', 'home')->count())->toBe(0);
});
