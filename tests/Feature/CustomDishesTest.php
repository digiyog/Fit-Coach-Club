<?php

namespace Tests\Feature;

use App\Models\CustomDish;
use App\Models\DishType;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class CustomDishesTest extends TestCase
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

        if (!Schema::hasTable('dish_types')) {
            Schema::create('dish_types', function (Blueprint $table) {
                $table->id();
                $table->string('name')->nullable();
                $table->integer('order')->default(0);
                $table->integer('status')->default(1);
                $table->integer('created_by')->nullable();
                $table->timestamps();
                $table->softDeletes();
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

        CustomDish::withTrashed()->forceDelete();
        DishType::withTrashed()->forceDelete();
        User::query()->forceDelete();
    }

    private function createFranchise(string $email): User
    {
        return User::create([
            'name'      => 'Franchise Owner',
            'email'     => $email,
            'password'  => bcrypt('password'),
            'role_type' => 'franchise',
            'status'    => 1,
        ]);
    }

    public function test_get_custom_dishes_filters_by_category_status_and_safe_search(): void
    {
        $owner = $this->createFranchise('cd_owner@example.com');
        $other = $this->createFranchise('cd_other@example.com');

        $shakes = DishType::create(['name' => 'Shakes', 'created_by' => $owner->id, 'status' => 1]);
        $bowls = DishType::create(['name' => 'Bowls', 'created_by' => $owner->id, 'status' => 1]);

        CustomDish::create(['dish_type_id' => $shakes->id, 'name' => "Chef's Berry Shake", 'order' => 1, 'status' => 1, 'created_by' => $owner->id]);
        CustomDish::create(['dish_type_id' => $bowls->id, 'name' => 'Oats Bowl', 'order' => 2, 'status' => 0, 'created_by' => $owner->id]);
        CustomDish::create(['dish_type_id' => $shakes->id, 'name' => 'Other Dish', 'order' => 1, 'status' => 1, 'created_by' => $other->id]);

        // Filter by dish_type_id + status
        $filtered = $this->actingAs($owner)->getJson(route('nutritionPanel.custom-dishes.getCustomDishes', [
            'draw'         => 1,
            'start'        => 0,
            'length'       => 20,
            'dish_type_id' => $shakes->id,
            'status'       => '1',
        ]));

        $filtered->assertOk()->assertJson([
            'iTotalRecords'        => 2,
            'iTotalDisplayRecords' => 1,
            'stats'                => [
                'total'    => 2,
                'active'   => 1,
                'inactive' => 1,
            ],
        ]);

        // Search with apostrophe (previously vulnerable to SQL injection / syntax error & ambiguous id)
        $search = $this->actingAs($owner)->getJson(route('nutritionPanel.custom-dishes.getCustomDishes', [
            'draw'   => 2,
            'start'  => 0,
            'length' => 20,
            'search' => ['value' => "chef's"],
        ]));

        $search->assertOk()->assertJson(['iTotalDisplayRecords' => 1]);
        $this->assertStringContainsString('href=', (string) $search->json('aaData.0.action'));
    }

    public function test_store_validates_and_creates_custom_dish(): void
    {
        $owner = $this->createFranchise('cd_store@example.com');
        $type = DishType::create(['name' => 'Shakes', 'created_by' => $owner->id, 'status' => 1]);

        $this->actingAs($owner)->post(route('nutritionPanel.custom-dishes.store'), [
            'name' => '',
        ])->assertSessionHasErrors(['name', 'dish_type_id']);

        $this->actingAs($owner)->post(route('nutritionPanel.custom-dishes.store'), [
            'name'         => 'Protein Shake',
            'dish_type_id' => $type->id,
            'description'  => '<p>Healthy shake</p>',
            'order'        => 2,
        ])->assertRedirect(route('nutritionPanel.custom-dishes.index'));

        $this->assertDatabaseHas('custom_dishes', [
            'name'         => 'Protein Shake',
            'dish_type_id' => $type->id,
            'order'        => 2,
            'status'       => 1,
            'created_by'   => $owner->id,
        ]);
    }

    public function test_change_status_update_order_and_destroy_respect_ownership(): void
    {
        $owner = $this->createFranchise('cd_sec_owner@example.com');
        $other = $this->createFranchise('cd_sec_other@example.com');

        $ownDish = CustomDish::create(['name' => 'Own Dish', 'order' => 1, 'status' => 1, 'created_by' => $owner->id]);
        $otherDish = CustomDish::create(['name' => 'Other Dish', 'order' => 1, 'status' => 1, 'created_by' => $other->id]);

        $this->actingAs($owner)->postJson(route('nutritionPanel.custom-dishes.changeStatus'), [
            'ids' => [$ownDish->id, $otherDish->id],
        ])->assertOk()->assertJson(['_status' => true]);

        $this->assertEquals(0, $ownDish->fresh()->status);
        $this->assertEquals(1, $otherDish->fresh()->status);

        $this->actingAs($owner)->postJson(route('nutritionPanel.custom-dishes.updateOrder'), [
            'ids' => [[$ownDish->id, 4], [$otherDish->id, 88], [99999, 5]],
        ])->assertOk()->assertJson(['_status' => true]);

        $this->assertEquals(4, $ownDish->fresh()->order);
        $this->assertEquals(1, $otherDish->fresh()->order);

        $this->actingAs($owner)->deleteJson(route('nutritionPanel.custom-dishes.destroy'), [
            'ids' => [$ownDish->id, $otherDish->id],
        ])->assertOk()->assertJson(['_status' => true]);

        $this->assertSoftDeleted('custom_dishes', ['id' => $ownDish->id]);
        $this->assertNotNull(CustomDish::find($otherDish->id));
    }
}
