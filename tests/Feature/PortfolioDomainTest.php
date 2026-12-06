<?php

use App\Enums\PortfolioItemType;
use App\Enums\PortfolioStatus;
use App\Http\Requests\Admin\StorePortfolioItemRequest;
use App\Models\Permission;
use App\Models\PortfolioCategory;
use App\Models\PortfolioImage;
use App\Models\PortfolioItem;
use App\Models\Role;
use App\Models\User;
use App\Policies\PortfolioItemPolicy;
use Illuminate\Support\Facades\Validator;

function portfolioUserWithPermissions(array $permissions): User
{
    $user = User::factory()->create();
    $role = Role::query()->create([
        'name' => 'Portfolio role',
        'slug' => 'portfolio-role-'.fake()->unique()->numerify('###'),
    ]);

    $permissionIds = collect($permissions)->map(fn (string $slug): int => Permission::query()->create([
        'name' => $slug,
        'slug' => $slug,
    ])->getKey())->all();

    $role->permissions()->sync($permissionIds);
    $user->roles()->attach($role);

    return $user->fresh();
}

function portfolioPayload(array $overrides = []): array
{
    return [
        'type' => PortfolioItemType::Product->value,
        'title' => 'SIGEVE',
        'slug' => '',
        'short_description' => 'Ecossistema de gestão operacional.',
        'description' => 'Produto principal para centralizar os módulos operacionais do ecossistema.',
        'technologies' => ['Laravel', 'Vue', 'PostgreSQL'],
        'features' => ['Gestão centralizada', 'Relatórios'],
        'status' => PortfolioStatus::Available->value,
        'demo_url' => 'https://sigeve.example.test',
        'github_url' => 'https://github.com/example/sigeve',
        'documentation_url' => null,
        'is_published' => true,
        'is_featured' => true,
        'sort_order' => 1,
        ...$overrides,
    ];
}

test('products and modules are persisted with their intended hierarchy', function (): void {
    $product = PortfolioItem::factory()->create(portfolioPayload());
    $module = PortfolioItem::factory()->module($product)->create([
        'title' => 'Módulo Financeiro',
    ]);

    expect($product->fresh()->type)->toBe(PortfolioItemType::Product)
        ->and($product->children()->sole()->is($module))->toBeTrue()
        ->and($module->fresh()->parent->is($product->fresh()))->toBeTrue();
});

test('products cannot have a parent item', function (): void {
    $parent = PortfolioItem::factory()->create();

    expect(fn () => PortfolioItem::factory()->create([
        'type' => PortfolioItemType::Product,
        'parent_id' => $parent->id,
    ]))->toThrow(LogicException::class, 'Products cannot have a parent item.');
});

test('modules require a product parent and cannot belong to modules', function (): void {
    expect(fn () => PortfolioItem::factory()->create([
        'type' => PortfolioItemType::Module,
        'parent_id' => null,
    ]))->toThrow(LogicException::class, 'Modules must belong to a product.');

    $product = PortfolioItem::factory()->create();
    $module = PortfolioItem::factory()->module($product)->create();

    expect(fn () => PortfolioItem::factory()->create([
        'type' => PortfolioItemType::Module,
        'parent_id' => $module->id,
    ]))->toThrow(LogicException::class, 'Modules must belong directly to a product.');
});

test('portfolio item relationships and casts are available', function (): void {
    $category = PortfolioCategory::factory()->create();
    $item = PortfolioItem::factory()->create([
        'category_id' => $category->id,
        'technologies' => ['Laravel'],
        'features' => ['Auditoria'],
    ]);
    $image = PortfolioImage::factory()->for($item, 'portfolioItem')->create();

    expect($item->category->is($category))->toBeTrue()
        ->and($item->images->sole()->is($image))->toBeTrue()
        ->and($item->type)->toBeInstanceOf(PortfolioItemType::class)
        ->and($item->status)->toBeInstanceOf(PortfolioStatus::class)
        ->and($item->technologies)->toBe(['Laravel'])
        ->and($item->features)->toBe(['Auditoria'])
        ->and($item->is_published)->toBeFalse()
        ->and($image->is_cover)->toBeFalse();
});

test('an item can have only one cover image', function (): void {
    $item = PortfolioItem::factory()->create();
    $first = PortfolioImage::factory()->for($item, 'portfolioItem')->cover()->create();
    $second = PortfolioImage::factory()->for($item, 'portfolioItem')->cover()->create();

    expect($first->fresh()->is_cover)->toBeFalse()
        ->and($second->fresh()->is_cover)->toBeTrue();
});

test('portfolio item slugs are generated uniquely', function (): void {
    $first = PortfolioItem::factory()->create(['title' => 'Produto SIGEVE']);
    $second = PortfolioItem::factory()->create([
        'title' => 'Outro produto',
        'slug' => $first->slug,
    ]);

    expect($first->slug)->toBe('produto-sigeve')
        ->and($second->slug)->toBe('produto-sigeve-2');
});

test('portfolio scopes filter by publication, feature, type and availability', function (): void {
    $publishedProduct = PortfolioItem::factory()->published()->featured()->create([
        'status' => PortfolioStatus::Available,
    ]);
    PortfolioItem::factory()->create();
    PortfolioItem::factory()->module($publishedProduct)->published()->create([
        'status' => PortfolioStatus::InDevelopment,
    ]);

    expect(PortfolioItem::published()->count())->toBe(2)
        ->and(PortfolioItem::featured()->sole()->is($publishedProduct))->toBeTrue()
        ->and(PortfolioItem::products()->count())->toBe(2)
        ->and(PortfolioItem::modules()->count())->toBe(1)
        ->and(PortfolioItem::available()->sole()->is($publishedProduct))->toBeTrue();
});

test('publishing synchronizes published_at and unpublishing clears it', function (): void {
    $item = PortfolioItem::factory()->create(['is_published' => true]);

    expect($item->published_at)->not->toBeNull();

    $item->update(['is_published' => false]);

    expect($item->fresh()->published_at)->toBeNull();
});

test('a product with modules cannot be deleted', function (): void {
    $product = PortfolioItem::factory()->create();
    PortfolioItem::factory()->module($product)->create();

    expect(fn () => $product->delete())
        ->toThrow(LogicException::class, 'A product with linked modules cannot be deleted.');
});

test('only users with portfolio permissions can use the policy', function (): void {
    $user = portfolioUserWithPermissions(['portfolio.view', 'portfolio.create', 'portfolio.update', 'portfolio.delete']);
    $item = PortfolioItem::factory()->create();
    $policy = new PortfolioItemPolicy;

    expect($policy->viewAny($user))->toBeTrue()
        ->and($policy->view($user, $item))->toBeTrue()
        ->and($policy->create($user))->toBeTrue()
        ->and($policy->update($user, $item))->toBeTrue()
        ->and($policy->delete($user, $item))->toBeTrue()
        ->and($policy->publish($user, $item))->toBeFalse()
        ->and($policy->manageImages($user, $item))->toBeFalse();
});

test('store request validates portfolio urls', function (): void {
    $validator = Validator::make(
        portfolioPayload(['demo_url' => 'not-a-url']),
        (new StorePortfolioItemRequest)->rules(),
    );

    expect($validator->fails())->toBeTrue()
        ->and($validator->errors()->has('demo_url'))->toBeTrue();
});
