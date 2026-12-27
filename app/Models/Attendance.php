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
use App\Models\User;
use DB;

class Attendance extends Model
{
    use HasFactory, SoftDeletes , Orderable, Statusable, StatusToggleable;
    
    protected $table = 'attendances';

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

    // Get Attendance Register list records
    public function scopeGetAttendenceRegister($model, $limit = null, $offset = null, $search = null, $filter = array(), $sort = array())
    {
        // Get user
        $authUser = auth()->user();
        if (!$authUser) {
            return !empty($limit) ? collect([]) : 0;
        }

        $month = !empty($filter['month']) ? $filter['month'] : date('m');
        $year = !empty($filter['year']) ? $filter['year'] : date('Y');
        $totalDays = cal_days_in_month(CAL_GREGORIAN, $month, $year);

        $attendenceRegister = User::select('users.id', 'users.name', 'users.coach_name', 'users.profile_image', 'users.status', 'users.created_at')
        ->where("users.role_type", 'user')->where("users.created_by", $authUser->id)->with('user_attendence');

        $attendenceRegister = $attendenceRegister->withCount(['user_attendence as total_absent' => function ($query) use ($month, $year) {
            $query->where('type', 1)->where(function($q) use ($month, $year) {
                $q->where(function($sub1) use ($month, $year) {
                    $sub1->whereNotNull('date')->whereMonth('date', $month)->whereYear('date', $year);
                })->orWhere(function($sub2) use ($month, $year) {
                    $sub2->whereNull('date')->whereMonth('created_at', $month)->whereYear('created_at', $year);
                });
            });
        }]);

        $attendenceRegister = $attendenceRegister->withCount(['user_attendence as total_present' => function ($query) use ($month, $year) {
            $query->select(\DB::raw('COUNT(DISTINCT COALESCE(date, DATE(created_at)))'))
            ->where('type', 2)->where(function($q) use ($month, $year) {
                $q->where(function($sub1) use ($month, $year) {
                    $sub1->whereNotNull('date')->whereMonth('date', $month)->whereYear('date', $year);
                })->orWhere(function($sub2) use ($month, $year) {
                    $sub2->whereNull('date')->whereMonth('created_at', $month)->whereYear('created_at', $year);
                });
            });
        }]);
         
        // Record filter conditions
        $attendenceRegister->where(function ($query) use ($filter) {
            if (!empty($filter) && !empty($filter['name'])) 
            {
                $query->whereRaw('(lower(users.name) LIKE \'%'.trim(strtolower($filter['name'])).'%\')');
            }

            if (!empty($filter) && !empty($filter['coach_name'])) {
                $query->where('users.coach_name', $filter['coach_name']);
            }
        });
        
        // Table list Search conditions
        if (!(empty($search)))
        {
            $search = strtolower(trim($search));
            $attendenceRegister = $attendenceRegister->whereRaw('((lower(users.name) LIKE \'%'.$search.'%\') OR (lower(users.coach_name) LIKE \'%'.$search.'%\'))');
        }

        // Attendance status filter
        if (!empty($filter) && !empty($filter['attendance_status'])) {
            $status = $filter['attendance_status'];
            if (in_array($status, ['multiple', 'multi', 'multi_attendance', 'multiple_attendances'])) {
                $targetDate = !empty($filter['date']) ? $filter['date'] : ($month == date('m') && $year == date('Y') ? date('Y-m-d') : null);

                $attendenceRegister->whereIn('users.id', function($subQuery) use ($targetDate, $month, $year) {
                    $subQuery->select('attendances.user_id')
                        ->from('attendances')
                        ->where('attendances.type', 2)
                        ->whereNull('attendances.deleted_at');

                    if ($targetDate) {
                        $subQuery->where(function($q) use ($targetDate) {
                            $q->where('attendances.date', $targetDate)
                              ->orWhere(function($sub) use ($targetDate) {
                                  $sub->whereNull('attendances.date')->whereDate('attendances.created_at', $targetDate);
                              });
                        });
                    } else {
                        $subQuery->where(function($q) use ($month, $year) {
                            $q->where(function($sub1) use ($month, $year) {
                                $sub1->whereNotNull('attendances.date')
                                     ->whereMonth('attendances.date', $month)
                                     ->whereYear('attendances.date', $year);
                            })->orWhere(function($sub2) use ($month, $year) {
                                $sub2->whereNull('attendances.date')
                                     ->whereMonth('attendances.created_at', $month)
                                     ->whereYear('attendances.created_at', $year);
                            });
                        });
                    }

                    $subQuery->groupBy('attendances.user_id', DB::raw('COALESCE(attendances.date, DATE(attendances.created_at))'))
                        ->havingRaw('COUNT(attendances.id) > 1');
                });
            } elseif ($status === 'no_checkins') {
                $attendenceRegister->having('total_present', '=', 0);
            } elseif ($status === 'low') {
                $maxLow = max(1, floor($totalDays * 0.20));
                $attendenceRegister->having('total_present', '>', 0)->having('total_present', '<=', $maxLow);
            } elseif ($status === 'building') {
                $minBuilding = floor($totalDays * 0.20) + 1;
                $maxBuilding = floor($totalDays * 0.50);
                $attendenceRegister->having('total_present', '>=', $minBuilding)->having('total_present', '<=', $maxBuilding);
            } elseif ($status === 'on_track') {
                $minOnTrack = floor($totalDays * 0.50) + 1;
                $attendenceRegister->having('total_present', '>=', $minOnTrack);
            }
        }
        
        // Table columns sort conditions
        if (!(empty($sort)) && isset($sort['column']))
        {
            $arr_fields = array("name", "total_present", "total_present", "total_absent", "total_present", "total_present", "");
            $colIdx = intval($sort['column']);
            if (isset($arr_fields[$colIdx]) && $arr_fields[$colIdx] != "")
            {
                $attendenceRegister = $attendenceRegister->orderBy($arr_fields[$colIdx], $sort['dir'] ?? 'ASC');
            }
        }
        else
        {
            $attendenceRegister = $attendenceRegister->orderBy('name', 'ASC');
        }

        // Set final limit and records
        if (!empty($limit))
        {
            $attendenceRegister = $attendenceRegister->skip($offset)->take($limit);
            return $attendenceRegister->get();
        }
        else
        {
            return $attendenceRegister->get()->count();
        }
    }

