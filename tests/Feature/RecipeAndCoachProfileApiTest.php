<?php

namespace Tests\Feature;

use App\Models\Coach;
use App\Models\CustomDish;
use App\Models\DishType;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class RecipeAndCoachProfileApiTest extends TestCase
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
                $table->tinyInteger('status')->default(1);
                $table->rememberToken();
                $table->softDeletes();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('dish_types')) {
            Schema::create('dish_types', function (Blueprint $table) {
                $table->increments('id');
                $table->string('name')->nullable();
                $table->string('slug')->nullable();
                $table->integer('order')->default(0);
                $table->tinyInteger('status')->default(1);
                $table->integer('created_by')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('custom_dishes')) {
            Schema::create('custom_dishes', function (Blueprint $table) {
                $table->id();
                $table->integer('dish_type_id')->nullable();
                $table->string('name')->nullable();
                $table->string('slug')->nullable();
                $table->string('image')->nullable();
                $table->longText('description')->nullable();
                $table->integer('order')->default(0);
                $table->tinyInteger('status')->default(1);
                $table->integer('created_by')->nullable();
                $table->timestamps();
                $table->softDeletes();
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
                $table->integer('type')->nullable();
                $table->timestamps();
                $table->softDeletes();
            });
        }

        if (!Schema::hasTable('activity_logs')) {
            Schema::create('activity_logs', function (Blueprint $table) {
                $table->increments('id');
                $table->unsignedBigInteger('user_id')->nullable();
                $table->string('activity_type')->nullable();
                $table->string('activity_module')->nullable();
                $table->text('message')->nullable();
                $table->timestamps();
                $table->softDeletes();
            });
        }

        CustomDish::query()->forceDelete();
        DishType::query()->delete();
        Coach::query()->forceDelete();
        User::query()->forceDelete();
    }

    public function test_recipes_api_paginates_page_1_and_page_2_with_dish_type(): void
    {
        $franchise = User::factory()->create(['role_type' => 'franchise']);
        $member = User::factory()->create([
            'role_type'  => 'user',
            'created_by' => $franchise->id,
        ]);

        $dishType = DishType::create([
            'name'       => 'Healthy Shake',
            'created_by' => $franchise->id,
            'status'     => 1,
        ]);

        for ($i = 1; $i <= 12; $i++) {
            CustomDish::create([
                'dish_type_id' => $dishType->id,
                'name'         => "Recipe $i",
                'slug'         => "recipe-$i",
                'image'        => "recipe-$i.jpg",
                'description'  => "Recipe description $i",
                'order'        => $i,
                'status'       => 1,
                'created_by'   => $franchise->id,
            ]);
        }

        // Inactive recipe should not appear
        CustomDish::create([
            'dish_type_id' => $dishType->id,
            'name'         => 'Inactive Recipe',
            'slug'         => 'inactive-recipe',
            'status'       => 0,
            'created_by'   => $franchise->id,
        ]);

        $page1 = $this->actingAs($member, 'sanctum')
            ->postJson('/api/recipes', ['page' => 1]);

        $page1->assertOk()
            ->assertJson([
                '_status' => true,
                '_data'   => [
                    'current_page' => 1,
                    'per_page'     => 10,
                    'total'        => 12,
                ],
            ]);
        $this->assertCount(10, $page1->json('_data.data'));
        $this->assertEquals('Healthy Shake', $page1->json('_data.data.0.dish_type.name'));

        $page2 = $this->actingAs($member, 'sanctum')
            ->postJson('/api/recipes', ['page' => 2]);

        $page2->assertOk()
            ->assertJson([
                '_status' => true,
                '_data'   => [
                    'current_page' => 2,
                    'per_page'     => 10,
                    'total'        => 12,
                ],
            ]);
        $this->assertCount(2, $page2->json('_data.data'));
    }

    public function test_recipes_api_returns_not_found_when_empty(): void
    {
        $franchise = User::factory()->create(['role_type' => 'franchise']);
        $member = User::factory()->create([
            'role_type'  => 'user',
            'created_by' => $franchise->id,
        ]);

        $response = $this->actingAs($member, 'sanctum')
            ->postJson('/api/recipes', ['page' => 1]);

        $response->assertOk()
            ->assertJson([
                '_status' => false,
                '_data'   => null,
            ]);
    }

    public function test_recipe_details_api_loads_dish_type_and_handles_missing_id(): void
    {
        $franchise = User::factory()->create(['role_type' => 'franchise']);
        $member = User::factory()->create([
            'role_type'  => 'user',
            'created_by' => $franchise->id,
        ]);

        $dishType = DishType::create([
            'name'       => 'Protein Bowl',
            'created_by' => $franchise->id,
            'status'     => 1,
        ]);

        $dish = CustomDish::create([
            'dish_type_id' => $dishType->id,
            'name'         => 'Oats Bowl',
            'slug'         => 'oats-bowl',
            'image'        => 'oats.jpg',
            'description'  => 'Healthy oats bowl',
            'status'       => 1,
            'created_by'   => $franchise->id,
        ]);

        $response = $this->actingAs($member, 'sanctum')
            ->postJson('/api/recipes/details', ['recipe_id' => $dish->id]);

        $response->assertOk()
            ->assertJson([
                '_status' => true,
                '_data'   => [
                    'id'        => $dish->id,
                    'name'      => 'Oats Bowl',
                    'dish_type' => [
                        'id'   => $dishType->id,
                        'name' => 'Protein Bowl',
                    ],
                ],
            ]);

        $missing = $this->actingAs($member, 'sanctum')
            ->postJson('/api/recipes/details', []);

        $missing->assertOk()
            ->assertJson([
                '_status' => false,
                '_data'   => null,
            ]);
    }

    public function test_view_profile_matches_coach_case_insensitively_and_prefers_populated_record(): void
    {
        $franchise = User::factory()->create(['role_type' => 'franchise']);

        // Auto-synced empty stub row created earlier
        Coach::create([
            'franchise_id'  => $franchise->id,
            'name'          => 'Daksha',
            'mobile_number' => null,
            'profile_image' => null,
            'status'        => 1,
        ]);

        // Populated coach row with slight casing/whitespace difference
        Coach::create([
            'franchise_id'  => $franchise->id,
            'name'          => ' daksha ',
            'mobile_number' => '9999999999',
            'profile_image' => 'coach-sample.jpeg',
            'status'        => 1,
        ]);

        // Member with trailing space & different case in coach_name
        $member = User::factory()->create([
            'role_type'  => 'user',
            'created_by' => $franchise->id,
            'coach_name' => 'Daksha ',
        ]);

        $response = $this->actingAs($member, 'sanctum')
            ->postJson('/api/users/view-profile');

        $response->assertOk()
            ->assertJson([
                '_status' => true,
                '_data'   => [
                    'member_id'   => $member->id,
                    'coach_name'  => 'Daksha ',
                    'coach_phone' => '9999999999',
                ],
            ]);

        $this->assertStringContainsString(
            '/uploads/images/users/coach-sample.jpeg',
            (string) $response->json('_data.coach_photo')
        );
    }

    public function test_view_profile_falls_back_to_matching_franchise_owner_and_does_not_leak_to_other_coaches(): void
    {
        $franchise = User::factory()->create([
            'name'          => 'Nutrihut By Daksha',
            'role_type'     => 'franchise',
            'mobile_number' => '9876500000',
            'profile_image' => 'daksha-owner.jpg',
        ]);

        // Auto-synced empty stub row in coaches table
        Coach::create([
            'franchise_id'  => $franchise->id,
            'name'          => 'Daksha',
            'mobile_number' => null,
            'profile_image' => null,
            'status'        => 1,
        ]);

        $memberDaksha = User::factory()->create([
            'role_type'  => 'user',
            'created_by' => $franchise->id,
            'coach_name' => 'Daksha',
        ]);

        $memberOtherCoach = User::factory()->create([
            'role_type'  => 'user',
            'created_by' => $franchise->id,
            'coach_name' => 'Coach Rahul',
        ]);

        $resDaksha = $this->actingAs($memberDaksha, 'sanctum')
            ->postJson('/api/users/view-profile');

        $resDaksha->assertOk()
            ->assertJson([
                '_status' => true,
                '_data'   => [
                    'coach_name'  => 'Daksha',
                    'coach_phone' => '9876500000',
                ],
            ]);
        $this->assertStringContainsString(
            '/uploads/images/users/daksha-owner.jpg',
            (string) $resDaksha->json('_data.coach_photo')
        );

        // Must NOT leak Daksha's phone/photo to a different coach name
        $resOther = $this->actingAs($memberOtherCoach, 'sanctum')
            ->postJson('/api/users/view-profile');

        $resOther->assertOk()
            ->assertJson([
                '_status' => true,
                '_data'   => [
                    'coach_name'  => 'Coach Rahul',
                    'coach_phone' => null,
                    'coach_photo' => null,
                ],
            ]);
    }

    public function test_view_profile_matches_partial_coach_name_within_same_franchise(): void
    {
        $franchise = User::factory()->create([
            'name'      => 'Wellness Club',
            'role_type' => 'franchise',
        ]);

        Coach::create([
            'franchise_id'  => $franchise->id,
            'name'          => 'Daksha Sankhla',
            'mobile_number' => '9123456789',
            'profile_image' => 'daksha-sankhla.png',
            'status'        => 1,
        ]);

        $member = User::factory()->create([
            'role_type'  => 'user',
            'created_by' => $franchise->id,
            'coach_name' => 'Daksha',
        ]);

        $response = $this->actingAs($member, 'sanctum')
            ->postJson('/api/users/view-profile');

        $response->assertOk()
            ->assertJson([
                '_status' => true,
                '_data'   => [
                    'coach_name'  => 'Daksha',
                    'coach_phone' => '9123456789',
                ],
            ]);
        $this->assertStringContainsString(
            '/uploads/images/users/daksha-sankhla.png',
            (string) $response->json('_data.coach_photo')
        );
    }
}
