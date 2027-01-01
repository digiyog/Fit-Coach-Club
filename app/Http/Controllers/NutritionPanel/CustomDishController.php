<?php

namespace App\Http\Controllers\NutritionPanel;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Carbon\Carbon;
use DataTables;
use App\Models\DishType;
use App\Models\CustomDish;
use App\Http\Traits\UploadImage;
use Storage;
use Cviebrock\EloquentSluggable\Services\SlugService;

class CustomDishController extends Controller
{
    use UploadImage;

    /**
     * @var array
    */
    public $viewData = [];

    /**
     * Create a new controller instance.
     *
     * @return void
    */
    public function __construct()
    {
        $this->middleware('auth.admin');
    }

    /**
     * View Custom Dishes list.
     *
     * @return \Illuminate\View\View|\Illuminate\Contracts\View\Factory
     *
     * @author Sandeep
     * @created_at 20 Jan 2023
    */
    public function index()
    {
        $authUser = auth()->user();

        // Adding breadcrumb array
        $breadcrumb = [
            __('language.dashboard') => route('nutritionPanel.dashboard'),
            'Custom Dishes' => '',
        ];

        // Breadcrumb Button
        $breadcrumbButton = [];
        // Add Button
      
        $breadcrumbButton[] = [
            'btn_class' => 'btn btn-primary mt-2 rounded-circle',
            'btn_link' => route('nutritionPanel.custom-dishes.create'),
            'btn_icon' => 'plus',
            'btn_text' => __('language.add_button'),
            'attributes' => []
        ];

        // Statistics & Filter Options
        $totalDishes     = CustomDish::where('created_by', $authUser->id)->count();
        $activeDishes    = CustomDish::where('created_by', $authUser->id)->where('status', 1)->count();
        $inactiveDishes  = CustomDish::where('created_by', $authUser->id)->where('status', 0)->count();
        $dishTypes       = DishType::where('created_by', $authUser->id)->orderBy('order', 'ASC')->orderBy('name', 'ASC')->get(['id', 'name']);

        // View Data
        $this->viewData['breadcrumbFilter'] = $breadcrumb;
        $this->viewData['breadcrumbButton'] = $breadcrumbButton;
        $this->viewData['authUser']         = $authUser;
        $this->viewData['totalDishes']      = $totalDishes;
        $this->viewData['activeDishes']     = $activeDishes;
        $this->viewData['inactiveDishes']   = $inactiveDishes;
        $this->viewData['dishTypes']        = $dishTypes;
        
        return view('nutrition-panel.custom-dishes.index')->with($this->viewData);
    }

