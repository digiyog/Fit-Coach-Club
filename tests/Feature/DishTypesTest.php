<?php

namespace Tests\Feature;

use App\Models\DishType;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class DishTypesTest extends TestCase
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

    public function test_get_dish_types_filters_by_status_and_handles_special_chars_in_search(): void
    {
        $owner = $this->createFranchise('owner@example.com');
        $other = $this->createFranchise('other@example.com');

        DishType::create(['name' => "Coach's Special", 'order' => 1, 'status' => 1, 'created_by' => $owner->id]);
        DishType::create(['name' => 'Hidden Bowls', 'order' => 2, 'status' => 0, 'created_by' => $owner->id]);
        DishType::create(['name' => 'Other Franchise Dish', 'order' => 1, 'status' => 1, 'created_by' => $other->id]);

        // Status filter = 1
        $resActive = $this->actingAs($owner)->getJson(route('nutritionPanel.dish-types.getDishTypes', [
            'draw'   => 1,
            'start'  => 0,
            'length' => 20,
            'status' => '1',
        ]));

        $resActive->assertOk()->assertJson([
            'iTotalRecords'        => 2,
            'iTotalDisplayRecords' => 1,
            'stats'                => [
                'total'     => 2,
                'published' => 1,
                'hidden'    => 1,
            ],
        ]);

        // Safe search with apostrophe (previously caused SQL syntax error / injection)
        $resSearch = $this->actingAs($owner)->getJson(route('nutritionPanel.dish-types.getDishTypes', [
            'draw'   => 2,
            'start'  => 0,
            'length' => 20,
            'search' => ['value' => "coach's"],
        ]));

        $resSearch->assertOk()->assertJson([
            'iTotalDisplayRecords' => 1,
        ]);
    }

    public function test_store_validates_and_creates_dish_type(): void
    {
        $owner = $this->createFranchise('store@example.com');

        $invalid = $this->actingAs($owner)->post(route('nutritionPanel.dish-types.store'), [
            'name' => '',
        ]);
        $invalid->assertSessionHasErrors('name');

        $valid = $this->actingAs($owner)->post(route('nutritionPanel.dish-types.store'), [
            'name'  => 'Smoothies',
            'order' => 3,
        ]);
        $valid->assertRedirect(route('nutritionPanel.dish-types.index'));

        $this->assertDatabaseHas('dish_types', [
            'name'       => 'Smoothies',
            'order'      => 3,
            'status'     => 1,
            'created_by' => $owner->id,
        ]);
    }

    public function test_change_status_update_order_and_soft_delete_respect_ownership(): void
    {
        $owner = $this->createFranchise('sec_owner@example.com');
        $other = $this->createFranchise('sec_other@example.com');

        $ownDish = DishType::create(['name' => 'Shakes', 'order' => 1, 'status' => 1, 'created_by' => $owner->id]);
        $otherDish = DishType::create(['name' => 'Other Shakes', 'order' => 1, 'status' => 1, 'created_by' => $other->id]);

        // Toggle status (attempt both own and other)
        $this->actingAs($owner)->postJson(route('nutritionPanel.dish-types.changeStatus'), [
            'ids' => [$ownDish->id, $otherDish->id],
        ])->assertOk()->assertJson(['_status' => true]);

        $this->assertEquals(0, $ownDish->fresh()->status);
        $this->assertEquals(1, $otherDish->fresh()->status); // NOT modified

        // Update order (including non-existent ID and other franchise ID)
        $this->actingAs($owner)->postJson(route('nutritionPanel.dish-types.updateOrder'), [
            'ids' => [[$ownDish->id, 5], [$otherDish->id, 99], [99999, 10]],
        ])->assertOk()->assertJson(['_status' => true]);

        $this->assertEquals(5, $ownDish->fresh()->order);
        $this->assertEquals(1, $otherDish->fresh()->order); // NOT modified

        // Destroy (soft delete own, must NOT delete other)
        $this->actingAs($owner)->deleteJson(route('nutritionPanel.dish-types.destroy'), [
            'ids' => [$ownDish->id, $otherDish->id],
        ])->assertOk()->assertJson(['_status' => true]);

        $this->assertSoftDeleted('dish_types', ['id' => $ownDish->id]);
        $this->assertNotNull(DishType::find($otherDish->id)); // Still active!
    }
}