    // Get Shake Intakes list records
    public function scopeGetShakeIntakes($model, $limit = null, $offset = null, $search = null, $filter = array(), $sort = array())
    {
        // Get user
        $authUser = auth()->user();
        if (!$authUser) {
            return !empty($limit) ? collect([]) : 0;
        }

        $shakeIntakes = Attendance::select(
            'attendances.id as attendance_id',
            'users.id',
            'users.name',
            'users.coach_name',
            'users.days',
            'attendances.date',
            'attendances.created_at'
        );

        $shakeIntakes->leftJoin('users', function($join){
            $join->on('attendances.user_id', '=', 'users.id');
        });

        $shakeIntakes->where("users.role_type", 'user')
            ->where('attendances.type', 2)
            ->whereNull('attendances.deleted_at')
            ->whereNull('users.deleted_at')
            ->where(function($q) use ($authUser) {
                $q->where("attendances.franchise_id", $authUser->id)
                  ->orWhere("users.created_by", $authUser->id);
            });

        // Record filter conditions
        $shakeIntakes->where(function ($query) use ($filter) {
            if (!empty($filter) && !empty($filter['name'])) {
                $filterName = trim(strtolower($filter['name']));
                $query->where(function($sub) use ($filterName) {
                    $sub->whereRaw('lower(users.name) LIKE ?', ["%{$filterName}%"])
                        ->orWhereRaw('lower(users.coach_name) LIKE ?', ["%{$filterName}%"]);
                });
            }

            if (!empty($filter) && !empty($filter['date_range'])) {
                $date_range = explode('/', $filter['date_range']);
                if (count($date_range) >= 2) {
                    $start_date = trim($date_range[0]) . ' 00:00:00';
                    $end_date   = trim($date_range[1]) . ' 23:59:59';
                    $query->where(function($q) use ($start_date, $end_date) {
                        $q->whereBetween('attendances.date', [$start_date, $end_date])
                          ->orWhere(function($sub) use ($start_date, $end_date) {
                              $sub->whereNull('attendances.date')
                                  ->whereBetween('attendances.created_at', [$start_date, $end_date]);
                          });
                    });
                }
            } elseif (!empty($filter['month']) && !empty($filter['year'])) {
                $m = $filter['month'];
                $y = $filter['year'];
                $query->where(function($q) use ($m, $y) {
                    $q->where(function($sub1) use ($m, $y) {
                        $sub1->whereNotNull('attendances.date')->whereMonth('attendances.date', $m)->whereYear('attendances.date', $y);
                    })->orWhere(function($sub2) use ($m, $y) {
                        $sub2->whereNull('attendances.date')->whereMonth('attendances.created_at', $m)->whereYear('attendances.created_at', $y);
                    });
                });
            } elseif (!empty($filter['year'])) {
                $y = $filter['year'];
                $query->where(function($q) use ($y) {
                    $q->where(function($sub1) use ($y) {
                        $sub1->whereNotNull('attendances.date')->whereYear('attendances.date', $y);
                    })->orWhere(function($sub2) use ($y) {
                        $sub2->whereNull('attendances.date')->whereYear('attendances.created_at', $y);
                    });
                });
            }
        });
        
        // Table list Search conditions
        if (!empty($search)) {
            $searchStr = trim(strtolower($search));
            $shakeIntakes = $shakeIntakes->where(function($q) use ($searchStr) {
                $q->whereRaw('lower(users.name) LIKE ?', ["%{$searchStr}%"])
                  ->orWhereRaw('lower(users.coach_name) LIKE ?', ["%{$searchStr}%"])
                  ->orWhereRaw('lower(attendances.date) LIKE ?', ["%{$searchStr}%"])
                  ->orWhereRaw('lower(CAST(users.days AS CHAR)) LIKE ?', ["%{$searchStr}%"]);
            });
        }
        
        // Table columns sort conditions
        if (!empty($sort) && isset($sort['column']) && intval($sort['column']) > 0) {
            $arr_fields = array("", "users.name", "users.coach_name", "", "users.days", "attendances.date");
            $colIdx = intval($sort['column']);
            if (isset($arr_fields[$colIdx]) && $arr_fields[$colIdx] != "") {
                $shakeIntakes = $shakeIntakes->orderBy($arr_fields[$colIdx], $sort['dir'] ?? 'DESC');
            }
        } else {
            $shakeIntakes = $shakeIntakes->orderBy(\DB::raw('COALESCE(attendances.date, DATE(attendances.created_at))'), 'DESC')->orderBy('attendances.id', 'DESC');
        }

        // Set final limit and records
        if (!empty($limit)) {
            $shakeIntakes = $shakeIntakes->skip($offset)->take($limit);
            return $shakeIntakes->get();
        } else {
            return $shakeIntakes->get()->count();
        }
    }