    /**
     * Get Custom Dishes list.
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function getCustomDishes(Request $request)
    {
        $authUser = auth()->user();

        // Safe DataTables parameters
        $draw        = (int) $request->get('draw', 1);
        $start       = max(0, (int) $request->get('start', 0));
        $limit       = max(1, min(200, (int) $request->get('length', 20)));
        $orderInput  = $request->get('order');
        $sort        = (is_array($orderInput) && isset($orderInput[0])) ? $orderInput[0] : [];
        $searchInput = $request->get('search');
        $search      = (is_array($searchInput) && isset($searchInput['value'])) ? trim((string) $searchInput['value']) : '';

        // Filter Parameters
        $filter = [
            'status'       => $request->get('status', 'all'),
            'dish_type_id' => $request->get('dish_type_id', 'all'),
        ];

        // Counts
        $recordsTotal    = CustomDish::where('created_by', $authUser->id)->count();
        $activeCount     = CustomDish::where('created_by', $authUser->id)->where('status', 1)->count();
        $inactiveCount   = CustomDish::where('created_by', $authUser->id)->where('status', 0)->count();
        $recordsFiltered = CustomDish::getCustomDishes(null, 0, $search, $filter, $sort);
        $records         = CustomDish::getCustomDishes($limit, $start, $search, $filter, $sort);

        $imageBaseUrl = env('AWS_CloudFront_URL') ? rtrim(env('AWS_CloudFront_URL'), '/') . '/' : '';
        $dishImagePath = ltrim((string) config('constants.custom-dishes.image_path'), '/');

        $arr_data = [];

        foreach ($records as $value) {
            $dishTypeName = optional($value->dish_type)->name;
            $dishTypeHtml = !empty($dishTypeName)
                ? '<span class="badge-dish-category">' . e($dishTypeName) . '</span>'
                : '<span class="text-muted">Uncategorized</span>';

            $initials = !empty($value->name) ? strtoupper(substr(trim($value->name), 0, 2)) : 'CD';
            if (!empty($value->image) && !empty($imageBaseUrl)) {
                $imgUrl = $imageBaseUrl . $dishImagePath . ltrim(str_replace(' ', '%20', $value->image), '/');
                $thumbHtml = '<img src="' . e($imgUrl) . '" alt="' . e($value->name) . '" class="dish-thumb" onerror="this.style.display=\'none\';this.nextElementSibling.style.display=\'flex\';">'
                    . '<span class="dish-thumb-fallback" style="display:none;">' . e($initials) . '</span>';
            } else {
                $thumbHtml = '<span class="dish-thumb-fallback">' . e($initials) . '</span>';
            }

            $nameHtml = '<div class="dish-name-cell">' . $thumbHtml . '<span class="dish-row-name">' . e($value->name ?: 'N/A') . '</span></div>';

            if (!empty($value->description)) {
                $descUrl = route('nutritionPanel.custom-dishes.viewDescription', ['id' => ev($value->id)]);
                $description = '<button type="button" data-url="' . e($descUrl) . '" class="btn-view-desc view-description" title="View Description"><i class="fa fa-eye"></i> <span>View</span></button>';
            } else {
                $description = '<span class="text-muted small">No description</span>';
            }

            $orderVal = (int) ($value->order ?? 0);
            $order = '<input type="number" min="0" max="9999" class="form-control text-center numeric custom-dish-order-input" id="custom_dish_order_' . (int) $value->id . '" data-id="' . (int) $value->id . '" name="order" value="' . $orderVal . '" autocomplete="off" />';

            if ((int) $value->status === 1) {
                $status = '<span class="badge-status-active"><span class="status-dot-active"></span> Active</span>';
            } else {
                $status = '<span class="badge-status-inactive"><span class="status-dot-inactive"></span> Inactive</span>';
            }

            $editUrl = route('nutritionPanel.custom-dishes.edit', ['id' => ev($value->id)]);
            $action = '<div class="dish-row-actions">'
                . '<a href="' . e($editUrl) . '" class="btn-dish-edit" title="Edit dish"><i class="fa fa-pencil"></i> <span>Edit</span></a>'
                . '<button type="button" class="btn-dish-toggle single-status-toggle" data-id="' . (int) $value->id . '" title="' . ((int) $value->status === 1 ? 'Deactivate dish' : 'Activate dish') . '"><i class="fa ' . ((int) $value->status === 1 ? 'fa-eye-slash' : 'fa-eye') . '"></i></button>'
                . '<button type="button" class="btn-dish-delete single-delete" data-id="' . (int) $value->id . '" title="Delete dish"><i class="fa fa-trash-o"></i></button>'
                . '</div>';

            $arr_data[] = [
                'id'          => (int) $value->id,
                'dish_type'   => $dishTypeHtml,
                'name'        => $nameHtml,
                'description' => $description,
                'order'       => $order,
                'status'      => $status,
                'action'      => $action,
            ];
        }

        return response()->json([
            'draw'                 => $draw,
            'iTotalRecords'        => $recordsTotal,
            'iTotalDisplayRecords' => $recordsFiltered,
            'aaData'               => $arr_data,
            'stats'                => [
                'total'    => $recordsTotal,
                'active'   => $activeCount,
                'inactive' => $inactiveCount,
            ],
        ]);
    }

    /**
        * View create Custom Dishes.
        *
        * @return \Illuminate\View\View|\Illuminate\Contracts\View\Factory
        *
        * @author Sandeep
        * @created 20 Jan 2023
    */
    public function create()
    {
        // Get user
        $authUser = auth()->user();
        //----------

        // Adding breadcrumb array
        $breadcrumb = [
            __('language.dashboard') => route('nutritionPanel.dashboard'),
            'Custom Dishes' => route('nutritionPanel.custom-dishes.index'),
            __('language.create') => '',
        ];

        $dishTypes = DishType::where('status',1)->where('created_by', $authUser['id'])->orderBy('id', 'DESC')->get();

        // View Data
        $this->viewData['breadcrumb'] = $breadcrumb;
        $this->viewData['dishTypes']  = $dishTypes;

        return view('nutrition-panel.custom-dishes.create')->with($this->viewData);
    }

