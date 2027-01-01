<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Http\Traits\Orderable;
use App\Http\Traits\Statusable;
use App\Http\Traits\StatusToggleable;
use Illuminate\Database\Eloquent\SoftDeletes;
use Cviebrock\EloquentSluggable\Sluggable;
use App\Http\Traits\HasSlug;

class CustomDish extends Model
{
    use HasFactory, SoftDeletes , Orderable, Statusable, StatusToggleable, Sluggable, HasSlug;
    
    protected $table = 'custom_dishes';

    /**
     * The attributes that aren't mass assignable.
     *
     * @var array
     */
    protected $guarded = [
        'id',
        'created_at',
        'updated_at'
    ];

    /**
     * Return the sluggable configuration array for this model.
     *
     * @return array
     */
    public function sluggable(): array
    {
        return [
            'slug' => [
                'source' => 'name',
                'separator'  => '_',
                'on_update'  => true,
            ],
        ];
    }

    public function dish_type()
    {
        return $this->hasOne('App\Models\DishType', 'id', 'dish_type_id');
    }

    // Get Custom dishes list records
    public function scopeGetCustomDishes($model, $limit = null, $offset = 0, $search = null, $filter = array(), $sort = array())
    {
        $authUser = auth()->user();

        $customDishes = CustomDish::select(
            'custom_dishes.id',
            'custom_dishes.dish_type_id',
            'custom_dishes.name',
            'custom_dishes.image',
            'custom_dishes.description',
            'custom_dishes.order',
            'custom_dishes.status',
            'custom_dishes.created_at'
        )
            ->leftJoin('dish_types', 'dish_types.id', '=', 'custom_dishes.dish_type_id')
            ->where('custom_dishes.created_by', $authUser->id)
            ->with(['dish_type' => function ($qry) {
                $qry->select('id', 'name');
            }]);

        // Status filter
        if (isset($filter['status']) && $filter['status'] !== '' && $filter['status'] !== 'all') {
            $customDishes->where('custom_dishes.status', (int) $filter['status']);
        }

        // Dish Type filter
        if (!empty($filter['dish_type_id']) && $filter['dish_type_id'] !== 'all') {
            $customDishes->where('custom_dishes.dish_type_id', (int) $filter['dish_type_id']);
        }

        // Parameterized search condition (prevents SQL injection & ambiguous columns)
        if (!empty($search)) {
            $searchTerm = '%' . mb_strtolower(trim($search)) . '%';
            $customDishes->where(function ($q) use ($searchTerm) {
                $q->whereRaw('LOWER(custom_dishes.name) LIKE ?', [$searchTerm])
                    ->orWhereRaw('LOWER(dish_types.name) LIKE ?', [$searchTerm]);
            });
        }

        // Table columns sort conditions (0: checkbox, 1: dish_type, 2: name, 3: description, 4: order, 5: status, 6: action)
        if (!empty($sort) && isset($sort['column'])) {
            $arr_fields = array('', 'dish_types.name', 'custom_dishes.name', 'custom_dishes.description', 'custom_dishes.order', 'custom_dishes.status', '');
            $colIndex = (int) $sort['column'];
            $dir = strtolower($sort['dir'] ?? 'desc') === 'asc' ? 'ASC' : 'DESC';

            if (isset($arr_fields[$colIndex]) && $arr_fields[$colIndex] !== '') {
                $customDishes->orderBy($arr_fields[$colIndex], $dir)->orderBy('custom_dishes.id', 'DESC');
            } else {
                $customDishes->orderBy('custom_dishes.order', 'ASC')->orderBy('custom_dishes.id', 'DESC');
            }
        } else {
            $customDishes->orderBy('custom_dishes.order', 'ASC')->orderBy('custom_dishes.id', 'DESC');
        }

        if (!empty($limit)) {
            return $customDishes->skip(max(0, (int) $offset))->take(max(1, (int) $limit))->get();
        }

        return $customDishes->count();
    }
}