    // Get Counsellings list records
    public function scopeGetCounsellings($model, $limit = null, $offset = null, $search = null, $filter = array(), $sort = array())
    {
        // Get user
        $authUser = auth()->user();
        if (!$authUser) {
            return !empty($limit) ? collect([]) : 0;
        }

        $counsellings = Attendance::select(
            'users.id',
            'users.name',
            'users.email',
            'users.mobile_number',
            'users.profile_image',
            'users.coach_name',
            'users.days',
            'users.user_type',
            'users.status',
            'users.due_amount',
            'users.starting_weight',
            'users.current_weight',
            'users.created_at as user_created_at',
            'attendances.id as attendance_id',
            'attendances.weight as attendance_weight',
            'attendances.date',
            'attendances.created_at as attendance_time',
            'meal_types.id as meal_type_id',
            'meal_types.name as meal_type_name',
            DB::raw('(SELECT COUNT(a2.id) FROM attendances AS a2 WHERE a2.user_id = users.id AND a2.type = 2 AND a2.deleted_at IS NULL) as total_attendance'),
            DB::raw('(SELECT a_prev.weight FROM attendances AS a_prev WHERE a_prev.user_id = users.id AND a_prev.type = 2 AND a_prev.deleted_at IS NULL AND a_prev.weight > 0 AND (a_prev.date < attendances.date OR (a_prev.date = attendances.date AND a_prev.id < attendances.id)) ORDER BY a_prev.date DESC, a_prev.id DESC LIMIT 1) as previous_weight')
        );

        $counsellings->leftJoin('users', function($join){
            $join->on('attendances.user_id', '=', 'users.id');
        });

        $counsellings->leftJoin('meal_types', function($join){
            $join->on('users.meal_type_id', '=', 'meal_types.id');
        });

        $counsellings->where("users.role_type", 'user')
            ->where('attendances.type', 2)
            ->where("attendances.franchise_id", $authUser->id);

        // Record filter conditions
        $counsellings->where(function ($query) use ($filter) {
            if (!empty($filter) && !empty($filter['name'])) 
            {
                $nameFilter = trim(strtolower($filter['name']));
                $query->whereRaw('(lower(users.name) LIKE \'%'.$nameFilter.'%\' || lower(users.coach_name) LIKE \'%'.$nameFilter.'%\' || lower(users.days) LIKE \'%'.$nameFilter.'%\' || lower(attendances.date) LIKE \'%'.$nameFilter.'%\' || lower(meal_types.name) LIKE \'%'.$nameFilter.'%\' )');
            }

            if (!empty($filter) && !empty($filter['coach_name'])) {
                $query->where('users.coach_name', $filter['coach_name']);
            }

            if (!empty($filter) && !empty($filter['plan_id'])) {
                $query->where('users.meal_type_id', $filter['plan_id']);
            }

            $tab = $filter['tab'] ?? 'completed';

            if ($tab == 'today') {
                $query->whereDate('attendances.date', '=', date('Y-m-d'));
            } elseif ($tab == 'pending') {
                $query->where(function($q) {
                    $q->where('users.days', '<=', 5)
                      ->orWhere('users.due_amount', '>', 0);
                });
                if (!empty($filter['date'])) {
                    $dateVal = date('Y-m-d', strtotime(str_replace('/', '-', $filter['date'])));
                    $query->whereDate('attendances.date', '<=', $dateVal);
                }
            } else { // 'completed'
                if (!empty($filter['date'])) {
                    $dateVal = date('Y-m-d', strtotime(str_replace('/', '-', $filter['date'])));
                    $query->whereDate('attendances.date', '=', $dateVal);
                } else {
                    $query->whereDate('attendances.date', '=', date('Y-m-d'));
                }
            }
        });
        
        // Table list Search conditions
        if(!(empty($search)))
        {
            $searchStr = trim(strtolower($search));
            $counsellings = $counsellings->whereRaw('(lower(users.name) LIKE \'%'.$searchStr.'%\' || lower(users.coach_name) LIKE \'%'.$searchStr.'%\' || lower(meal_types.name) LIKE \'%'.$searchStr.'%\' || lower(users.mobile_number) LIKE \'%'.$searchStr.'%\' )');
        }
        
        // Table columns sort conditions
        if(!(empty($sort)) && isset($sort['column']) && $sort['column'] > 0)
        {
            $arr_fields = array("", "users.name", "total_attendance", "users.coach_name", "meal_types.name", "users.days", "attendances.weight", "users.due_amount", "meal_types.name", "attendances.created_at", "");
            if(isset($arr_fields[$sort['column']]) && $arr_fields[$sort['column']] != "")
            {
                $counsellings = $counsellings->orderBy($arr_fields[$sort['column']], $sort['dir'] ?? 'ASC');
            }
        }
        else
        {
            $counsellings = $counsellings->orderBy('attendances.created_at', 'DESC');
        }

        // Set final limit and records
        if(!empty($limit))
        {
            $counsellings = $counsellings->skip($offset)->take($limit);
            return $counsellings->get();
        }
        else
        {
            return $counsellings->count();
        }
    }