    /**
     * Store Custom Dishes.
     *
     * @return mixed
     *
     * @author Sandeep
     * @created 24 Jan 2023
     */
    public function store(Request $request)
    {
        $authUser = auth()->user();

        $request->validate([
            'name'         => 'required|string|max:191',
            'dish_type_id' => 'required|integer',
            'order'        => 'nullable|integer|min:0|max:9999',
            'image'        => 'nullable|image|mimes:jpeg,png,jpg,gif,webp|max:5120',
        ]);

        $customDish = null;

        DB::beginTransaction();
        try {
            $data = [
                'name'         => trim($request->input('name')),
                'dish_type_id' => (int) $request->input('dish_type_id'),
                'description'  => $request->input('description'),
                'order'        => (int) $request->input('order', 0),
                'status'       => $request->has('status') ? (int) $request->input('status') : 1,
                'created_by'   => $authUser->id,
                'created_at'   => Carbon::now()->toDateTimeString(),
                'updated_at'   => Carbon::now()->toDateTimeString(),
            ];

            if ($request->hasFile('image')) {
                $image = $this->uploadImage($request->file('image'), config('constants.custom-dishes.image_path'), null, 'custom-dishes-');
                if (!empty($image['_status'])) {
                    $data['image'] = $image['_data'];
                }
            }

            $customDish = CustomDish::create($data);

            DB::commit();
        } catch (\Exception $e) {
            $customDish = null;
            \Log::error('CustomDish create Error: ' . $e->getMessage());
            DB::rollback();
        }

        if (!is_null($customDish)) {
            $notification = [
                '_status'  => true,
                '_message' => __('messages.record_created', ['record' => 'Custom Dish']),
                '_type'    => 'success',
            ];

            return redirect()->route('nutritionPanel.custom-dishes.index')->with(['notification' => $notification]);
        }

        $notification = [
            '_status'  => false,
            '_message' => __('messages.record_creation_failed', ['record' => 'Custom Dish']),
            '_type'    => 'error',
        ];

        return redirect()->route('nutritionPanel.custom-dishes.create')->withInput()->with(['notification' => $notification]);
    }

    /**
     * Edit Custom Dishes.
     *
     * @return \Illuminate\View\View|\Illuminate\Contracts\View\Factory|\Illuminate\Http\RedirectResponse
     */
    public function edit(Request $request, $id)
    {
        $authUser = auth()->user();

        $customDish = CustomDish::where('id', dv($id))
            ->where('created_by', $authUser->id)
            ->first();

        if (!$customDish) {
            $notification = [
                '_status'  => false,
                '_message' => __('messages.record_not_found', ['record' => 'Custom Dish']),
                '_type'    => 'error',
            ];

            return redirect()->route('nutritionPanel.custom-dishes.index')->with(['notification' => $notification]);
        }

        $breadcrumb = [
            __('language.dashboard') => route('nutritionPanel.dashboard'),
            'Custom Dishes' => route('nutritionPanel.custom-dishes.index'),
            __('language.edit') => '',
        ];

        $dishTypes = DishType::where('status', 1)->where('created_by', $authUser->id)->orderBy('id', 'DESC')->get();
        
        $this->viewData['breadcrumb'] = $breadcrumb;
        $this->viewData['customDish'] = $customDish;
        $this->viewData['dishTypes']  = $dishTypes;

        return view('nutrition-panel.custom-dishes.edit')->with($this->viewData);
    }

