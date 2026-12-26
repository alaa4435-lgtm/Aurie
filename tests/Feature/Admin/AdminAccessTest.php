<?php

use App\Models\ContactMessage;
use App\Models\Stage;
use App\Models\StageResource;
use App\Models\User;

/**
 * Every admin route, with the models it needs: [method, url].
 *
 * @return array<string, Closure(): array{0: string, 1: string}>
 */
function adminRoutes(): array
{
    $stage = fn (): Stage => adminGuideStage();

    return [
        'overview' => fn () => ['get', route('admin.dashboard')],
        'users' => fn () => ['get', route('admin.users.index')],
        'user' => fn () => ['get', route('admin.users.show', User::factory()->create())],
        'suspend' => fn () => ['patch', route('admin.users.suspend', User::factory()->create())],
        'reactivate' => fn () => ['patch', route('admin.users.reactivate', User::factory()->suspended()->create())],
        'delete user' => fn () => ['delete', route('admin.users.destroy', User::factory()->create())],
        'activity' => fn () => ['get', route('admin.activity.index')],
        'settings' => fn () => ['get', route('admin.settings.edit')],
        'update settings' => fn () => ['put', route('admin.settings.update')],
        'content' => fn () => ['get', route('admin.content.index')],
        'edit content' => fn () => ['get', route('admin.content.edit', $stage())],
        'preview guide' => fn () => ['get', route('admin.content.preview', $stage())],
        'update guide' => fn () => ['put', route('admin.content.guide.update', $stage())],
        'add resource' => fn () => ['post', route('admin.content.resources.store', $stage())],
        'update resource' => function () use ($stage) {
            $resource = StageResource::factory()->for($stage())->create();

            return ['put', route('admin.content.resources.update', [$resource->stage, $resource])];
        },
        'delete resource' => function () use ($stage) {
            $resource = StageResource::factory()->for($stage())->create();

            return ['delete', route('admin.content.resources.destroy', [$resource->stage, $resource])];
        },
        'messages' => fn () => ['get', route('admin.messages.index')],
        'message' => fn () => ['get', route('admin.messages.show', ContactMessage::factory()->create())],
        'mark read' => fn () => ['patch', route('admin.messages.read', ContactMessage::factory()->create())],
        'delete message' => fn () => ['delete', route('admin.messages.destroy', ContactMessage::factory()->create())],
    ];
}

it('forbids learners every admin route', function (mixed $route) {
    [$method, $url] = $route instanceof Closure ? $route() : $route;

    $this->actingAs(User::factory()->create())->{$method}($url)->assertForbidden();
})->with(adminRoutes());

it('forbids a suspended admin every admin route', function (mixed $route) {
    [$method, $url] = $route instanceof Closure ? $route() : $route;

    $this->actingAs(User::factory()->admin()->suspended()->create())->{$method}($url)->assertForbidden();
})->with(adminRoutes());

it('sends guests to the login page', function (mixed $route) {
    [$method, $url] = $route instanceof Closure ? $route() : $route;

    $this->{$method}($url)->assertRedirect(route('login'));
})->with(adminRoutes());

it('changes nothing when a learner tries an admin action', function () {
    $target = User::factory()->create();

    $this->actingAs(User::factory()->create())->delete(route('admin.users.destroy', $target))->assertForbidden();
    $this->actingAs(User::factory()->create())->patch(route('admin.users.suspend', $target))->assertForbidden();

    expect($target->fresh())->not->toBeNull()
        ->and($target->fresh()->isSuspended())->toBeFalse();
});

it('answers a learner the same for something missing as for something that exists, and an administrator with 404', function (string $method, string $route, array $parameters) {
    $url = route($route, $parameters);

    $this->{$method}($url)->assertRedirect(route('login'));
    $this->actingAs(User::factory()->create())->{$method}($url)->assertForbidden();
    $this->actingAs(User::factory()->admin()->create())->{$method}($url)->assertNotFound();
})->with([
    'user' => ['get', 'admin.users.show', [999999]],
    'suspend' => ['patch', 'admin.users.suspend', [999999]],
    'delete user' => ['delete', 'admin.users.destroy', [999999]],
    'message' => ['get', 'admin.messages.show', [999999]],
    'delete message' => ['delete', 'admin.messages.destroy', [999999]],
    'stage' => ['get', 'admin.content.edit', [999999]],
    'resource' => ['delete', 'admin.content.resources.destroy', [999999, 999999]],
]);
