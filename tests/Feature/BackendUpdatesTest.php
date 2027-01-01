<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\BodyCheckup;
use App\Models\MealType;
use App\Models\Rating;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class BackendUpdatesTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        if (!Schema::hasTable('users')) {
            Schema::create('users', function (Blueprint $table) {
                $table->increments('id');
                $table->string('name')->nullable();
                $table->string('email')->unique();
                $table->timestamp('email_verified_at')->nullable();
                $table->string('password')->nullable();
                $table->string('role_type')->default('user');
                $table->unsignedInteger('created_by')->nullable();
                $table->integer('meal_type_id')->nullable();
                $table->integer('days')->default(0);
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

        if (!Schema::hasTable('meal_types')) {
            Schema::create('meal_types', function (Blueprint $table) {
                $table->id();
                $table->string('name')->nullable();
                $table->timestamps();
                $table->softDeletes();
            });
        }

        if (!Schema::hasTable('ratings')) {
            Schema::create('ratings', function (Blueprint $table) {
                $table->increments('id');
                $table->unsignedInteger('user_id')->nullable();
                $table->unsignedInteger('rating_user_id')->nullable();
                $table->decimal('rating', 3, 1)->nullable();
                $table->text('message')->nullable();
                $table->tinyInteger('status')->default(1);
                $table->timestamps();
            });
        }

        BodyCheckup::query()->delete();
        Attendance::query()->forceDelete();
        Rating::query()->delete();
        User::query()->forceDelete();
    }

    public function test_body_checkups_store_history_and_validation()
    {
        $user = User::factory()->create(['role_type' => 'user']);

        // 1. Validation failure on negative weight / invalid date
        $invalid = $this->actingAs($user, 'sanctum')->postJson('/api/users/checkups', [
            'date'   => 'not-a-date',
            'weight' => -5,
        ]);
        $invalid->assertStatus(422)->assertJson(['_status' => false]);

        // 2. Store first checkup
        $res1 = $this->actingAs($user, 'sanctum')->postJson('/api/users/checkups', [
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

        $res1->assertStatus(200)
            ->assertJson([
                '_status' => true,
                '_data'   => [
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
                ],
            ]);

        // 3. Store second checkup for another date (should preserve historical record)
        $this->actingAs($user, 'sanctum')->postJson('/api/users/checkups', [
            'date'   => '2026-12-07',
            'weight' => 73.2,
            'bmi'    => 23.9,
        ])->assertStatus(200);

        // 4. Fetch history
        $list = $this->actingAs($user, 'sanctum')->postJson('/api/users/checkups', []);
        $list->assertStatus(200)->assertJson(['_status' => true]);
        $this->assertCount(2, $list->json('_data'));
    }

    public function test_coach_can_add_and_edit_body_checkup_and_reflected_in_api()
    {
        $coach = User::factory()->create(['role_type' => 'franchise']);
        $member = User::factory()->create(['role_type' => 'user', 'created_by' => $coach->id]);

        $encMemberId = ev($member->id);

        // Coach adds checkup
        $this->actingAs($coach)->post(route('nutritionPanel.users.storeBodyCheckup', ['id' => $encMemberId]), [
            'date'        => '2026-12-05',
            'weight'      => 70.0,
            'body_fat'    => 20.0,
            'visceral_fat'=> 7.0,
            'body_age'    => 28,
            'muscle_mass' => 35.0,
            'rm'          => 1600,
            'bmi'         => 22.5,
            'hip'         => 94.0,
            'waist'       => 80.0,
        ])->assertRedirect();

        $checkup = BodyCheckup::where('user_id', $member->id)->first();
        $this->assertNotNull($checkup);
        $this->assertEquals(70.0, $checkup->weight);

        // Coach edits checkup
        $this->actingAs($coach)->post(route('nutritionPanel.users.updateBodyCheckup', [
            'id'        => $encMemberId,
            'checkupId' => ev($checkup->id),
        ]), [
            'date'   => '2026-12-05',
            'weight' => 69.5,
            'bmi'    => 22.3,
        ])->assertRedirect();

        // User fetches via API and sees updated value
        $apiRes = $this->actingAs($member, 'sanctum')->postJson('/api/users/checkups', []);
        $apiRes->assertStatus(200);
        $this->assertEquals(69.5, $apiRes->json('_data.0.weight'));
    }

    public function test_attendance_present_dates_includes_duplicates_and_excludes_deleted()
    {
        $user = User::factory()->create(['role_type' => 'user']);
        $year = date('Y');
        $month = date('m');
        $d1 = Carbon::createFromDate($year, $month, 1)->toDateString();
        $d2 = Carbon::createFromDate($year, $month, 2)->toDateString();

        // Duplicate entries on d1 should both be returned by API
        Attendance::create(['user_id' => $user->id, 'date' => $d1, 'type' => 2]);
        Attendance::create(['user_id' => $user->id, 'date' => $d1, 'type' => 2]);
        $att2 = Attendance::create(['user_id' => $user->id, 'date' => $d2, 'type' => 2]);

        $res = $this->actingAs($user, 'sanctum')->postJson('/api/attendence', [
            'year'  => $year,
            'month' => $month,
        ]);

        $res->assertStatus(200);
        $this->assertEquals(3, $res->json('_data.present_count'));
        $this->assertEquals([$d1, $d1, $d2], $res->json('_data.present_dates'));

        // Delete d2
        $att2->delete();

        $resAfter = $this->actingAs($user, 'sanctum')->postJson('/api/attendence', [
            'year'  => $year,
            'month' => $month,
        ]);
        $resAfter->assertStatus(200);
        $this->assertEquals(2, $resAfter->json('_data.present_count'));
        $this->assertEquals([$d1, $d1], $resAfter->json('_data.present_dates'));
    }

    public function test_weight_upload_syncs_immediately_and_allows_same_day_update()
    {
        config(['filesystems.default' => 'local']);
        Storage::shouldReceive('disk')
            ->with('local')
            ->andReturn(new class {
                public function putFileAs($path, $file, $name)
                {
                    return $path . '/' . $name;
                }
            });

        $user = User::factory()->create(['role_type' => 'user', 'current_weight' => '75']);
        $image = UploadedFile::fake()->image('scale.jpg');

        $res = $this->actingAs($user, 'sanctum')->post('/api/attendence/update-weight', [
            'weight'       => 73.5,
            'weight_image' => $image,
        ]);

        $res->assertStatus(200)
            ->assertJson([
                '_status'      => true,
                'weight'       => 1,
                'weight_image' => 1,
            ]);

        $this->assertEquals('73.5', $user->fresh()->current_weight);

        // View profile immediately reflects weight_image = 1
        $profile = $this->actingAs($user, 'sanctum')->postJson('/api/users/view-profile', []);
        $profile->assertStatus(200)->assertJson([
            'weight'       => 1,
            'weight_image' => 1,
        ]);

        // Dashboard graph immediately includes today's weight
        $graph = $this->actingAs($user, 'sanctum')->postJson('/api/dashboard', []);
        $graph->assertStatus(200)->assertJson(['_status' => true]);
        $this->assertCount(1, $graph->json('_data'));

        // Second upload on same day is now allowed and updates weight
        $second = $this->actingAs($user, 'sanctum')->postJson('/api/attendence/update-weight', [
            'weight' => 73.0,
        ]);
        $second->assertStatus(200)
            ->assertJson([
                '_status'        => true,
                'weight'         => 1,
                'current_weight' => '73',
            ]);
        $this->assertEquals('73', $user->fresh()->current_weight);
    }

    public function test_dashboard_weight_includes_plan_visit_fields_and_handles_no_plan()
    {
        // User without active plan
        $noPlanUser = User::factory()->create([
            'role_type' => 'user',
            'days'      => 0,
        ]);

        $resNoPlan = $this->actingAs($noPlanUser, 'sanctum')->postJson('/api/dashboard/weight', []);
        $resNoPlan->assertStatus(200)->assertJson([
            '_status'               => true,
            'total_plan_visits'     => 0,
            'completed_plan_visits' => 0,
            'weekly_visit_target'   => 0,
        ]);

        // User with active plan & duplicate attendance on one day
        $planUser = User::factory()->create([
            'role_type'  => 'user',
            'days'       => 11,
            'start_date' => '2026-12-01',
            'end_date'   => '2026-12-30',
        ]);

        // 2 unique days (one duplicated)
        Attendance::create(['user_id' => $planUser->id, 'date' => '2026-12-01', 'type' => 2]);
        Attendance::create(['user_id' => $planUser->id, 'date' => '2026-12-01', 'type' => 2]);
        Attendance::create(['user_id' => $planUser->id, 'date' => '2026-12-02', 'type' => 2]);

        $resPlan = $this->actingAs($planUser, 'sanctum')->postJson('/api/dashboard/weight', []);
        $resPlan->assertStatus(200)->assertJson([
            '_status'               => true,
            'completed_plan_visits' => 2,
            'total_plan_visits'     => 13,
        ]);
        $this->assertGreaterThan(0, $resPlan->json('weekly_visit_target'));
    }

    public function test_check_attendance_returns_all_today_records_and_count()
    {
        $user = User::factory()->create(['role_type' => 'user']);
        $today = Carbon::today()->toDateString();

        $att1 = Attendance::create(['user_id' => $user->id, 'date' => $today, 'weight' => '86.9', 'type' => 2]);
        $att2 = Attendance::create(['user_id' => $user->id, 'date' => $today, 'weight' => null, 'type' => 2]);
        $deleted = Attendance::create(['user_id' => $user->id, 'date' => $today, 'type' => 2]);
        $deleted->delete();

        $res = $this->actingAs($user, 'sanctum')->postJson('/api/attendence/check');
        $res->assertStatus(200)->assertJson([
            '_status'                => true,
            'today_attendance_count' => 2,
            '_data'                  => [
                'id' => $att2->id,
            ],
        ]);
        $this->assertCount(2, $res->json('today_attendances'));
        $this->assertEquals([$att2->id, $att1->id], array_column($res->json('today_attendances'), 'id'));
    }

    public function test_dashboard_api_includes_attendances_without_weight()
    {
        $user = User::factory()->create(['role_type' => 'user']);
        $today = Carbon::today()->toDateString();

        Attendance::create(['user_id' => $user->id, 'date' => $today, 'weight' => '86.9', 'type' => 2]);
        Attendance::create(['user_id' => $user->id, 'date' => $today, 'weight' => null, 'type' => 2]);
        Attendance::create(['user_id' => $user->id, 'date' => $today, 'weight' => '', 'type' => 2]);

        $res = $this->actingAs($user, 'sanctum')->postJson('/api/dashboard', [
            'year'  => date('Y'),
            'month' => date('m'),
            'days'  => 30,
        ]);

        $res->assertStatus(200)->assertJson(['_status' => true]);
        $this->assertCount(3, $res->json('_data'));
        $this->assertEquals('86.9', $res->json('_data.0.weight'));
        $this->assertNull($res->json('_data.1.weight'));
        $this->assertEquals('', $res->json('_data.2.weight'));
    }

    public function test_dashboard_weight_returns_accurate_weekly_visits_and_remaining_days_in_week()
    {
        // Friday, 01 Jan 2027 -> Mon 28 Dec 2026 to Sun 03 Jan 2027 (Sat & Sun = 2 days left)
        Carbon::setTestNow(Carbon::create(2027, 1, 1, 11, 45, 0));

        try {
            $user = User::factory()->create([
                'role_type'  => 'user',
                'days'       => 14,
                'start_date' => '2026-12-01',
                'end_date'   => '2027-02-28',
            ]);

            // Previous week visit (must NOT count toward current week)
            Attendance::create(['user_id' => $user->id, 'date' => '2026-12-27', 'type' => 2]);

            // Current week: 2 unique dates (with duplicate on 2027-01-01) + 1 deleted
            Attendance::create(['user_id' => $user->id, 'date' => '2026-12-30', 'type' => 2]);
            Attendance::create(['user_id' => $user->id, 'date' => '2027-01-01', 'type' => 2]);
            Attendance::create(['user_id' => $user->id, 'date' => '2027-01-01', 'type' => 2]);
            $deleted = Attendance::create(['user_id' => $user->id, 'date' => '2026-12-29', 'type' => 2]);
            $deleted->delete();

            $res = $this->actingAs($user, 'sanctum')->postJson('/api/dashboard/weight', []);
            $res->assertStatus(200)->assertJson([
                '_status'                 => true,
                'weekly_visit_target'     => 7,
                'completed_weekly_visits' => 2,
                'remaining_weekly_visits' => 5,
                'remaining_days_in_week'  => 2,
            ]);
        } finally {
            Carbon::setTestNow();
        }
    }
}