    /**
     * Update Custom Dish.
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    public function update(Request $request, $id)
    {
        $authUser = auth()->user();

        $request->validate([
            'name'         => 'required|string|max:191',
            'dish_type_id' => 'required|integer',
            'order'        => 'nullable|integer|min:0|max:9999',
            'image'        => 'nullable|image|mimes:jpeg,png,jpg,gif,webp|max:5120',
        ]);

        $customDishUpdate = false;

        DB::beginTransaction();
        try {
            $customDish = CustomDish::where('id', dv($id))
                ->where('created_by', $authUser->id)
                ->first();

            if (!$customDish) {
                DB::rollback();
                $notification = [
                    '_status'  => false,
                    '_message' => __('messages.record_not_found', ['record' => 'Custom Dish']),
                    '_type'    => 'error',
                ];

                return redirect()->route('nutritionPanel.custom-dishes.index')->with(['notification' => $notification]);
            }

            $data = [
                'name'         => trim($request->input('name')),
                'dish_type_id' => (int) $request->input('dish_type_id'),
                'description'  => $request->input('description'),
                'order'        => (int) $request->input('order', 0),
                'updated_at'   => Carbon::now()->toDateTimeString(),
            ];

            if ($request->has('status')) {
                $data['status'] = (int) $request->input('status');
            }

            if ($request->hasFile('image')) {
                if (!is_null($customDish->image)) {
                    delete_image(config('constants.custom-dishes.image_path'), $customDish->image);
                }

                $image = $this->uploadImage($request->file('image'), config('constants.custom-dishes.image_path'), null, 'custom-dishes-');
                if (!empty($image['_status'])) {
                    $data['image'] = $image['_data'];
                }
            }

            $customDish->fill($data);
            $customDishUpdate = $customDish->save();

            DB::commit();
        } catch (\Exception $e) {
            $customDishUpdate = false;
            \Log::error('CustomDish update Error: ' . $e->getMessage());
            DB::rollback();
        }

        if ($customDishUpdate) {
            $notification = [
                '_status'  => true,
                '_message' => __('messages.records_updated', ['record' => 'Custom Dish']),
                '_type'    => 'success',
            ];

            return redirect()->route('nutritionPanel.custom-dishes.index')->with(['notification' => $notification]);
        }

        $notification = [
            '_status'  => false,
            '_message' => __('messages.records_updation_failed', ['record' => 'Custom Dish']),
            '_type'    => 'error',
        ];

        return redirect()->route('nutritionPanel.custom-dishes.edit', ['id' => $id])->withInput()->with(['notification' => $notification]);
    }

    /**
     * Change status (ownership-scoped, parameterized).
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function changeStatus(Request $request)
    {
        $authUser = auth()->user();
        $ids = array_values(array_filter(array_map('intval', (array) $request->input('ids', []))));

        if (empty($ids)) {
            return response()->json([
                '_status'  => false,
                '_message' => 'Please select at least one dish.',
                '_type'    => 'warning',
            ], 200);
        }

        $records = CustomDish::where('created_by', $authUser->id)
            ->whereIn('id', $ids)
            ->get();

        if ($records->isEmpty()) {
            return response()->json([
                '_status'  => false,
                '_message' => __('messages.status_change_failed'),
                '_type'    => 'error',
            ], 200);
        }

        DB::beginTransaction();
        try {
            foreach ($records as $record) {
                $record->status = ((int) $record->status === 1) ? 0 : 1;
                $record->save();
            }
            DB::commit();

            return response()->json([
                '_status'  => true,
                '_message' => __('messages.status_changed'),
                '_type'    => 'success',
            ], 200);
        } catch (\Exception $e) {
            DB::rollBack();
            \Log::error('CustomDish changeStatus Error: ' . $e->getMessage());

            return response()->json([
                '_status'  => false,
                '_message' => __('messages.status_change_failed'),
                '_type'    => 'error',
            ], 200);
        }
    }

    /**
     * Destroy (soft delete, ownership-scoped).
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function destroy(Request $request)
    {
        $authUser = auth()->user();
        $ids = array_values(array_filter(array_map('intval', (array) $request->input('ids', []))));

        if (empty($ids)) {
            return response()->json([
                '_status'  => false,
                '_message' => 'Please select at least one dish.',
                '_type'    => 'warning',
            ], 200);
        }

        $deleted = CustomDish::where('created_by', $authUser->id)
            ->whereIn('id', $ids)
            ->delete();

        if ($deleted) {
            $response = [
                '_status'  => true,
                '_message' => __('messages.record_deleted', ['record' => 'Custom Dish']),
                '_type'    => 'success',
            ];
        } else {
            $response = [
                '_status'  => false,
                '_message' => __('messages.record_failed', ['record' => 'Custom Dish']),
                '_type'    => 'error',
            ];
        }

        return response()->json($response, 200);
    }

    /**
     * Update Order (ownership-scoped, null-safe).
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function updateOrder(Request $request)
    {
        $authUser = auth()->user();
        $items = (array) $request->input('ids', []);

        if (empty($items)) {
            return response()->json([
                '_status'  => false,
                '_message' => 'No dishes found to update order.',
                '_type'    => 'warning',
            ], 200);
        }

        $updatedCount = 0;
        DB::beginTransaction();
        try {
            foreach ($items as $value) {
                if (!is_array($value) || count($value) < 2) {
                    continue;
                }
                $id = (int) $value[0];
                $order = max(0, (int) $value[1]);

                $updated = CustomDish::where('id', $id)
                    ->where('created_by', $authUser->id)
                    ->update(['order' => $order]);

                if ($updated) {
                    $updatedCount++;
                }
            }
            DB::commit();

            return response()->json([
                '_status'  => true,
                '_message' => 'Order changed successfully.',
                '_type'    => 'success',
                'updated'  => $updatedCount,
            ], 200);
        } catch (\Exception $e) {
            DB::rollBack();
            \Log::error('CustomDish updateOrder Error: ' . $e->getMessage());

            return response()->json([
                '_status'  => false,
                '_message' => 'Unable to update order. Please try again.',
                '_type'    => 'error',
            ], 200);
        }
    }

    /**
     * View Description (ownership-scoped).
     *
     * @return \Illuminate\View\View|\Illuminate\Http\Response
     */
    public function viewDescription($id)
    {
        $authUser = auth()->user();

        $customDish = CustomDish::where('id', dv($id))
            ->where('created_by', $authUser->id)
            ->first();

        $this->viewData['customDish'] = $customDish;

        return view('nutrition-panel.custom-dishes.view-description')->with($this->viewData);
    }

}
