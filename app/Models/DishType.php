<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Cviebrock\EloquentSluggable\Sluggable;
use App\Http\Traits\Orderable;
use App\Http\Traits\Statusable;
use App\Http\Traits\StatusToggleable;
use Illuminate\Database\Eloquent\SoftDeletes;

class DishType extends Model
{
    use SoftDeletes, Orderable, Statusable, StatusToggleable;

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
    public function sluggable()
    {
        return [
            'slug' => [
                'source' => 'name',
                'onUpdate'  => true,
            ],
        ];
    }

    /**
     * to get languages details
     */
    public function languages()
    {
        return $this->hasOne('App\Models\Language');
    }

    // Get Dish Types list records
    public function scopeGetDishTypes($model, $limit = null, $offset = 0, $search = null, $filter = array(), $sort = array())
    {
        $authUser = auth()->user();

        $dishTypes = DishType::select('dish_types.id', 'dish_types.name', 'dish_types.order', 'dish_types.status', 'dish_types.created_at')
            ->where('dish_types.created_by', $authUser->id);

        // Status / visibility filter
        if (isset($filter['status']) && $filter['status'] !== '' && $filter['status'] !== 'all') {
            $dishTypes->where('dish_types.status', (int) $filter['status']);
        }

        // Parameterized search condition (prevents SQL injection)
        if (!empty($search)) {
            $searchTerm = '%' . mb_strtolower(trim($search)) . '%';
            $dishTypes->whereRaw('LOWER(dish_types.name) LIKE ?', [$searchTerm]);
        }

        // Table column sort mapping (0: checkbox, 1: name, 2: visibility/status, 3: order, 4: status, 5: action)
        if (!empty($sort) && isset($sort['column'])) {
            $arr_fields = array('', 'dish_types.name', 'dish_types.status', 'dish_types.order', 'dish_types.status', '');
            $colIndex = (int) $sort['column'];
            $dir = strtolower($sort['dir'] ?? 'desc') === 'asc' ? 'ASC' : 'DESC';

            if (isset($arr_fields[$colIndex]) && $arr_fields[$colIndex] !== '') {
                $dishTypes->orderBy($arr_fields[$colIndex], $dir)->orderBy('dish_types.id', 'DESC');
            } else {
                $dishTypes->orderBy('dish_types.order', 'ASC')->orderBy('dish_types.id', 'DESC');
            }
        } else {
            $dishTypes->orderBy('dish_types.order', 'ASC')->orderBy('dish_types.id', 'DESC');
        }

        if (!empty($limit)) {
            return $dishTypes->skip(max(0, (int) $offset))->take(max(1, (int) $limit))->get();
        }

        return $dishTypes->count();
    }
}
