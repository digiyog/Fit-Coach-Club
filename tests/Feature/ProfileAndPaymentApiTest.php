<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Attendance;
use App\Models\BodyCheckup;
use App\Models\Coach;
use App\Models\Order;
use App\Models\Transaction;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ProfileAndPaymentApiTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        if (!Schema::hasTable('users')) {
            Schema::create('users', function (Blueprint $table) {
                $table->increments('id');
                $table->string('user_type')->nullable();
                $table->string('name')->nullable();
                $table->string('email')->unique();
                $table->timestamp('email_verified_at')->nullable();
                $table->string('mobile_number')->nullable();
                $table->string('profile_image')->nullable();
                $table->string('qr_code')->nullable();
                $table->string('coach_name')->nullable();
                $table->text('fcm_token')->nullable();
                $table->string('password')->nullable();
                $table->string('role_type')->default('user');
                $table->unsignedInteger('created_by')->nullable();
                $table->integer('meal_type_id')->nullable();
                $table->integer('days')->default(0);
                $table->integer('due_amount')->default(0);
                $table->string('current_weight')->nullable();
                $table->string('weight_goal')->nullable();
                $table->string('starting_weight')->nullable();
                $table->date('start_date')->nullable();
                $table->date('end_date')->nullable();
                $table->tinyInteger('status')->default(1);
                $table->decimal('rating', 3, 1)->nullable();
                $table->dateTime('rating_date')->nullable();
                $table->rememberToken();
                $table->softDeletes();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('personal_access_tokens')) {
            Schema::create('personal_access_tokens', function (Blueprint $table) {
                $table->bigIncrements('id');
                $table->morphs('tokenable');
                $table->string('name');
                $table->string('token', 64)->unique();
                $table->text('abilities')->nullable();
                $table->timestamp('last_used_at')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('coaches')) {
            Schema::create('coaches', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('franchise_id')->nullable()->index();
                $table->string('name');
                $table->string('email')->nullable();
                $table->string('mobile_number')->nullable();
                $table->string('profile_image')->nullable();
                $table->string('specialization')->nullable();
                $table->string('experience_years')->nullable();
                $table->text('bio')->nullable();
                $table->tinyInteger('status')->default(1);
                $table->unsignedBigInteger('created_by')->nullable();
                $table->timestamps();
                $table->softDeletes();
            });
        }

        if (!Schema::hasTable('attendances')) {
            Schema::create('attendances', function (Blueprint $table) {
                $table->id();
                $table->integer('franchise_id')->nullable();
                $table->integer('user_id')->nullable();
                $table->date('date')->nullable();
                $table->string('weight')->nullable();
                $table->string('weight_goal')->nullable();
                $table->string('weight_image')->nullable();
                $table->text('message')->nullable();
                $table->integer('type')->nullable();
                $table->integer('order')->default(0);
                $table->tinyInteger('status')->default(1);
                $table->integer('created_by')->nullable();
                $table->timestamps();
                $table->softDeletes();
            });
        }

        if (!Schema::hasTable('activity_logs')) {
            Schema::create('activity_logs', function (Blueprint $table) {
                $table->increments('id');
                $table->unsignedBigInteger('user_id')->nullable()->index();
                $table->string('activity_type')->nullable();
                $table->string('activity_module')->nullable();
                $table->text('message')->nullable();
                $table->unsignedBigInteger('created_by')->nullable()->index();
                $table->unsignedBigInteger('updated_by')->nullable()->index();
                $table->timestamps();
                $table->softDeletes();
            });
        }

        if (!Schema::hasTable('body_checkups')) {
            Schema::create('body_checkups', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('user_id')->index();
                $table->unsignedBigInteger('created_by')->nullable();
                $table->date('date')->index();
                $table->decimal('weight', 8, 2)->nullable();
                $table->decimal('body_fat', 8, 2)->nullable();
                $table->decimal('visceral_fat', 8, 2)->nullable();
                $table->integer('body_age')->nullable();
                $table->decimal('muscle_mass', 8, 2)->nullable();
                $table->decimal('rm', 8, 2)->nullable();
                $table->decimal('bmi', 8, 2)->nullable();
                $table->decimal('hip', 8, 2)->nullable();
                $table->decimal('waist', 8, 2)->nullable();
                $table->timestamps();
                $table->softDeletes();
            });
        }

        if (!Schema::hasTable('orders')) {
            Schema::create('orders', function (Blueprint $table) {
                $table->id();
                $table->integer('franchise_id')->nullable();
                $table->unsignedBigInteger('user_id');
                $table->integer('order_id')->default(0);
                $table->string('order_number')->nullable();
                $table->date('order_date')->nullable();
                $table->integer('product_quantity')->nullable();
                $table->decimal('total_amount', 9, 2)->nullable();
                $table->integer('discount')->nullable();
                $table->decimal('net_amount', 9, 2)->nullable();
                $table->string('user_name')->nullable();
                $table->string('mobile_number')->nullable();
                $table->tinyInteger('payment_mode')->default(1);
                $table->tinyInteger('payment_status')->default(1);
                $table->tinyInteger('order_status')->default(1);
                $table->timestamps();
                $table->softDeletes();
            });
        }

        if (!Schema::hasTable('transactions')) {
            Schema::create('transactions', function (Blueprint $table) {
                $table->increments('id');
                $table->integer('user_id')->nullable();
                $table->integer('order_id')->nullable();
                $table->string('title')->nullable();
                $table->decimal('total_amount', 10, 2)->nullable();
                $table->integer('due_amount')->default(0);
                $table->integer('received_amount')->default(0);
                $table->string('payment_type')->nullable();
                $table->text('remark')->nullable();
                $table->integer('type')->default(0);
                $table->integer('created_by')->nullable();
                $table->timestamps();
                $table->softDeletes();
            });
        }

        Transaction::query()->forceDelete();
        Order::query()->forceDelete();
        BodyCheckup::query()->forceDelete();
        ActivityLog::query()->forceDelete();
        Attendance::query()->forceDelete();
        Coach::query()->forceDelete();
        User::query()->forceDelete();
    }

    public function test_view_profile_with_assigned_coach_and_monthly_activities()
    {
        $franchise = User::factory()->create(['role_type' => 'franchise']);
        $coach = Coach::create([
            'franchise_id'  => $franchise->id,
            'name'          => 'Coach Rahul',
            'mobile_number' => '9876543210',
            'profile_image' => 'coach-rahul.jpg',
            'status'        => 1,
        ]);

        $member = User::factory()->create([
            'role_type'  => 'user',
            'created_by' => $franchise->id,
            'coach_name' => $coach->name,
        ]);
        $otherMember = User::factory()->create([
            'role_type'  => 'user',
            'created_by' => $franchise->id,
        ]);

        // 2 activities in current month for member
        ActivityLog::create([
            'user_id'         => $member->id,
            'activity_type'   => 'profile-updated',
            'activity_module' => 'profile',
            'message'         => 'Profile Updated',
            'created_at'      => Carbon::now()->startOfMonth()->addHours(2),
            'updated_at'      => Carbon::now()->startOfMonth()->addHours(2),
        ]);
        ActivityLog::create([
            'user_id'         => $member->id,
            'activity_type'   => 'weight-updated',
            'activity_module' => 'attendance',
            'message'         => 'Weight Updated',
            'created_at'      => Carbon::now()->subMinutes(10),
            'updated_at'      => Carbon::now()->subMinutes(10),
        ]);

        // 1 activity from previous month for member (should NOT be counted)
        ActivityLog::create([
            'user_id'         => $member->id,
            'activity_type'   => 'profile-updated',
            'activity_module' => 'profile',
            'message'         => 'Old Activity',
            'created_at'      => Carbon::now()->subMonth()->startOfMonth(),
            'updated_at'      => Carbon::now()->subMonth()->startOfMonth(),
        ]);

        // 1 activity in current month for another member (should NOT be counted)
        ActivityLog::create([
            'user_id'         => $otherMember->id,
            'activity_type'   => 'profile-updated',
            'activity_module' => 'profile',
            'message'         => 'Other Member Activity',
            'created_at'      => Carbon::now(),
            'updated_at'      => Carbon::now(),
        ]);

        $response = $this->actingAs($member, 'sanctum')->postJson('/api/users/view-profile');

        $response->assertStatus(200)
            ->assertJson([
                '_status'                  => true,
                'monthly_activities_count' => 2,
                '_data'                    => [
                    'id'                       => $member->id,
                    'member_id'                => $member->id,
                    'coach_name'               => 'Coach Rahul',
                    'coach_phone'              => '9876543210',
                    'monthly_activities_count' => 2,
                ],
            ]);

        $coachPhoto = $response->json('_data.coach_photo');
        $this->assertNotEmpty($coachPhoto);
        $this->assertStringStartsWith('http', $coachPhoto);
        $this->assertStringEndsWith('uploads/images/users/coach-rahul.jpg', $coachPhoto);
    }

    public function test_view_profile_without_assigned_coach_handles_nulls_gracefully()
    {
        $member = User::factory()->create([
            'role_type'  => 'user',
            'coach_name' => null,
        ]);

        $response = $this->actingAs($member, 'sanctum')->postJson('/api/users/view-profile');

        $response->assertStatus(200)
            ->assertJson([
                '_status'                  => true,
                'monthly_activities_count' => 0,
                '_data'                    => [
                    'id'                       => $member->id,
                    'member_id'                => $member->id,
                    'coach_photo'              => null,
                    'coach_phone'              => null,
                    'monthly_activities_count' => 0,
                ],
            ]);
    }

    public function test_checkups_fetch_returns_multiple_records()
    {
        $member = User::factory()->create(['role_type' => 'user']);

        BodyCheckup::create([
            'user_id'      => $member->id,
            'date'         => '2026-12-01',
            'weight'       => 74.5,
            'body_fat'     => 22.1,
            'visceral_fat' => 8.5,
            'body_age'     => 30,
            'muscle_mass'  => 33.4,
            'rm'           => 1560,
            'bmi'          => 24.3,
            'hip'          => 96.0,
            'waist'        => 84.0,
        ]);

        BodyCheckup::create([
            'user_id'      => $member->id,
            'date'         => '2026-12-15',
            'weight'       => 73.2,
            'body_fat'     => 21.4,
            'visceral_fat' => 8.0,
            'body_age'     => 29,
            'muscle_mass'  => 33.8,
            'rm'           => 1575,
            'bmi'          => 23.9,
            'hip'          => 95.0,
            'waist'        => 82.5,
        ]);

        $response = $this->actingAs($member, 'sanctum')->postJson('/api/users/checkups');

        $response->assertStatus(200)
            ->assertJson(['_status' => true])
            ->assertJsonCount(2, '_data');
    }

    public function test_payment_history_returns_invoice_number_order_id_and_user_name_for_manual_add()
    {
        $member = User::factory()->create([
            'name'      => 'Aarav Sharma',
            'role_type' => 'user',
        ]);

        $order = Order::create([
            'user_id'          => $member->id,
            'order_number'     => 'fitcoachclub_0015',
            'order_date'       => '2026-12-10',
            'product_quantity' => 2,
            'total_amount'     => 2500.00,
            'net_amount'       => 2500.00,
            'user_name'        => $member->name,
        ]);

        // Order-based payment
        Transaction::create([
            'user_id'         => $member->id,
            'order_id'        => $order->id,
            'title'           => 'Order Placed',
            'total_amount'    => 2500.00,
            'received_amount' => 2500,
            'due_amount'      => 0,
            'payment_type'    => 'Received',
            'type'            => 1,
        ]);

        // Manual payment (Admin Manual Add, no order)
        Transaction::create([
            'user_id'         => $member->id,
            'order_id'        => null,
            'title'           => 'Admin Manual Add',
            'total_amount'    => 1500.00,
            'received_amount' => 1500,
            'due_amount'      => 0,
            'payment_type'    => 'Received',
            'type'            => 0,
        ]);

        $response = $this->actingAs($member, 'sanctum')->postJson('/api/payment-history');

        $response->assertStatus(200)
            ->assertJson(['_status' => true]);

        $items = $response->json('_data.data');
        $this->assertCount(2, $items);

        // Ordered by id DESC: manual payment first, order payment second
        $manualItem = $items[0];
        $orderItem = $items[1];

        $this->assertEquals('Aarav Sharma', $manualItem['title']);
        $this->assertNull($manualItem['order_id']);
        $this->assertNull($manualItem['invoice_number']);
        $this->assertEquals('Received', $manualItem['payment_type']);

        $this->assertEquals('Order Placed', $orderItem['title']);
        $this->assertEquals($order->id, $orderItem['order_id']);
        $this->assertEquals('fitcoachclub_0015', $orderItem['invoice_number']);
        $this->assertEquals('Received', $orderItem['payment_type']);
    }
}