    // Get Monthly Counsellings list records
    public function scopeGetMonthlyCounsellings($model, $limit = null, $offset = null, $search = null, $filter = array(), $sort = array())
    {
        // Get user
        $authUser = auth()->user();
        if (!$authUser) {
            return !empty($limit) ? collect([]) : 0;
        }

        $prevCarbon = \Carbon\Carbon::now()->subMonth();
        $month = !empty($filter['month']) ? intval($filter['month']) : intval($prevCarbon->format('m'));
        $year  = !empty($filter['year'])  ? intval($filter['year'])  : intval($prevCarbon->format('Y'));
        $tab   = $filter['tab'] ?? 'all_sessions';

        $counsellings = Attendance::select(
            'users.id',
            'users.name',
            'users.email',
            'users.mobile_number',
            'users.profile_image',
            'users.coach_name',
            'users.days',
            'users.user_type',
            'users.status',
            'users.due_amount',
            'users.starting_weight',
            'users.current_weight',
            'users.created_at as user_created_at',
            'attendances.id as attendance_id',
            'attendances.weight as attendance_weight',
            'attendances.date',
            'attendances.created_at as attendance_time',
            'meal_types.id as meal_type_id',
            'meal_types.name as meal_type_name',
            DB::raw('(SELECT COUNT(a2.id) FROM attendances AS a2 WHERE a2.user_id = users.id AND a2.type = 2 AND a2.deleted_at IS NULL) as total_attendance'),
            DB::raw('(SELECT COUNT(a_m.id) FROM attendances AS a_m WHERE a_m.user_id = users.id AND a_m.type = 2 AND a_m.deleted_at IS NULL AND ( (a_m.date IS NOT NULL AND MONTH(a_m.date) = '.$month.' AND YEAR(a_m.date) = '.$year.') OR (a_m.date IS NULL AND MONTH(a_m.created_at) = '.$month.' AND YEAR(a_m.created_at) = '.$year.') )) as month_attendance_count'),
            DB::raw('(SELECT a_prev.weight FROM attendances AS a_prev WHERE a_prev.user_id = users.id AND a_prev.type = 2 AND a_prev.deleted_at IS NULL AND a_prev.weight > 0 AND (a_prev.date < attendances.date OR (a_prev.date = attendances.date AND a_prev.id < attendances.id)) ORDER BY a_prev.date DESC, a_prev.id DESC LIMIT 1) as previous_weight'),
            DB::raw('(SELECT a_first.weight FROM attendances AS a_first WHERE a_first.user_id = users.id AND a_first.type = 2 AND a_first.deleted_at IS NULL AND a_first.weight > 0 AND ( (a_first.date IS NOT NULL AND MONTH(a_first.date) = '.$month.' AND YEAR(a_first.date) = '.$year.') OR (a_first.date IS NULL AND MONTH(a_first.created_at) = '.$month.' AND YEAR(a_first.created_at) = '.$year.') ) ORDER BY a_first.date ASC, a_first.id ASC LIMIT 1) as month_first_weight'),
            DB::raw('(SELECT a_last.weight FROM attendances AS a_last WHERE a_last.user_id = users.id AND a_last.type = 2 AND a_last.deleted_at IS NULL AND a_last.weight > 0 AND ( (a_last.date IS NOT NULL AND MONTH(a_last.date) = '.$month.' AND YEAR(a_last.date) = '.$year.') OR (a_last.date IS NULL AND MONTH(a_last.created_at) = '.$month.' AND YEAR(a_last.created_at) = '.$year.') ) ORDER BY a_last.date DESC, a_last.id DESC LIMIT 1) as month_last_weight')
        );

        $counsellings->leftJoin('users', function($join){
            $join->on('attendances.user_id', '=', 'users.id');
        });

        $counsellings->leftJoin('meal_types', function($join){
            $join->on('users.meal_type_id', '=', 'meal_types.id');
        });

        $counsellings->where("users.role_type", 'user')
            ->where('attendances.type', 2)
            ->where("attendances.franchise_id", $authUser->id);

        // Filter by specified month and year
        $counsellings->where(function($q) use ($month, $year) {
            $q->where(function($sub1) use ($month, $year) {
                $sub1->whereNotNull('attendances.date')->whereMonth('attendances.date', $month)->whereYear('attendances.date', $year);
            })->orWhere(function($sub2) use ($month, $year) {
                $sub2->whereNull('attendances.date')->whereMonth('attendances.created_at', $month)->whereYear('attendances.created_at', $year);
            });
        });

        // Filter conditions
        $counsellings->where(function ($query) use ($filter, $tab) {
            if (!empty($filter['name'])) {
                $nameFilter = trim(strtolower($filter['name']));
                $query->whereRaw('(lower(users.name) LIKE \'%'.$nameFilter.'%\' || lower(users.coach_name) LIKE \'%'.$nameFilter.'%\' || lower(users.days) LIKE \'%'.$nameFilter.'%\' || lower(attendances.date) LIKE \'%'.$nameFilter.'%\' || lower(meal_types.name) LIKE \'%'.$nameFilter.'%\' )');
            }

            if (!empty($filter['coach_name'])) {
                $query->where('users.coach_name', $filter['coach_name']);
            }

            if (!empty($filter['plan_id'])) {
                $query->where('users.meal_type_id', $filter['plan_id']);
            }

            if ($tab == 'pending_dues') {
                $query->where('users.due_amount', '>', 0);
            }
        });

        // Search condition
        if (!empty($search)) {
            $searchStr = trim(strtolower($search));
            $counsellings = $counsellings->whereRaw('(lower(users.name) LIKE \'%'.$searchStr.'%\' || lower(users.coach_name) LIKE \'%'.$searchStr.'%\' || lower(meal_types.name) LIKE \'%'.$searchStr.'%\' || lower(users.mobile_number) LIKE \'%'.$searchStr.'%\' )');
        }

        // Tab grouping / filtering
        if ($tab == 'member_summary' || $tab == 'weight_loss') {
            $counsellings->whereIn('attendances.id', function($sub) use ($authUser, $month, $year) {
                $sub->select(DB::raw('MAX(a_latest.id)'))
                    ->from('attendances as a_latest')
                    ->where('a_latest.franchise_id', $authUser->id)
                    ->where('a_latest.type', 2)
                    ->whereNull('a_latest.deleted_at')
                    ->where(function($q) use ($month, $year) {
                        $q->where(function($sub1) use ($month, $year) {
                            $sub1->whereNotNull('a_latest.date')->whereMonth('a_latest.date', $month)->whereYear('a_latest.date', $year);
                        })->orWhere(function($sub2) use ($month, $year) {
                            $sub2->whereNull('a_latest.date')->whereMonth('a_latest.created_at', $month)->whereYear('a_latest.created_at', $year);
                        });
                    })
                    ->groupBy('a_latest.user_id');
            });

            if ($tab == 'weight_loss') {
                $counsellings->whereRaw('(
                    (SELECT a_first.weight FROM attendances AS a_first WHERE a_first.user_id = users.id AND a_first.type = 2 AND a_first.deleted_at IS NULL AND a_first.weight > 0 AND ( (a_first.date IS NOT NULL AND MONTH(a_first.date) = '.$month.' AND YEAR(a_first.date) = '.$year.') OR (a_first.date IS NULL AND MONTH(a_first.created_at) = '.$month.' AND YEAR(a_first.created_at) = '.$year.') ) ORDER BY a_first.date ASC, a_first.id ASC LIMIT 1) > 
                    (SELECT a_last.weight FROM attendances AS a_last WHERE a_last.user_id = users.id AND a_last.type = 2 AND a_last.deleted_at IS NULL AND a_last.weight > 0 AND ( (a_last.date IS NOT NULL AND MONTH(a_last.date) = '.$month.' AND YEAR(a_last.date) = '.$year.') OR (a_last.date IS NULL AND MONTH(a_last.created_at) = '.$month.' AND YEAR(a_last.created_at) = '.$year.') ) ORDER BY a_last.date DESC, a_last.id DESC LIMIT 1)
                )');
            }
        }

        // Sorting
        if (!empty($sort) && isset($sort['column']) && $sort['column'] > 0) {
            $arr_fields = array("", "users.name", "month_attendance_count", "total_attendance", "users.coach_name", "meal_types.name", "users.days", "attendances.weight", "users.due_amount", "attendances.date", "");
            if (isset($arr_fields[$sort['column']]) && $arr_fields[$sort['column']] != "") {
                $counsellings = $counsellings->orderBy($arr_fields[$sort['column']], $sort['dir'] ?? 'ASC');
            }
        } else {
            $counsellings = $counsellings->orderBy('attendances.date', 'DESC')->orderBy('attendances.created_at', 'DESC');
        }

        if (!empty($limit)) {
            $counsellings = $counsellings->skip($offset)->take($limit);
            return $counsellings->get();
        } else {
            return $counsellings->count();
        }
    }

