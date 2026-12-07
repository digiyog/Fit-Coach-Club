<?php

namespace App\Http\Controllers\NutritionPanel;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Carbon\Carbon;
use DataTables;
use App\Models\DishType;
use App\Models\Attendance;
use App\Models\User;
use App\Http\Traits\UploadImage;
use Storage;
use Cviebrock\EloquentSluggable\Services\SlugService;

class AttendenceRegisterController extends Controller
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
     * View Attendance Register list.
     *
     * @return \Illuminate\View\View|\Illuminate\Contracts\View\Factory
    */
    public function index(Request $request)
    {
        $authUser = auth()->user();

        $selectedMonth = $request->get('month', date('m'));
        $selectedYear = $request->get('year', date('Y'));
        $selectedAttendanceStatus = $request->get('attendance_status', '');
        $selectedDate = $request->get('date', '');

        // Adding breadcrumb array
        $breadcrumb = [
            __('language.dashboard') => route('nutritionPanel.dashboard'),
            'Attendance Register' => '',
        ];

        // Coaches list for filter
        $coachesList = User::where('created_by', $authUser->id)
            ->whereNotNull('coach_name')
            ->where('coach_name', '!=', '')
            ->groupBy('coach_name')
            ->pluck('coach_name');

        // Initial Stats Calculation for Selected Month & Year
        $stats = $this->calculatePulseStats($selectedMonth, $selectedYear);

        // View Data
        $this->viewData['breadcrumbFilter'] = $breadcrumb;
        $this->viewData['authUser'] = $authUser;
        $this->viewData['coachesList'] = $coachesList;
        $this->viewData['selectedMonth'] = $selectedMonth;
        $this->viewData['selectedYear'] = $selectedYear;
        $this->viewData['selectedAttendanceStatus'] = $selectedAttendanceStatus;
        $this->viewData['selectedDate'] = $selectedDate;
        $this->viewData['stats'] = $stats;
        
        return view('nutrition-panel.attendence-register.index')->with($this->viewData);
    }

    /**
     * Helper to compute attendance pulse stats
     */
    private function calculatePulseStats($month, $year, $coach_name = null)
    {
        $authUser = auth()->user();
        $totalDays = function_exists('cal_days_in_month')
            ? cal_days_in_month(CAL_GREGORIAN, intval($month), intval($year))
            : (int)\Carbon\Carbon::createFromDate($year, $month, 1)->daysInMonth;

        $query = User::where("role_type", 'user')
            ->where("created_by", $authUser->id);

        if (!empty($coach_name)) {
            $query->where('coach_name', $coach_name);
        }

        $allMembers = $query->withCount(['user_attendence as total_present' => function ($q) use ($month, $year) {
            $q->select(\DB::raw('COUNT(DISTINCT COALESCE(date, DATE(created_at)))'))
            ->where('type', 2)->where(function($sub) use ($month, $year) {
                $sub->where(function($sub1) use ($month, $year) {
                    $sub1->whereNotNull('date')->whereMonth('date', $month)->whereYear('date', $year);
                })->orWhere(function($sub2) use ($month, $year) {
                    $sub2->whereNull('date')->whereMonth('created_at', $month)->whereYear('created_at', $year);
                });
            });
        }])->get();

        $totalMembers = $allMembers->count();
        $totalPresent = $allMembers->sum('total_present');
        $maxPossibleDays = $totalMembers * $totalDays;
        $totalAbsent = max(0, $maxPossibleDays - $totalPresent);
        
        $avgRate = $maxPossibleDays > 0 ? round(($totalPresent / $maxPossibleDays) * 100) : 0;
        $presentPct = $maxPossibleDays > 0 ? round(($totalPresent / $maxPossibleDays) * 100) : 0;
        $absentPct = max(0, 100 - $presentPct);

        // Top consistency
        $maxPresent = $allMembers->max('total_present') ?? 0;
        $topMembers = $maxPresent > 0 ? $allMembers->where('total_present', $maxPresent)->pluck('name')->take(2)->implode(' • ') : 'None';

        // Needs attention (0 check-ins)
        $zeroCheckins = $allMembers->where('total_present', 0);
        $needsAttentionCount = $zeroCheckins->count();
        $needsAttentionList = [];

        foreach ($zeroCheckins->take(3) as $idx => $zc) {
            $name = $zc->name ?? 'User';
            $colors = $this->getAvatarColor($name);
            $needsAttentionList[] = [
                'id' => ev($zc->id),
                'name' => $name,
                'initial' => strtoupper(substr(trim($name), 0, 1) ?: 'U'),
                'bg_color' => $colors['bg'],
                'text_color' => $colors['color'],
                'total_days' => $totalDays,
            ];
        }

        $monthName = \Carbon\Carbon::createFromDate($year, $month, 1)->format('F');

        return [
            'month_name' => $monthName,
            'year' => $year,
            'total_days' => $totalDays,
            'total_members' => $totalMembers,
            'total_present' => $totalPresent,
            'total_absent' => $totalAbsent,
            'avg_rate' => $avgRate,
            'present_pct' => $presentPct,
            'absent_pct' => $absentPct,
            'top_consistency_days' => $maxPresent,
            'top_consistency_names' => $topMembers,
            'needs_attention_count' => $needsAttentionCount,
            'needs_attention_list' => $needsAttentionList
        ];
    }

    /**
     * Helper for deterministic avatar color mapping
     */
    private function getAvatarColor($name)
    {
        $firstChar = strtoupper(substr(trim($name ?: 'U'), 0, 1));
        $colorMap = [
            'A' => ['bg' => '#dbeafe', 'color' => '#2563eb'],
            'B' => ['bg' => '#f3e8ff', 'color' => '#9333ea'],
            'C' => ['bg' => '#dcfce7', 'color' => '#16a34a'],
            'D' => ['bg' => '#fce7f3', 'color' => '#db2777'],
            'E' => ['bg' => '#ede9fe', 'color' => '#7c3aed'],
            'F' => ['bg' => '#ffedd5', 'color' => '#ea580c'],
            'G' => ['bg' => '#d1fae5', 'color' => '#059669'],
            'H' => ['bg' => '#dbeafe', 'color' => '#2563eb'],
            'I' => ['bg' => '#fef3c7', 'color' => '#d97706'],
            'J' => ['bg' => '#ffe4e6', 'color' => '#e11d48'],
            'K' => ['bg' => '#ede9fe', 'color' => '#7c3aed'],
            'L' => ['bg' => '#dcfce7', 'color' => '#16a34a'],
            'M' => ['bg' => '#dbeafe', 'color' => '#2563eb'],
            'N' => ['bg' => '#f3e8ff', 'color' => '#9333ea'],
            'O' => ['bg' => '#ffedd5', 'color' => '#ea580c'],
            'P' => ['bg' => '#fef3c7', 'color' => '#d97706'],
            'Q' => ['bg' => '#fce7f3', 'color' => '#db2777'],
            'R' => ['bg' => '#ffedd5', 'color' => '#ea580c'],
            'S' => ['bg' => '#d1fae5', 'color' => '#059669'],
            'T' => ['bg' => '#dbeafe', 'color' => '#2563eb'],
            'U' => ['bg' => '#ffe4e6', 'color' => '#e11d48'],
            'V' => ['bg' => '#dbeafe', 'color' => '#2563eb'],
            'W' => ['bg' => '#ede9fe', 'color' => '#7c3aed'],
            'X' => ['bg' => '#f3e8ff', 'color' => '#9333ea'],
            'Y' => ['bg' => '#dcfce7', 'color' => '#16a34a'],
            'Z' => ['bg' => '#ffedd5', 'color' => '#ea580c'],
        ];
        return $colorMap[$firstChar] ?? ['bg' => '#dbeafe', 'color' => '#2563eb'];
    }

    /**
     * Get Attendance Register list.
     *
     * @return response
    */
    public function getAttendenceRegister(Request $request)
    {
        $authUser = auth()->user();

        // Ajax Post Parameters
        $draw   = $request->get('draw');
        $start  = $request->get('start');
        $limit  = $request->get('length', 20);
        $sort   = $request->get('order')[0] ?? [];
        $search = $request->get('search')['value'] ?? '';
        
        $month = $request->month ?: date('m');
        $year = $request->year ?: date('Y');
        $coachName = $request->coach_name;
        $attendanceStatus = $request->attendance_status;
        $date = $request->date;

        // Filter Parameters
        $filter = array(
            "month" => $month,
            "year" => $year,
            "coach_name" => $coachName,
            "attendance_status" => $attendanceStatus,
            "date" => $date
        );

        $totalDays = function_exists('cal_days_in_month') 
            ? cal_days_in_month(CAL_GREGORIAN, intval($month), intval($year)) 
            : (int)\Carbon\Carbon::createFromDate($year, $month, 1)->daysInMonth;

        $arr_data = array();
        $totalRecords = 0;
        $stats = [];

        try {
            // Getting Attendance Register Records
            $records_count  = Attendance::getAttendenceRegister(null, null, $search, $filter, $sort);
            $records        = Attendance::getAttendenceRegister($limit, $start, $search, $filter, $sort);
            $totalRecords   = $records_count;

            // Stats calculation for the current filter/month
            $stats = $this->calculatePulseStats($month, $year, $coachName);

            if (count($records) > 0)
            {
                $targetDate = !empty($filter['date']) ? $filter['date'] : ($month == date('m') && $year == date('Y') ? date('Y-m-d') : null);

                // Identify users who have multiple attendances on target date / month
                $userIdsWithMultiple = [];
                try {
                    $multiQuery = Attendance::whereIn('user_id', $records->pluck('id'))
                        ->where('type', 2)
                        ->whereNull('deleted_at');

                    if ($targetDate) {
                        $multiQuery->where(function($q) use ($targetDate) {
                            $q->where('date', $targetDate)
                              ->orWhere(function($sub) use ($targetDate) {
                                  $sub->whereNull('date')->whereDate('created_at', $targetDate);
                              });
                        });
                    } else {
                        $multiQuery->where(function($q) use ($month, $year) {
                            $q->where(function($sub1) use ($month, $year) {
                                $sub1->whereNotNull('date')->whereMonth('date', $month)->whereYear('date', $year);
                            })->orWhere(function($sub2) use ($month, $year) {
                                $sub2->whereNull('date')->whereMonth('created_at', $month)->whereYear('created_at', $year);
                            });
                        });
                    }

                    $userIdsWithMultiple = $multiQuery->select('user_id')
                        ->groupBy('user_id', DB::raw('COALESCE(date, DATE(created_at))'))
                        ->havingRaw('COUNT(id) > 1')
                        ->pluck('user_id')
                        ->unique()
                        ->toArray();
                } catch (\Throwable $multiEx) {
                    \Log::warning('Multi attendance check warning: ' . $multiEx->getMessage());
                    $userIdsWithMultiple = [];
                }

                foreach ($records as $key => $value)
                {
                    $name           = !empty($value->name) ? $value->name : 'N/A';
                    $total_days     = $totalDays;
                    $total_present  = !empty($value->total_present) ? intval($value->total_present) : 0;
                    $total_absent   = max(0, $totalDays - $total_present);
                    $ratePct        = $total_days > 0 ? round(($total_present / $total_days) * 100) : 0;
                    $colors = $this->getAvatarColor($name);
                    $initial = strtoupper(substr(trim($name), 0, 1) ?: 'U');
                    $bgColor = $colors['bg'];
                    $textColor = $colors['color'];

                    $profileImageUrl = null;
                    if (!empty($value->profile_image) && \Storage::disk(config('filesystems.default'))->exists(config('constants.users.image_path').$value->profile_image)) {
                        $profileImageUrl = get_image_url(config('constants.users.image_path'), $value->profile_image);
                    } elseif (!empty($value->profile_image) && \Storage::disk(config('filesystems.default'))->exists(config('constants.users.image_path_thumb').$value->profile_image)) {
                        $profileImageUrl = get_image_url(config('constants.users.image_path_thumb'), $value->profile_image);
                    }

                    if ($profileImageUrl) {
                        $avatarInner = '<img src="'.$profileImageUrl.'" class="rounded-circle" style="width: 32px; height: 32px; min-width: 32px; object-fit: cover; border: 1.5px solid #e2e8f0;" alt="'.e($name).'" />';
                    } else {
                        $avatarInner = '<div class="fcc-avatar-circle" style="background-color: ' . $bgColor . '; color: ' . $textColor . ';">' . $initial . '</div>';
                    }

                    // 1. Member column with Avatar
                    $memberCol = '<div class="fcc-member-cell d-flex align-items-center gap-2">' .
                        $avatarInner .
                        '<span class="fcc-member-name">' . e($name) . '</span>' .
                        '</div>';

                    // 2. Attendance with mini progress bar
                    $barWidth = min(100, max(0, $ratePct));
                    $attendanceCol = '<div class="fcc-attendance-cell d-flex align-items-center gap-2">' .
                        '<span class="fcc-attendance-label text-nowrap">' . $total_present . ' of ' . $total_days . ' days</span>' .
                        '<div class="fcc-mini-progress">' .
                        '<div class="fcc-mini-bar" style="width: ' . $barWidth . '%;"></div>' .
                        '</div>' .
                        '</div>';

                    // 3. Present column with green dot
                    $presentCol = '<span class="fcc-stat-dot text-nowrap"><span class="fcc-dot fcc-dot-green"></span> ' . $total_present . '</span>';

                    // 4. Absent column with coral dot
                    $absentCol = '<span class="fcc-stat-dot text-nowrap"><span class="fcc-dot fcc-dot-coral"></span> ' . $total_absent . '</span>';

                    // 5. Rate column
                    $rateCol = '<span class="fcc-rate-text">' . $ratePct . '%</span>';

                    // 6. Follow-up priority badge
                    $hasMulti = in_array($value->id, $userIdsWithMultiple);
                    if ($hasMulti) {
                        $followUpCol = '<span class="fcc-badge" style="background: #fef3c7; color: #b45309; border: 1px solid #fde68a;" title="Multiple check-ins recorded"><i class="fa fa-exclamation-triangle me-1"></i>Multi attendance</span>';
                    } elseif ($total_present === 0) {
                        $followUpCol = '<span class="fcc-badge fcc-badge-danger">No check-ins</span>';
                    } elseif ($ratePct <= 20) {
                        $followUpCol = '<span class="fcc-badge fcc-badge-warning">Low</span>';
                    } elseif ($ratePct <= 50) {
                        $followUpCol = '<span class="fcc-badge fcc-badge-purple">Building</span>';
                    } else {
                        $followUpCol = '<span class="fcc-badge fcc-badge-success">On track</span>';
                    }

                    // 7. Action column
                    $actionUrl = route('nutritionPanel.attendance-register.viewAttendance', [
                        'id' => ev($value->id),
                        'month' => $month,
                        'year' => $year
                    ]);
                    $actionCol = '<a href="javascript:void(0);" data-url="' . $actionUrl . '" class="fcc-btn-view-attendance view-attendence" title="View Attendance">' .
                        '<i class="fa fa-eye me-1"></i> View attendance <i class="fa fa-chevron-right ms-1 fcc-chevron-icon"></i>' .
                        '</a>';

                    // Array Data
                    $arr_data[] = array(
                        "member"            => $memberCol,
                        "attendance"        => $attendanceCol,
                        "total_present"     => $presentCol,
                        "total_absent"      => $absentCol,
                        "rate"              => $rateCol,
                        "follow_up"         => $followUpCol,
                        "action"            => $actionCol,
                        "raw_name"          => $name,
                        "raw_present"       => $total_present,
                        "raw_absent"        => $total_absent,
                        "raw_rate"          => $ratePct,
                    );
                }
            }
        } catch (\Throwable $e) {
            \Log::error('getAttendenceRegister error: ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
        }

        $response = array(
            "draw"                  => intval($draw),
            "recordsTotal"          => $totalRecords,
            "recordsFiltered"       => $totalRecords,
            "iTotalRecords"         => $totalRecords,
            "iTotalDisplayRecords"  => $totalRecords,
            "aaData"                => $arr_data,
            "stats"                 => $stats
        );

        return response()->json($response);
    }

    /**
     * View Attendance Modal.
     *
     * @return response
     */
    public function viewAttendence($id, $month, $year)
    {
        $auth_user = auth()->user();
        $userId = dv($id);
        $user = User::find($userId);

        // Get Attendance
        $attendances = Attendance::where('user_id', $userId)
            ->where(function($q) use ($month, $year) {
                $q->where(function($sub1) use ($month, $year) {
                    $sub1->whereNotNull('date')->whereMonth('date', $month)->whereYear('date', $year);
                })->orWhere(function($sub2) use ($month, $year) {
                    $sub2->whereNull('date')->whereMonth('created_at', $month)->whereYear('created_at', $year);
                });
            })
            ->get()
            ->groupBy(function ($item) {
                return !empty($item->date) ? \Carbon\Carbon::parse($item->date)->format('Y-m-d') : \Carbon\Carbon::parse($item->created_at)->format('Y-m-d');
            });

        // Send view data
        $this->viewData['user']            = $user;
        $this->viewData['attendances']     = $attendances;
        $this->viewData['month']           = $month;
        $this->viewData['year']            = $year;
        $this->viewData['daysInMonth']     = function_exists('cal_days_in_month')
            ? cal_days_in_month(CAL_GREGORIAN, intval($month), intval($year))
            : (int)\Carbon\Carbon::createFromDate($year, $month, 1)->daysInMonth;
        $this->viewData['firstDayOfWeek']  = \Carbon\Carbon::createFromDate($year, $month, 1)->dayOfWeek;

        return view('nutrition-panel.attendence-register.view-attendence')->with($this->viewData);
    }

}
