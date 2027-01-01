<?php

namespace App\Http\Controllers\NutritionPanel;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Carbon\Carbon;
use DataTables;
use App\Models\DishType;
use App\Http\Traits\UploadImage;
use Storage;
use Cviebrock\EloquentSluggable\Services\SlugService;

class DishTypeController extends Controller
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
     * View Dish Types list.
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
            'Dish Types' => '',
        ];

        // Breadcrumb Button
        $breadcrumbButton = [];
        // Add Button
      
        $breadcrumbButton[] = [
            'btn_class' => 'btn btn-primary mt-2 rounded-circle',
            'btn_link' => route('nutritionPanel.dish-types.create'),
            'btn_icon' => 'plus',
            'btn_text' => __('language.add_button'),
            'attributes' => []
        ];

        // Statistics
        $totalDishTypes = DishType::where('created_by', $authUser->id)->count();
        $publishedDishTypes = DishType::where('created_by', $authUser->id)->where('status', 1)->count();
        $hiddenDishTypes = DishType::where('created_by', $authUser->id)->where('status', 0)->count();

        // View Data
        $this->viewData['breadcrumbFilter'] = $breadcrumb;
        $this->viewData['breadcrumbButton'] = $breadcrumbButton;
        $this->viewData['authUser'] = $authUser;
        $this->viewData['totalDishTypes'] = $totalDishTypes;
        $this->viewData['publishedDishTypes'] = $publishedDishTypes;
        $this->viewData['hiddenDishTypes'] = $hiddenDishTypes;
        
        return view('nutrition-panel.dish-types.index')->with($this->viewData);
    }

    /**
     * Get Dish Types list.
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function getDishTypes(Request $request)
    {
        $authUser = auth()->user();

        // Safe DataTables parameters
        $draw   = (int) $request->get('draw', 1);
        $start  = max(0, (int) $request->get('start', 0));
        $limit  = max(1, min(200, (int) $request->get('length', 20)));
        $orderInput = $request->get('order');
        $sort   = (is_array($orderInput) && isset($orderInput[0])) ? $orderInput[0] : [];
        $searchInput = $request->get('search');
        $search = (is_array($searchInput) && isset($searchInput['value'])) ? trim((string) $searchInput['value']) : '';

        // Filter Parameters
        $filter = [
            'status' => $request->get('status', 'all'),
        ];

        // Total (unfiltered) & filtered counts for DataTables
        $recordsTotal    = DishType::where('created_by', $authUser->id)->count();
        $publishedCount  = DishType::where('created_by', $authUser->id)->where('status', 1)->count();
        $hiddenCount     = DishType::where('created_by', $authUser->id)->where('status', 0)->count();
        $recordsFiltered = DishType::getDishTypes(null, 0, $search, $filter, $sort);
        $records         = DishType::getDishTypes($limit, $start, $search, $filter, $sort);

        $arr_data = [];

        foreach ($records as $value) {
            $name = !empty($value->name)
                ? '<span class="dish-row-name">' . e($value->name) . '</span>'
                : '<span class="text-muted">N/A</span>';

            $orderVal = (int) ($value->order ?? 0);
            $order = '<input type="number" min="0" max="9999" class="form-control text-center numeric dish-type-order-input" id="dish_type_order_' . (int) $value->id . '" data-id="' . (int) $value->id . '" name="order" value="' . $orderVal . '" autocomplete="off" />';

            if ((int) $value->status === 1) {
                $visibility = '<span class="badge-app-published"><i class="fa fa-check-circle"></i> Published</span>';
                $status = '<span class="badge-status-active"><span class="status-dot-active"></span> Active</span>';
            } else {
                $visibility = '<span class="badge-app-hidden"><i class="fa fa-eye-slash"></i> Hidden</span>';
                $status = '<span class="badge-status-inactive"><span class="status-dot-inactive"></span> Inactive</span>';
            }

            $editUrl = route('nutritionPanel.dish-types.edit', ['id' => ev($value->id)]);
            $action = '<div class="dish-row-actions">'
                . '<a href="' . e($editUrl) . '" class="btn-dish-edit" title="Edit dish type"><i class="fa fa-pencil"></i> <span>Edit</span></a>'
                . '<button type="button" class="btn-dish-toggle single-status-toggle" data-id="' . (int) $value->id . '" title="' . ((int) $value->status === 1 ? 'Hide from app' : 'Publish to app') . '"><i class="fa ' . ((int) $value->status === 1 ? 'fa-eye-slash' : 'fa-eye') . '"></i></button>'
                . '<button type="button" class="btn-dish-delete single-delete" data-id="' . (int) $value->id . '" title="Delete dish type"><i class="fa fa-trash-o"></i></button>'
                . '</div>';

            $arr_data[] = [
                'id'         => (int) $value->id,
                'name'       => $name,
                'visibility' => $visibility,
                'order'      => $order,
                'status'     => $status,
                'action'     => $action,
            ];
        }

        return response()->json([
            'draw'                 => $draw,
            'iTotalRecords'        => $recordsTotal,
            'iTotalDisplayRecords' => $recordsFiltered,
            'aaData'               => $arr_data,
            'stats'                => [
                'total'     => $recordsTotal,
                'published' => $publishedCount,
                'hidden'    => $hiddenCount,
            ],
        ]);
    }

    /**
        * View create Dish Types.
        *
        * @return \Illuminate\View\View|\Illuminate\Contracts\View\Factory
        *
        * @author Sandeep
        * @created 20 Jan 2023
    */
    public function create()
    {
        // Adding breadcrumb array
        $breadcrumb = [
            __('language.dashboard') => route('nutritionPanel.dashboard'),
            'Dish Types' => route('nutritionPanel.dish-types.index'),
            __('language.create') => '',
        ];

        $dishTypes = DishType::where('status',1)->orderBy('id', 'DESC')->get();

        // View Data
        $this->viewData['breadcrumb'] = $breadcrumb;
        $this->viewData['dishTypes']  = $dishTypes;

        return view('nutrition-panel.dish-types.create')->with($this->viewData);
    }

    /**
     * Store Dish Types.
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
            'name'  => 'required|string|max:191',
            'order' => 'nullable|integer|min:0|max:9999',
        ]);

        $dishType = null;

        DB::beginTransaction();
        try {
            $data = [
                'name'       => trim($request->input('name')),
                'order'      => (int) $request->input('order', 0),
                'status'     => 1,
                'created_by' => $authUser->id,
                'created_at' => Carbon::now()->toDateTimeString(),
                'updated_at' => Carbon::now()->toDateTimeString(),
            ];

            $dishType = DishType::create($data);

            DB::commit();
        } catch (\Exception $e) {
            $dishType = null;
            \Log::error('DishType create Error: ' . $e->getMessage());
            DB::rollback();
        }

        if (!is_null($dishType)) {
            $notification = [
                '_status'  => true,
                '_message' => __('messages.record_created', ['record' => 'Dish Type']),
                '_type'    => 'success',
            ];

            return redirect()->route('nutritionPanel.dish-types.index')->with(['notification' => $notification]);
        }

        $notification = [
            '_status'  => false,
            '_message' => __('messages.record_creation_failed', ['record' => 'Dish Type']),
            '_type'    => 'error',
        ];

        return redirect()->route('nutritionPanel.dish-types.create')->withInput()->with(['notification' => $notification]);
    }

    /**
     * Edit Dish Types.
     *
     * @return \Illuminate\View\View|\Illuminate\Contracts\View\Factory|\Illuminate\Http\RedirectResponse
     */
    public function edit(Request $request, $id)
    {
        $authUser = auth()->user();
        $dishTypeId = dv($id);

        $dishType = DishType::where('id', $dishTypeId)
            ->where('created_by', $authUser->id)
            ->first();

        if (!$dishType) {
            return redirect()->route('nutritionPanel.dish-types.index')->with([
                'notification' => [
                    '_status'  => false,
                    '_message' => __('messages.record_not_found', ['record' => 'Dish Type']),
                    '_type'    => 'error',
                ],
            ]);
        }

        $breadcrumb = [
            __('language.dashboard') => route('nutritionPanel.dashboard'),
            'Dish Types' => route('nutritionPanel.dish-types.index'),
            __('language.edit') => '',
        ];

        $dishTypes = DishType::where('created_by', $authUser->id)->where('status', 1)->orderBy('id', 'DESC')->get();
        
        $this->viewData['breadcrumb'] = $breadcrumb;
        $this->viewData['dishType'] = $dishType;
        $this->viewData['dishTypes'] = $dishTypes;

        return view('nutrition-panel.dish-types.edit')->with($this->viewData);
    }

    /**
     * Update Dish Type.
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    public function update(Request $request, $id)
    {
        $authUser = auth()->user();
        $dishTypeId = dv($id);

        $request->validate([
            'name'  => 'required|string|max:191',
            'order' => 'nullable|integer|min:0|max:9999',
        ]);

        $dishTypeUpdate = false;

        DB::beginTransaction();
        try {
            $dishType = DishType::where('id', $dishTypeId)
                ->where('created_by', $authUser->id)
                ->first();

            if (!$dishType) {
                DB::rollback();
                return redirect()->route('nutritionPanel.dish-types.index')->with([
                    'notification' => [
                        '_status'  => false,
                        '_message' => __('messages.record_not_found', ['record' => 'Dish Type']),
                        '_type'    => 'error',
                    ],
                ]);
            }

            $dishType->name = trim($request->input('name'));
            $dishType->order = (int) $request->input('order', 0);
            $dishType->updated_at = Carbon::now()->toDateTimeString();
            $dishTypeUpdate = $dishType->save();

            DB::commit();
        } catch (\Exception $e) {
            $dishTypeUpdate = false;
            \Log::error('DishType update Error: ' . $e->getMessage());
            DB::rollback();
        }

        if ($dishTypeUpdate) {
            $notification = [
                '_status'  => true,
                '_message' => __('messages.records_updated', ['record' => 'Dish Type']),
                '_type'    => 'success',
            ];

            return redirect()->route('nutritionPanel.dish-types.index')->with(['notification' => $notification]);
        }

        $notification = [
            '_status'  => false,
            '_message' => __('messages.records_updation_failed', ['record' => 'Dish Type']),
            '_type'    => 'error',
        ];

        // Do NOT double-encrypt $id (it is already encrypted in route param)
        return redirect()->route('nutritionPanel.dish-types.edit', ['id' => $id])->withInput()->with(['notification' => $notification]);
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
                '_message' => 'Please select at least one dish type.',
                '_type'    => 'warning',
            ], 200);
        }

        $records = DishType::where('created_by', $authUser->id)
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
            \Log::error('DishType changeStatus Error: ' . $e->getMessage());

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
                '_message' => 'Please select at least one dish type.',
                '_type'    => 'warning',
            ], 200);
        }

        $deleted = DishType::where('created_by', $authUser->id)
            ->whereIn('id', $ids)
            ->delete();

        if ($deleted) {
            $response = [
                '_status'  => true,
                '_message' => __('messages.record_deleted', ['record' => 'Dish Type']),
                '_type'    => 'success',
            ];
        } else {
            $response = [
                '_status'  => false,
                '_message' => __('messages.record_failed', ['record' => 'Dish Type']),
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
                '_message' => 'No dish types found to update order.',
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

                $updated = DishType::where('id', $id)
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
            \Log::error('DishType updateOrder Error: ' . $e->getMessage());

            return response()->json([
                '_status'  => false,
                '_message' => 'Unable to update order. Please try again.',
                '_type'    => 'error',
            ], 200);
        }
    }

}
