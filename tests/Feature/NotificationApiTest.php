<?php

namespace Tests\Feature;

use App\Models\Notification;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class NotificationApiTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        if (!Schema::hasTable('users')) {
            Schema::create('users', function (Blueprint $table) {
                $table->increments('id');
                $table->string('name')->nullable();
                $table->string('email')->unique();
                $table->string('password')->nullable();
                $table->string('role_type')->default('user');
                $table->tinyInteger('status')->default(1);
                $table->softDeletes();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('notifications')) {
            Schema::create('notifications', function (Blueprint $table) {
                $table->increments('id');
                $table->integer('user_id')->default(0)->nullable();
                $table->integer('sender_id')->default(0)->nullable();
                $table->integer('data_id')->nullable();
                $table->tinyInteger('notification_type')->default(1);
                $table->string('notification_title')->nullable();
                $table->mediumText('notification_text')->nullable();
                $table->string('sender_name')->nullable();
                $table->string('receiver_name')->nullable();
                $table->integer('sent_status')->default(1);
                $table->tinyInteger('status')->default(0);
                $table->timestamps();
            });
        }

        Notification::query()->delete();
        User::query()->forceDelete();
    }

    private function createUser(string $email): User
    {
        return User::create([
            'name'      => 'Test Member',
            'email'     => $email,
            'password'  => bcrypt('password'),
            'role_type' => 'user',
            'status'    => 1,
        ]);
    }

    private function createNotification(int $userId, int $status = 0, string $title = 'Test Notification'): Notification
    {
        return Notification::create([
            'user_id'            => $userId,
            'notification_type'  => 9,
            'notification_title' => $title,
            'notification_text'  => 'Notification body',
            'status'             => $status,
        ]);
    }

    public function test_notifications_list_marks_unread_as_read_and_returns_zero_unread_count(): void
    {
        $user = $this->createUser('member1@example.com');
        $otherUser = $this->createUser('member2@example.com');

        $unread1 = $this->createNotification($user->id, 0, 'Unread 1');
        $unread2 = $this->createNotification($user->id, 0, 'Unread 2');
        $deleted = $this->createNotification($user->id, 2, 'Deleted');
        $otherUnread = $this->createNotification($otherUser->id, 0, 'Other User');

        $response = $this->actingAs($user, 'sanctum')
            ->postJson('/api/users/notifications');

        $response->assertOk()
            ->assertJson([
                '_status'             => true,
                'unread_notification' => 0,
            ]);

        $this->assertEquals(1, $unread1->fresh()->status);
        $this->assertEquals(1, $unread2->fresh()->status);
        $this->assertEquals(2, $deleted->fresh()->status);
        $this->assertEquals(0, $otherUnread->fresh()->status);
    }

    public function test_notifications_list_returns_zero_unread_when_empty(): void
    {
        $user = $this->createUser('empty@example.com');

        $response = $this->actingAs($user, 'sanctum')
            ->postJson('/api/users/notifications');

        $response->assertOk()
            ->assertJson([
                '_status'             => false,
                'unread_notification' => 0,
                '_data'               => null,
            ]);
    }

    public function test_mark_read_api_marks_all_user_notifications_as_read(): void
    {
        $user = $this->createUser('markall@example.com');
        $otherUser = $this->createUser('markall_other@example.com');

        $unread1 = $this->createNotification($user->id, 0, 'Unread 1');
        $unread2 = $this->createNotification($user->id, 0, 'Unread 2');
        $deleted = $this->createNotification($user->id, 2, 'Deleted');
        $otherUnread = $this->createNotification($otherUser->id, 0, 'Other User');

        $response = $this->actingAs($user, 'sanctum')
            ->postJson('/api/users/notifications/mark-read');

        $response->assertOk()
            ->assertJson([
                '_status'             => true,
                'unread_notification' => 0,
            ]);

        $this->assertEquals(1, $unread1->fresh()->status);
        $this->assertEquals(1, $unread2->fresh()->status);
        $this->assertEquals(2, $deleted->fresh()->status);
        $this->assertEquals(0, $otherUnread->fresh()->status);
    }

    public function test_mark_read_api_marks_single_notification_and_protects_other_users(): void
    {
        $user = $this->createUser('single@example.com');
        $otherUser = $this->createUser('single_other@example.com');

        $unread1 = $this->createNotification($user->id, 0, 'Unread 1');
        $unread2 = $this->createNotification($user->id, 0, 'Unread 2');
        $otherUnread = $this->createNotification($otherUser->id, 0, 'Other User');

        $response = $this->actingAs($user, 'sanctum')
            ->postJson('/api/users/notifications/mark-read', [
                'notification_id' => $unread1->id,
            ]);

        $response->assertOk()
            ->assertJson([
                '_status'             => true,
                'unread_notification' => 1,
            ]);

        $this->assertEquals(1, $unread1->fresh()->status);
        $this->assertEquals(0, $unread2->fresh()->status);

        $forbiddenAttempt = $this->actingAs($user, 'sanctum')
            ->postJson('/api/users/notifications/mark-read', [
                'notification_id' => $otherUnread->id,
            ]);

        $forbiddenAttempt->assertOk()
            ->assertJson([
                '_status'             => false,
                'unread_notification' => 1,
            ]);

        $this->assertEquals(0, $otherUnread->fresh()->status);
    }
}
