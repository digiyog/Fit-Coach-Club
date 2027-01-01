<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\AttendanceLogs;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ManualAttendanceTest extends TestCase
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
                $table->unsignedInteger('created_by')->nullable();
                $table->integer('days')->default(0);
                $table->string('current_weight')->nullable();
                $table->tinyInteger('status')->default(1);
                $table->softDeletes();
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

        if (!Schema::hasTable('attendance_logs')) {
            Schema::create('attendance_logs', function (Blueprint $table) {
                $table->increments('id');
                $table->integer('user_id')->nullable();
                $table->date('date')->nullable();
                $table->string('remark')->nullable();
                $table->text('message')->nullable();
                $table->integer('days')->default(0);
                $table->integer('total_days')->default(0);
                $table->integer('created_by')->nullable();
                $table->timestamps();
                $table->softDeletes();
            });
        }

        AttendanceLogs::query()->forceDelete();
        Attendance::query()->forceDelete();
        User::query()->forceDelete();
    }

    private function createFranchiseAndMember(int $days = 14): array
    {
        $coach = User::create([
            'name'      => 'Nutrihut By Daksha',
            'email'     => 'coach_' . uniqid() . '@example.com',
            'password'  => bcrypt('password'),
            'role_type' => 'franchise',
            'status'    => 1,
        ]);

        $member = User::create([
            'name'           => 'Vivek Gehlot',
            'email'          => 'member_' . uniqid() . '@example.com',
            'password'       => bcrypt('password'),
            'role_type'      => 'user',
            'created_by'     => $coach->id,
            'days'           => $days,
            'current_weight' => '86.9',
            'status'         => 1,
        ]);

        AttendanceLogs::create([
            'user_id'    => $member->id,
            'date'       => '2026-12-01',
            'remark'     => 'Add User Days',
            'message'    => 'Plan added',
            'days'       => $days,
            'total_days' => $days,
            'created_by' => $coach->id,
        ]);

        return [$coach, $member];
    }

    public function test_mark_manual_attendance_creates_record_and_decrements_days(): void
    {
        [$coach, $member] = $this->createFranchiseAndMember(14);

        $response = $this->actingAs($coach)
            ->post(route('nutritionPanel.manual-attendances.addManualAttendance'), [
                'user_id' => $member->id,
                'date'    => '28-12-2026',
                'days'    => 1,
                'remark'  => 'Missed session',
            ]);

        $response->assertRedirect();
        $notification = session('notification');
        $this->assertTrue($notification['_status']);
        $this->assertStringContainsString('1 day(s) attendance marked successfully.', $notification['_message']);

        $this->assertEquals(13, $member->fresh()->days);
        $this->assertTrue(
            Attendance::where('user_id', $member->id)->where('type', 2)->whereDate('date', '2026-12-28')->exists()
        );
    }

    public function test_mark_manual_attendance_allows_duplicate_on_same_date(): void
    {
        [$coach, $member] = $this->createFranchiseAndMember(14);

        Attendance::create([
            'franchise_id' => $coach->id,
            'user_id'      => $member->id,
            'date'         => '2027-01-01',
            'type'         => 2,
        ]);

        AttendanceLogs::create([
            'user_id'    => $member->id,
            'date'       => '2027-01-01',
            'remark'     => 'Attendance',
            'days'       => 1,
            'total_days' => 13,
            'created_by' => $coach->id,
        ]);

        $response = $this->actingAs($coach)
            ->post(route('nutritionPanel.manual-attendances.addManualAttendance'), [
                'user_id' => $member->id,
                'date'    => '01-01-2027',
                'days'    => 1,
            ]);

        $response->assertRedirect();
        $notification = session('notification');
        $this->assertTrue($notification['_status']);
        $this->assertEquals('success', $notification['_type']);
        $this->assertStringContainsString('1 day(s) attendance marked successfully.', $notification['_message']);
        $this->assertEquals(
            2,
            Attendance::where('user_id', $member->id)->where('type', 2)->whereDate('date', '2027-01-01')->count()
        );
        $this->assertEquals(12, $member->fresh()->days);
    }

    public function test_mark_multiple_days_marks_all_including_existing_date(): void
    {
        [$coach, $member] = $this->createFranchiseAndMember(14);

        Attendance::create([
            'franchise_id' => $coach->id,
            'user_id'      => $member->id,
            'date'         => '2027-01-01',
            'type'         => 2,
        ]);

        AttendanceLogs::create([
            'user_id'    => $member->id,
            'date'       => '2027-01-01',
            'remark'     => 'Attendance',
            'days'       => 1,
            'total_days' => 13,
            'created_by' => $coach->id,
        ]);

        $response = $this->actingAs($coach)
            ->post(route('nutritionPanel.manual-attendances.addManualAttendance'), [
                'user_id' => $member->id,
                'date'    => '01-01-2027',
                'days'    => 2,
            ]);

        $response->assertRedirect();
        $notification = session('notification');
        $this->assertTrue($notification['_status']);
        $this->assertStringContainsString('2 day(s) attendance marked successfully.', $notification['_message']);
        $this->assertEquals(
            2,
            Attendance::where('user_id', $member->id)->where('type', 2)->whereDate('date', '2027-01-01')->count()
        );
        $this->assertTrue(
            Attendance::where('user_id', $member->id)->where('type', 2)->whereDate('date', '2027-01-02')->exists()
        );
        $this->assertEquals(11, $member->fresh()->days);
    }

    public function test_add_today_weight_parses_dmy_date_and_syncs_current_weight(): void
    {
        [$coach, $member] = $this->createFranchiseAndMember(14);

        Attendance::create([
            'franchise_id' => $coach->id,
            'user_id'      => $member->id,
            'date'         => '2027-01-05',
            'type'         => 2,
        ]);

        $response = $this->actingAs($coach)
            ->post(route('nutritionPanel.manual-attendances.addTodayWeight'), [
                'user_id' => $member->id,
                'date'    => '05-01-2027',
                'weight'  => '85.4',
            ]);

        $response->assertRedirect();
        $notification = session('notification');
        $this->assertTrue($notification['_status']);
        $this->assertEquals(
            '85.4',
            Attendance::where('user_id', $member->id)->whereDate('date', '2027-01-05')->value('weight')
        );
        $this->assertEquals('85.4', $member->fresh()->current_weight);
    }

    public function test_get_manual_attendance_returns_individual_rows_without_merging(): void
    {
        [$coach, $member] = $this->createFranchiseAndMember(14);

        Attendance::create([
            'franchise_id' => $coach->id,
            'user_id'      => $member->id,
            'date'         => '2027-01-01',
            'weight'       => '86.9',
            'type'         => 2,
        ]);
        Attendance::create([
            'franchise_id' => $coach->id,
            'user_id'      => $member->id,
            'date'         => '2027-01-01',
            'weight'       => null,
            'type'         => 2,
        ]);

        $response = $this->actingAs($coach)
            ->get(route('nutritionPanel.manual-attendances.getManualAttendance', [
                'user_id' => $member->id,
                'draw'    => 1,
                'start'   => 0,
                'length'  => 20,
            ]));

        $response->assertOk();
        $payload = json_decode($response->getContent(), true);

        $this->assertEquals(2, $payload['iTotalRecords']);
        $this->assertCount(2, $payload['aaData']);
        $this->assertEquals('01 Jan 2027', $payload['aaData'][0]['attendence_date']);
        $this->assertEquals(1, $payload['aaData'][0]['attendence_count']);
        $this->assertEquals('01 Jan 2027', $payload['aaData'][1]['attendence_date']);
        $this->assertEquals(1, $payload['aaData'][1]['attendence_count']);
    }
}