    // Get Weights list records
    public function scopeGetViewWeights($model, $limit = null, $offset = null, $search = null, $filter = array(), $sort = array())
    {
        // Get user
        $authUser = auth()->user();
        if (!$authUser) {
            return !empty($limit) ? collect([]) : 0;
        }

        $viewWeights = Attendance::select('attendances.id', 'users.id as user_id', 'users.name', 'attendances.weight', 'attendances.weight_image', 'attendances.date', 'attendances.created_at');

        $viewWeights->leftJoin('users', function($join){
            $join->on('attendances.user_id', '=', 'users.id');
        });

        $viewWeights->where("users.role_type", 'user')
            ->where('attendances.type', 2)
            ->where('attendances.user_id', $filter['user_id'] ?? 0)
            ->where("attendances.franchise_id", $authUser->id);
         
        // Record filter conditions
        $viewWeights->where(function ($query) use ($filter) {
            if (!empty($filter) && !empty($filter['date_range'])) {
                $date_range = explode('/', $filter['date_range']);
                if (count($date_range) === 2) {
                    $start_date = trim($date_range[0]) . ' 00:00:00';
                    $end_date = trim($date_range[1]) . ' 23:59:59';
                    $query->whereDate('attendances.date', '>=', $start_date);
                    $query->whereDate('attendances.date', '<=', $end_date);
                }
            }
        });
        
        // Table list Search conditions
        if(!(empty($search)))
        {
            $searchStr = trim(strtolower($search));
            $viewWeights = $viewWeights->whereRaw('(lower(attendances.weight) LIKE \'%'.$searchStr.'%\' || lower(attendances.date) LIKE \'%'.$searchStr.'%\' )');
        }
        
        // Table columns sort conditions
        if(!(empty($sort)) && isset($sort['column']) && $sort['column'] > 0)
        {
            $arr_fields = array("", "attendances.id", "attendances.date", "attendances.weight", "", "");
            if(isset($arr_fields[$sort['column']]) && $arr_fields[$sort['column']] != "")
            {
                $viewWeights = $viewWeights->orderBy($arr_fields[$sort['column']], $sort['dir'] ?? 'DESC');
            }
        }
        else
        {
            $viewWeights = $viewWeights->orderBy('attendances.date', 'DESC')->orderBy('attendances.id', 'DESC');
        }

        // Set final limit and records
        if(!empty($limit))
        {
            $viewWeights = $viewWeights->skip($offset)->take($limit);
            return $viewWeights->get();
        }
        else
        {
            return $viewWeights->count();
        }
    }

    // Get Attendence list records
    public function scopeGetAttendences($model, $limit = null, $offset = null, $search = null, $filter = array(), $sort = array())
    {
        // Get user
        $authUser = auth()->user();
        //----------

        // p($filter);

        $attendences = Attendance::select('id','weight', 'attendances.date');
        $attendences->where('type', 2)->where("user_id", $filter['user_id']);
        
        // Table columns sort conditions
        if(!(empty($sort)) && $sort['column'] > 0)
        {
            $arr_fields = array("", 'weight', "date", "", "");
            for($field = 0; $field < count($arr_fields); $field++)
            {
                if($sort['column'] == $field && $arr_fields[$field] != "")
                {
                    $attendences = $attendences->orderBy($arr_fields[$field], $sort['dir']);
                }
            }
        } else {
            $attendences = $attendences->orderBy('date', 'DESC')->orderBy('id', 'DESC');
        }

        // Set final limit and records
        if(!empty($limit))
        {
            $attendences = $attendences->skip($offset)->take($limit);
            return $attendences->get();
        }
        else
        {
            return $attendences->get()->count();
        }
    }

    public function users()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}


