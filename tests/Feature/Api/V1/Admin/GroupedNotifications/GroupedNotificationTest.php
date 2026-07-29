<?php

declare(strict_types=1);

use App\Enums\GroupedNotificationTargetEnum;
use App\Models\Admin;
use App\Models\GroupedNotification;
use App\Models\User;
use App\Notifications\GroupedNotificationAlert;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\Models\Permission;

uses(RefreshDatabase::class);

/**
 * Create and authenticate an admin (via the `admin` sanctum guard), optionally
 * granting the given permissions before acting as them.
 *
 * @param array<int, string> $permissions
 */
function actingAsAdminWithPermissions(array $permissions = []): Admin
{
    $admin = Admin::factory()->create();

    if ($permissions !== []) {
        foreach ($permissions as $permission) {
            Permission::findOrCreate($permission, 'admin');
        }

        $admin->givePermissionTo($permissions);
    }

    Sanctum::actingAs($admin, [], 'admin');

    return $admin;
}

/**
 * Persist a grouped notification row directly (no factory exists for this model).
 *
 * @param array<string, mixed> $overrides
 */
function createGroupedNotification(array $overrides = []): GroupedNotification
{
    return GroupedNotification::query()->create(array_merge([
        'content' => fake()->sentence(),
        'target' => GroupedNotificationTargetEnum::USERS,
        'sent_by_admin_id' => Admin::factory()->create()->id,
        'recipients_count' => fake()->numberBetween(1, 50),
    ], $overrides));
}

// ---------------------------------------------------------------------
// Store
// ---------------------------------------------------------------------

test('an admin with permission can broadcast a grouped notification to users', function () {
    Notification::fake();

    $admin = actingAsAdminWithPermissions(['create grouped notification']);
    $recipients = User::factory()->count(3)->create();

    $response = $this->postJson(route('api.v1.admin.grouped-notifications.store'), [
        'content' => 'Hello users',
        'target' => GroupedNotificationTargetEnum::USERS->value,
    ]);

    $response->assertCreated();
    $response->assertJsonPath('status', 'success');
    $response->assertJsonPath('message', __('grouped_notifications.created'));
    $response->assertJsonPath('data.grouped_notification.content', 'Hello users');
    $response->assertJsonPath('data.grouped_notification.target', 'users');
    $response->assertJsonPath('data.grouped_notification.recipients_count', 3);
    $response->assertJsonPath('data.grouped_notification.sent_by_admin.id', $admin->id);

    $this->assertDatabaseHas('grouped_notifications', [
        'content' => 'Hello users',
        'target' => 'users',
        'sent_by_admin_id' => $admin->id,
        'recipients_count' => 3,
    ]);

    Notification::assertCount(3);
    Notification::assertSentTo($recipients, GroupedNotificationAlert::class);
    Notification::assertSentTo($recipients, function (GroupedNotificationAlert $notification) {
        return $notification->content === 'Hello users';
    });
});

test('broadcasting to admins reaches every admin including the sender', function () {
    Notification::fake();

    $admin = actingAsAdminWithPermissions(['create grouped notification']);
    $otherAdmins = Admin::factory()->count(2)->create();

    $response = $this->postJson(route('api.v1.admin.grouped-notifications.store'), [
        'content' => 'Hello admins',
        'target' => GroupedNotificationTargetEnum::ADMINS->value,
    ]);

    $response->assertCreated();
    $response->assertJsonPath('data.grouped_notification.recipients_count', 3);

    $this->assertDatabaseHas('grouped_notifications', [
        'target' => 'admins',
        'recipients_count' => 3,
    ]);

    Notification::assertCount(3);
    Notification::assertSentTo($otherAdmins, GroupedNotificationAlert::class);
    Notification::assertSentTo($admin, GroupedNotificationAlert::class);
});

test('broadcasting to all reaches every admin and every user', function () {
    Notification::fake();

    $admin = actingAsAdminWithPermissions(['create grouped notification']);
    $otherAdmins = Admin::factory()->count(2)->create();
    $users = User::factory()->count(4)->create();

    $response = $this->postJson(route('api.v1.admin.grouped-notifications.store'), [
        'content' => 'Hello everyone',
        'target' => GroupedNotificationTargetEnum::ALL->value,
    ]);

    $response->assertCreated();
    $response->assertJsonPath('data.grouped_notification.recipients_count', 7);

    $this->assertDatabaseHas('grouped_notifications', [
        'target' => 'all',
        'recipients_count' => 7,
    ]);

    Notification::assertCount(7);
    Notification::assertSentTo($otherAdmins, GroupedNotificationAlert::class);
    Notification::assertSentTo($users, GroupedNotificationAlert::class);
    Notification::assertSentTo($admin, GroupedNotificationAlert::class);
});

test('store requires content and target', function () {
    actingAsAdminWithPermissions(['create grouped notification']);

    $response = $this->postJson(route('api.v1.admin.grouped-notifications.store'), []);

    $response->assertUnprocessable();
    $response->assertJsonValidationErrors(['content', 'target']);
});

test('store rejects a target that is not a valid enum value', function () {
    actingAsAdminWithPermissions(['create grouped notification']);

    $response = $this->postJson(route('api.v1.admin.grouped-notifications.store'), [
        'content' => 'Hello',
        'target' => 'not-a-real-target',
    ]);

    $response->assertUnprocessable();
    $response->assertJsonValidationErrors(['target']);
});

test('creating a grouped notification without the required permission is forbidden', function () {
    Notification::fake();

    actingAsAdminWithPermissions();

    $response = $this->postJson(route('api.v1.admin.grouped-notifications.store'), [
        'content' => 'Hello',
        'target' => GroupedNotificationTargetEnum::USERS->value,
    ]);

    $response->assertForbidden();
    $this->assertDatabaseCount('grouped_notifications', 0);
    Notification::assertNothingSent();
});

test('creating a grouped notification without authentication is unauthorized', function () {
    Notification::fake();

    $response = $this->postJson(route('api.v1.admin.grouped-notifications.store'), [
        'content' => 'Hello',
        'target' => GroupedNotificationTargetEnum::USERS->value,
    ]);

    $response->assertUnauthorized();
    $this->assertDatabaseCount('grouped_notifications', 0);
    Notification::assertNothingSent();
});

// ---------------------------------------------------------------------
// Index
// ---------------------------------------------------------------------

test('an admin with permission can list grouped notifications with pagination', function () {
    actingAsAdminWithPermissions(['show grouped notification']);

    createGroupedNotification();
    createGroupedNotification();
    createGroupedNotification();

    $response = $this->getJson(route('api.v1.admin.grouped-notifications.index', ['per_page' => 2]));

    $response->assertSuccessful();
    $response->assertJsonPath('status', 'success');
    $response->assertJsonCount(2, 'data.grouped_notifications');
    $response->assertJsonPath('data.pagination.total', 3);
    $response->assertJsonPath('data.pagination.per_page', 2);
    $response->assertJsonPath('data.pagination.current_page', 1);
    $response->assertJsonPath('data.pagination.last_page', 2);
});

test('listing grouped notifications without the required permission is forbidden', function () {
    actingAsAdminWithPermissions();

    $response = $this->getJson(route('api.v1.admin.grouped-notifications.index'));

    $response->assertForbidden();
});

test('listing grouped notifications without authentication is unauthorized', function () {
    $response = $this->getJson(route('api.v1.admin.grouped-notifications.index'));

    $response->assertUnauthorized();
});
