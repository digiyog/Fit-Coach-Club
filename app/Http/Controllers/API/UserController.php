<?php
   
namespace App\Http\Controllers\API;
   
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use App\Http\Traits\UploadImage;
use App\Http\Traits\UploadFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Auth;

use App\Models\User;
use App\Models\Attendance;
use App\Models\ActivityLog;
use App\Models\BodyCheckup;
use App\Models\Coach;
use App\Models\Notification;
use Illuminate\Support\Facades\Schema;
use Kreait\Laravel\Firebase\Facades\Firebase;
use \Kreait\Firebase\Messaging;
use Kreait\Firebase\Factory;
use Kreait\Firebase\Messaging\CloudMessage;
use Kreait\Firebase\Messaging\MulticastSendReport;


class UserController extends Controller
{
    use UploadImage, UploadFile;

    /**
     * Create an controller instance.
     */
    public function __construct()
    {
        $this->middleware('auth:sanctum')->except(['testNotification']);
    }

    /**
     * View Profile.
     *
     * @return \Illuminate\Http\Response|\Illuminate\Contracts\Routing\ResponseFactory
    */
    public function viewProfile(Request $request)
    {
        $responseCode = 200;
        $errorMessage = null;
        $userProfile  = null;
        $user = auth()->user();
        $weight = 0;
        $weight_image = 0;
        $weight_goal = 0;

        DB::beginTransaction();
        try {

            $franchiseInfo = User::where('id', $user->created_by)->first();

            $today  = Carbon::today()->toDateString();
            $todayAttendances = Attendance::where('user_id', $user['id'])
                ->where('type', 2)
                ->whereDate('date', $today)
                ->whereNull('deleted_at')
                ->get();

            foreach ($todayAttendances as $att) {
                if (!empty($att->weight) && (float)$att->weight > 0) {
                    $weight = 1;
                }
                if (!empty($att->weight_image)) {
                    $weight_image = 1;
                }
                if (!empty($att->weight_goal)) {
                    $weight_goal = 1;
                }
            }

            if(!empty($request['user_id'])){
                $userId = $request['user_id'];
            } else {
                $userId = $user->id;
            }

            if(!empty($request['user_id'])){
                $userProfile = userInfo($request['user_id']);
            } else {
                $userProfile = userInfo($user->id);
            }

            DB::commit();
        } catch (\Exception $e) {
            $userProfile = null;
            $errorMessage = $e->getMessage();
            \Log::error('User profile Error: ' . $e->getMessage());
            DB::rollBack();
        }

        // Set response
        if (!is_null($userProfile)) {
            $bucket_base_url = env('AWS_CloudFront_URL') ? rtrim(env('AWS_CloudFront_URL'), '/') . '/' : '';
            $image_base_url = $bucket_base_url ?: (rtrim(config('app.url'), '/') . '/');
            $qrCode = ($franchiseInfo && !empty($franchiseInfo['qr_code']))
                ? $bucket_base_url . ltrim(config('constants.users.image_path'), '/') . ltrim($franchiseInfo['qr_code'], '/')
                : '';

            $coachPhoto = null;
            $coachPhone = null;

            if (!empty($userProfile->coach_name)) {
                $coachNameTrimmed = trim($userProfile->coach_name);
                $coachNameNormalized = strtolower($coachNameTrimmed);
                $profileFranchiseId = ((int) $userProfile->id === (int) $user->id)
                    ? $user->created_by
                    : User::where('id', $userProfile->id)->value('created_by');
                $profileFranchise = ((int) $userProfile->id === (int) $user->id)
                    ? $franchiseInfo
                    : (!empty($profileFranchiseId) ? User::where('id', $profileFranchiseId)->first() : null);

                $coach = null;
                if (Schema::hasTable('coaches')) {
                    if (!empty($profileFranchiseId)) {
                        // 1. Exact (case/space-insensitive) match in member's franchise, preferring populated rows
                        $coach = Coach::where('franchise_id', $profileFranchiseId)
                            ->whereRaw('LOWER(TRIM(name)) = ?', [$coachNameNormalized])
                            ->orderByRaw("CASE WHEN (profile_image IS NOT NULL AND profile_image != '') OR (mobile_number IS NOT NULL AND mobile_number != '') THEN 0 ELSE 1 END")
                            ->orderByDesc('id')
                            ->first();

                        // 2. Partial match inside same franchise (e.g. "Daksha" -> "Daksha Sankhla") if exact missing or empty
                        if (!$coach || (empty($coach->profile_image) && empty($coach->mobile_number))) {
                            $partialCoach = Coach::where('franchise_id', $profileFranchiseId)
                                ->whereRaw('LOWER(name) LIKE ?', ['%' . $coachNameNormalized . '%'])
                                ->where(function ($query) {
                                    $query->where(function ($q) {
                                        $q->whereNotNull('profile_image')->where('profile_image', '!=', '');
                                    })->orWhere(function ($q) {
                                        $q->whereNotNull('mobile_number')->where('mobile_number', '!=', '');
                                    });
                                })
                                ->orderByDesc('id')
                                ->first();

                            if ($partialCoach) {
                                $coach = $partialCoach;
                            }
                        }
                    }

                    // 3. Fallback across franchises for exact match with data
                    if (!$coach || (empty($coach->profile_image) && empty($coach->mobile_number))) {
                        $fallbackCoach = Coach::whereRaw('LOWER(TRIM(name)) = ?', [$coachNameNormalized])
                            ->where(function ($query) {
                                $query->where(function ($q) {
                                    $q->whereNotNull('profile_image')->where('profile_image', '!=', '');
                                })->orWhere(function ($q) {
                                    $q->whereNotNull('mobile_number')->where('mobile_number', '!=', '');
                                });
                            })
                            ->orderByDesc('id')
                            ->first();

                        if ($fallbackCoach) {
                            $coach = $fallbackCoach;
                        } elseif (!$coach) {
                            $coach = Coach::whereRaw('LOWER(TRIM(name)) = ?', [$coachNameNormalized])
                                ->orderByDesc('id')
                                ->first();
                        }
                    }
                }

                $buildUserImageUrl = function ($rawImage) use ($image_base_url) {
                    $rawImage = trim((string) $rawImage);
                    if ($rawImage === '') {
                        return null;
                    }
                    if (preg_match('/^https?:\/\//i', $rawImage)) {
                        return $rawImage;
                    }
                    return $image_base_url
                        . ltrim(config('constants.users.image_path'), '/')
                        . ltrim(str_replace(' ', '%20', $rawImage), '/');
                };

                if ($coach) {
                    $coachPhone = !empty($coach->mobile_number) ? trim($coach->mobile_number) : null;
                    $coachPhoto = $buildUserImageUrl($coach->profile_image ?? null);
                }

                // 4. Fallback to franchise owner (`users` table) ONLY when their name matches coach_name
                //    (e.g. coach_name = "Daksha" and franchise name = "Nutrihut By Daksha")
                if ($profileFranchise && (empty($coachPhoto) || empty($coachPhone))) {
                    $franchiseNameNormalized = strtolower(trim((string) ($profileFranchise->name ?? '')));
                    if ($franchiseNameNormalized !== '' && strpos($franchiseNameNormalized, $coachNameNormalized) !== false) {
                        if (empty($coachPhone) && !empty($profileFranchise->mobile_number)) {
                            $coachPhone = trim($profileFranchise->mobile_number);
                        }
                        if (empty($coachPhoto) && !empty($profileFranchise->profile_image)) {
                            $coachPhoto = $buildUserImageUrl($profileFranchise->profile_image);
                        }
                    }
                }
            }

            $monthlyActivitiesCount = 0;
            if (Schema::hasTable('activity_logs')) {
                $monthStart = Carbon::now()->startOfMonth()->startOfDay();
                $todayEnd = Carbon::now()->endOfDay();
                $monthlyActivitiesCount = (int) ActivityLog::where('user_id', $user->id)
                    ->whereBetween('created_at', [$monthStart, $todayEnd])
                    ->count();
            }

            $userProfile->setAttribute('coach_photo', $coachPhoto);
            $userProfile->setAttribute('coach_phone', $coachPhone);
            $userProfile->setAttribute('member_id', $userProfile->id);
            $userProfile->setAttribute('monthly_activities_count', $monthlyActivitiesCount);

            $response = [
                '_status' => true,
                '_message' => __('messages.profile_found'),
                '_qr_code' => $qrCode,
                'weight' => $weight,
                'weight_image' => $weight_image,
                'weight_goal' => $weight_goal,
                'monthly_activities_count' => $monthlyActivitiesCount,
                '_data' => $userProfile,
            ];

        } else if(empty($userProfile) && is_null($errorMessage)) {

            $response = [
                '_status' => false,
                '_message' => __('messages.profile_not_found'),
                '_data' => null,
            ];

        } else {

            // Set response code
            $responseCode = 500;
            //------------------

            $response = [
                '_status' => false,
                '_message' => __('messages.something_went_wrong'),
                '_data' => null,
            ];
        }

        return response()->json($response, $responseCode);
    }


    /**
     * Update Profile.
     *
     * @param  UpdateProfile  $request
     *
     * @return \Illuminate\Http\Response|\Illuminate\Contracts\Routing\ResponseFactory
     */
    public function updateProfile(Request $request)
    {
        $responseCode = 200;
        $errorMessage = null;
        $userProfile  = null;
        $profileImage = null;
        $user = auth()->user();

        DB::beginTransaction();
        try {

            // Get User
            $userProfile = User::where('id', $user->id)->select('id', 'name')->first();
            //---------

            if(!empty($userProfile)){

                // Upload Image
                if ($request->file('profile_image')) {
                    $file = $this->uploadImage($request->file('profile_image'), config('constants.users.image_path'));
                    $profileImage = $file['_data'];
                    $userProfile->profile_image = $profileImage;
                }
                //-------------
                
                if(isset($request['name']) && !empty($request['name'])) {
                    $userProfile->name = ucwords($request['name']);
                }

                if(isset($request['current_weight']) && !empty($request['current_weight'])) {
                    $userProfile->current_weight = $request['current_weight'];
                }

                if(isset($request['weight_goal']) && !empty($request['weight_goal'])) {
                    $userProfile->weight_goal = $request['weight_goal'];
                }

                if(isset($request['mobile_number']) && !empty($request['mobile_number'])) {
                    $userProfile->mobile_number = $request['mobile_number'];
                }

                $userProfile->save();
                
                // Create Activity Logs
                $logMessage = 'Profile Updated';
                set_activity_log($user->id, 'profile-updated', $logMessage, 'profile');
                //---------------------

            } else {
                $userProfile = null;
            }

            // Get User All Details
            $user = userInfo($user->id);
            //----------------------

            DB::commit();
        } catch (\Exception $e) {
            $userProfile = null;
            $errorMessage = $e->getMessage();
            \Log::error('User profile update Error: ' . $e->getMessage());
            DB::rollBack();
        }

        // Set response
        if (!is_null($userProfile)) {

            $response = [
                '_status' => true,
                '_message'  => __('messages.user_profile_updated'),
                '_data' => $user,
            ];

        } else if(empty($userProfile) && is_null($errorMessage)) {

            $response = [
                '_status' => false,
                '_message' => __('messages.update_user_profile_failed'),
                '_data' => null,
            ];

        } else {

            // Set response code
            $responseCode = 500;
            //------------------

            $response = [
                '_status' => false,
                '_message' => __('messages.something_went_wrong'),
                '_data' => null,
            ];
        }

        return response()->json($response, $responseCode);
    }

    /**
     * Change Password
     *
     * @param ChangePassword $request
     * @return \Illuminate\Http\Response|\Illuminate\Contracts\Routing\ResponseFactory
     */
    public function changePassword(Request $request)
    {
        // Get users
        $user = auth()->user();
        //----------

        $errorMessage               = null;
        $responseCode               = 200;
        $currentPasswordMismatch    = false;
        $passwordSaved              = false;
        $newPasswordIsSame          = false;

        // Update user password
        DB::beginTransaction();
        try {

            if (Hash::check($request['current_password'], $user->password)) {
                if (!Hash::check($request['new_password'], $user->password)) {
                    $user->password = Hash::make($request['new_password']);
                    $passwordSaved = $user->save();
                } else {
                    $newPasswordIsSame = true;
                }
            } else {
                $currentPasswordMismatch = true;
            }

            DB::commit();
        } catch (\Exception $e) {
            $errorMessage = $e->getMessage();
            $passwordSaved = false;
            \Log::error('Password change Error: ' . $e->getMessage());
            DB::rollback();
        }
        //---------------------

        // Set response
        if ($currentPasswordMismatch) {
            $response = [
                '_status' => false,
                '_message' => __('messages.current_password_mismatch'),
                '_data' => null,
            ];
        } else if ($newPasswordIsSame) {
            $response = [
                '_status' => false,
                '_message' => __('messages.new_password_is_same'),
                '_data' => null,
            ];
        } else if ($passwordSaved) {
            $response = [
                '_status' => true,
                '_message' => __('messages.user_password_updated'),
                '_data' => null,
            ];
        } else if ($errorMessage){

            // Set response code
            $responseCode = 500;
            //------------------

            $response = [
                '_status' => false,
                '_message' => __('messages.something_went_wrong'),
                '_data' => null,
            ];

        } else {

            $response = [
                '_status' => false,
                '_message' => __('messages.password_reset_failed'),
                '_data' => null,
            ];
        }
        //-------------

        return response()->json($response, $responseCode);
    }

    /**
     * Update User Device Info.
     *
     * @return \Illuminate\Http\Response|\Illuminate\Contracts\Routing\ResponseFactory
     */
    public function updateDeviceInfo(Request $request)
    {
        $responseCode = 200;
        $errorMessage = null;
        $user = auth()->user();

        DB::beginTransaction();
        try {

            $user->fcm_token            = $request['fcm_token'];
            $user->device_id            = $request['device_id'];
            $user->device_type          = $request['device_type'];
            $user->device_os            = $request['device_os'];
            $user->device_os_version    = $request['device_os_version'];
            $user->device_manufacturer  = $request['device_manufacturer'];
            $user->device_model         = $request['device_model'];
            $user->app_version          = $request['app_version'];
            $user->save();

            DB::commit();
        } catch (\Exception $e) {
            $user = null;
            $errorMessage = $e->getMessage();
            \Log::error('User device update Error: ' . $e->getMessage());
            DB::rollBack();
        }

        // Set response
        if (!empty($user)) {
            $response = [
                '_status' => true,
                '_message' => __('messages.device_info_update_success'),
                '_data' => null,
            ];
            
        } else if(empty($user) && is_null($errorMessage)) {
            $response = [
                '_status' => false,
                '_message' => __('messages.device_info_update_failed'),
                '_data' => null,
            ];

        } else {
            // Set response code
            $responseCode = 500;
            //------------------

            $response = [
                '_status' => false,
                '_message' => __('messages.something_went_wrong'),
                '_data' => null,
            ];
        }

        return response()->json($response, 200);
    }

    /**
     * Delete account
     *
     * @param deleteMyAccount $request
     * @return \Illuminate\Http\Response|\Illuminate\Contracts\Routing\ResponseFactory
     */
    public function deleteAccount(Request $request)
    {
        $responseCode = 200;
        $errorMessage = null;
        $logMessage = null;
        $userUpdated = null;
        $errorMessage = null;
        $user = auth()->user();
        $bookingStatus = null;

        DB::beginTransaction();
        try {

            if(!empty($user)){

                // Delete Auth Token
                DB::table('personal_access_tokens')->where('tokenable_id', $user->id)->delete();
                //------------------

                $data = [
                    'deleted_at' => Carbon::now()->toDateTimeString(),
                    'delete_reason' => $request['reason'],
                    'updated_by' => $user->id
                ];
    
                $userUpdated = User::where('id', $user->id)->update($data);

                // Create Activity Logs Message
                $logMessage = 'User account deleted';
                //---------------------

            } else {
                // Create Activity Logs Message
                $logMessage = 'User account cannot be deleted';
                //---------------------
            }

            // Create Activity Logs
            set_activity_log($user->id, 'user-account-delete', $logMessage, 'user');
            //---------------------

            DB::commit();
        } catch (\Exception $e) {
            $userUpdated = null;
            $errorMessage = $e->getMessage();
            \Log::error('User account delete Error: ' . $e->getMessage());
            DB::rollBack();
        }

        // Set response
        if (!empty($userUpdated)) {
            $response = [
                '_status' => true,
                '_message' => __('messages.account_delete_success'),
                '_data' => null,
            ];
        } else if(empty($userUpdated) && is_null($errorMessage)) {
            $response = [
                '_status' => false,
                '_message' => __('messages.account_delete_failed'),
                '_data' => null,
            ];
        } else {
            // Set response code
            $responseCode = 500;
            //------------------

            $response = [
                '_status' => false,
                '_message' => __('messages.something_went_wrong'),
                '_data' => null,
            ];
        }

        return response()->json($response, 200);
    }

    /**
     * Logout user.
     *
     * @return \Illuminate\Http\Response|\Illuminate\Contracts\Routing\ResponseFactory
     */
    public function logout(Request $request)
    {
        $user = auth()->user();

        $user->fcm_token = null;
        $user->save();

        // Logout user and set response
        if ($user->tokens()->delete()) {
            $response = [
                '_status' => true,
                '_message' => __('messages.logged_out'),
                '_data' => null,
            ];
        } else {
            $response = [
                '_status' => false,
                '_message' => __('messages.logging_out_failed'),
                '_data' => null,
            ];
        }
        //-----------------------------

        return response()->json($response, 200);
    }










    

    public function updateNotification(Request $request)
    {
        if($request['notification_status'] == ''){
            $response = [
                '_status'  => false,
                '_message' => __('messages.notification_status_required'),
            ];
            return response()->json($response, 200);
        }

        $user = Auth::user();
        $updated = User::where('id', $user->id)->update(['notification_status' => $request['notification_status']]);

        if($updated) {
            $response = [
                '_status' => true,
                '_message' => __('messages.notification_status_update_success'),
            ];
        } else {
            $response = [
                '_status' => false,
                '_message' => __('messages.notification_status_update_failed'),
            ];
        }
        return response()->json($response, 200);
    }

    /**
     * Get Notifications.
     *
     * @return \Illuminate\Http\Response|\Illuminate\Contracts\Routing\ResponseFactory
     */
    public function getNotifications(Request $request)
    {
        $responseCode        = 200;
        $notifications       = null;
        $errorMessage        = null;
        $user                = auth()->user();
        $unread_notification = 0;

        DB::beginTransaction();
        try {
            // Get User Notifications
            $notifications = Notification::orderBy('id', 'DESC')
                ->where(function ($query) use ($user) {
                    $query->where('user_id', $user->id);
                })
                ->paginate(15);
            //--------------------

            // Mark all unread notifications as read without modifying deleted rows (status = 2)
            Notification::where('user_id', $user->id)
                ->where('status', 0)
                ->update(['status' => 1]);

            $unread_notification = Notification::where('user_id', $user->id)
                ->where('status', 0)
                ->count();

            DB::commit();
        } catch (\Exception $e) {
            $notifications = null;
            $errorMessage = $e->getMessage();
            \Log::error('Notifications fetch Error: ' . $e->getMessage());
            DB::rollBack();

            try {
                $unread_notification = Notification::where('user_id', $user->id)
                    ->where('status', 0)
                    ->count();
            } catch (\Throwable $countException) {
                $unread_notification = 0;
            }
        }

        // Set response
        if ($notifications && $notifications->isNotEmpty()) {
            $response = [
                '_status' => true,
                '_message' => __('messages.records_found', ['record' => 'Notification']),
                'unread_notification' => $unread_notification,
                '_data' => $notifications
            ];
        } else {
            $response = [
                '_status' => false,
                '_message' => __('messages.records_not_found', ['record' => 'Notification']),
                'unread_notification' => $unread_notification,
                '_data' => null,
            ];
        }

        return response()->json($response, $responseCode);
    }

    /**
     * Mark Notification(s) as Read.
     *
     * @return \Illuminate\Http\Response|\Illuminate\Contracts\Routing\ResponseFactory
     */
    public function unreadNotification(Request $request)
    {
        $responseCode        = 200;
        $notification        = null;
        $notFound            = false;
        $errorMessage        = null;
        $user                = auth()->user();
        $unread_notification = 0;

        DB::beginTransaction();
        try {
            $notificationId = $request->input('notification_id');

            if (!empty($notificationId)) {
                $exists = Notification::where('id', $notificationId)
                    ->where('user_id', $user->id)
                    ->where('status', '!=', 2)
                    ->exists();

                if (!$exists) {
                    $notFound = true;
                } else {
                    $notification = Notification::where('id', $notificationId)
                        ->where('user_id', $user->id)
                        ->where('status', 0)
                        ->update(['status' => 1]);
                }
            } else {
                // Mark all unread notifications for the user as read
                $notification = Notification::where('user_id', $user->id)
                    ->where('status', 0)
                    ->update(['status' => 1]);
            }

            $unread_notification = Notification::where('user_id', $user->id)
                ->where('status', 0)
                ->count();

            DB::commit();
        } catch (\Exception $e) {
            $notification = null;
            $errorMessage = $e->getMessage();
            \Log::error('Notification read Error: ' . $e->getMessage());
            DB::rollBack();

            try {
                $unread_notification = Notification::where('user_id', $user->id)
                    ->where('status', 0)
                    ->count();
            } catch (\Throwable $countException) {
                $unread_notification = 0;
            }
        }

        // Set response
        if ($notFound) {

            $response = [
                '_status' => false,
                '_message' => __('messages.records_not_found', ['record' => 'Notification']),
                'unread_notification' => $unread_notification,
                '_data' => null,
            ];

        } else if (!is_null($notification)) {

            $response = [
                '_status' => true,
                '_message' => __('messages.records_updated', ['record' => 'Notification']),
                'unread_notification' => $unread_notification,
                '_data' => null,
            ];

        } else if (empty($notification) && is_null($errorMessage)) {

            $response = [
                '_status' => false,
                '_message' => __('messages.records_updation_failed', ['record' => 'Notification']),
                'unread_notification' => $unread_notification,
                '_data' => null,
            ];

        } else {

            // Set response code
            $responseCode = 500;
            //------------------

            $response = [
                '_status' => false,
                '_message' => __('messages.something_went_wrong'),
                'unread_notification' => $unread_notification,
                '_data' => null,
            ];
        }

        return response()->json($response, $responseCode);

    }

    public function testNotification(Request $request){

        $data = array(
            'title' => 'Kiya bhai kiya barosa nahi hai kiya !!',
            'body' => 'Kiya bhai kiya barosa nahi hai kiya !!',
            'description' => 'Kiya bhai kiya barosa nahi hai kiya !!'
        );

        $data_json = json_encode($data, true);

        // Initialize Firebase
        $firebase  = (new Factory)->withServiceAccount(app_path().'/fit-coach-club-firebase-adminsdk-fbsvc-5dcf602f53.json');
        $messaging = $firebase->createMessaging();

        $tokenCollection    = collect([$request['fcm_token']]);
        $chunkArray         = $tokenCollection->chunk(100)->toArray();

        foreach($chunkArray as $chunk) {
            foreach ($chunk as $fcmToken) {

                if($request['type'] == 1){
                    $message = CloudMessage::fromArray([
                        'data' => $data,
                        'token' => $fcmToken,
                        'android' => [
                            'priority' => 'HIGH',
                        ],
                        'apns' => [
                            'headers' => [
                                'apns-priority' => '10',
                            ],
                            'payload' => [
                                'aps' => [
                                    'sound' => 'default',
                                    'badge' => 1,
                                ],
                            ],
                        ],
                    ]);
                } else {
                    $message = CloudMessage::fromArray([
                        'notification' => $data,
                        'data' => [
                            'data' => $data_json,
                        ],
                        'token' => $fcmToken,
                        'android' => [
                            'priority' => 'HIGH',
                        ],
                        'apns' => [
                            'headers' => [
                                'apns-priority' => '10',
                            ],
                            'payload' => [
                                'aps' => [
                                    'sound' => 'default',
                                    'badge' => 1,
                                ],
                            ],
                        ],
                    ]);
                }

                try {
                    $sendReport = $messaging->send($message);
                } catch (\Kreait\Firebase\Exception\MessagingException $e) {
                    \Log::error('Firebase message Error: ' . $e->getMessage());
                }
            }
        }
    }

    /**
     * Store or Fetch User Body Checkups.
     * POST /api/users/checkups
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function checkups(Request $request)
    {
        $user = Auth::user();
        if (!$user) {
            return response()->json([
                '_status'  => false,
                '_message' => 'Unauthenticated user.',
            ], 401);
        }

        // Normalize optional camelCase aliases to snake_case
        $aliases = [
            'bodyFat'            => 'body_fat',
            'visceralFat'        => 'visceral_fat',
            'bodyAge'            => 'body_age',
            'muscleMass'         => 'muscle_mass',
            'resting_metabolism' => 'rm',
            'RM'                 => 'rm',
        ];
        foreach ($aliases as $alias => $canonical) {
            if ($request->has($alias) && !$request->has($canonical)) {
                $request->merge([$canonical => $request->input($alias)]);
            }
        }

        $measurementFields = [
            'weight',
            'body_fat',
            'visceral_fat',
            'body_age',
            'muscle_mass',
            'rm',
            'bmi',
            'hip',
            'waist',
        ];

        $hasMeasurementInput = false;
        foreach ($measurementFields as $field) {
            if ($request->exists($field) && $request->input($field) !== null && $request->input($field) !== '') {
                $hasMeasurementInput = true;
                break;
            }
        }

        // Validate input
        $rules = [
            'id'           => 'nullable|integer',
            'date'         => 'nullable|date',
            'weight'       => 'nullable|numeric|min:0|max:500',
            'body_fat'     => 'nullable|numeric|min:0|max:100',
            'visceral_fat' => 'nullable|numeric|min:0|max:100',
            'body_age'     => 'nullable|integer|min:1|max:150',
            'muscle_mass'  => 'nullable|numeric|min:0|max:200',
            'rm'           => 'nullable|numeric|min:0|max:10000',
            'bmi'          => 'nullable|numeric|min:0|max:100',
            'hip'          => 'nullable|numeric|min:0|max:300',
            'waist'        => 'nullable|numeric|min:0|max:300',
        ];

        $validator = \Illuminate\Support\Facades\Validator::make($request->all(), $rules);
        if ($validator->fails()) {
            return response()->json([
                '_status'  => false,
                '_message' => $validator->errors()->first(),
                'errors'   => $validator->errors(),
            ], 422);
        }

        try {
            if ($hasMeasurementInput || $request->filled('id')) {
                $date = $request->filled('date')
                    ? Carbon::parse($request->input('date'))->format('Y-m-d')
                    : Carbon::today()->format('Y-m-d');

                $payload = [
                    'user_id'    => $user->id,
                    'created_by' => $user->id,
                    'date'       => $date,
                ];

                foreach ($measurementFields as $field) {
                    if ($request->has($field)) {
                        $val = $request->input($field);
                        $payload[$field] = ($val === '' || $val === null) ? null : $val;
                    }
                }

                $checkup = DB::transaction(function () use ($request, $user, $payload) {
                    if ($request->filled('id')) {
                        $existing = BodyCheckup::where('id', $request->input('id'))
                            ->where('user_id', $user->id)
                            ->first();
                        if ($existing) {
                            $existing->update($payload);
                            return $existing->fresh();
                        }
                    }

                    return BodyCheckup::create($payload);
                });

                $history = BodyCheckup::where('user_id', $user->id)
                    ->orderBy('date', 'DESC')
                    ->orderBy('id', 'DESC')
                    ->get()
                    ->map(function ($item) {
                        return $item->toApiArray();
                    })
                    ->values();

                return response()->json([
                    '_status'  => true,
                    '_message' => 'Body checkup saved successfully.',
                    '_data'    => $checkup->toApiArray(),
                    'history'  => $history,
                ], 200);
            }

            // Fetch mode (no measurement fields provided)
            $query = BodyCheckup::where('user_id', $user->id);
            if ($request->filled('date')) {
                $query->whereDate('date', Carbon::parse($request->input('date'))->format('Y-m-d'));
            }

            $records = $query->orderBy('date', 'DESC')
                ->orderBy('id', 'DESC')
                ->get()
                ->map(function ($item) {
                    return $item->toApiArray();
                })
                ->values();

            return response()->json([
                '_status'  => true,
                '_message' => $records->isNotEmpty() ? 'Body checkups fetched successfully.' : 'No body checkup records found.',
                '_data'    => $records,
            ], 200);
        } catch (\Throwable $e) {
            \Log::error('Body Checkups API Error: ' . $e->getMessage(), [
                'user_id' => $user->id ?? null,
                'trace'   => $e->getTraceAsString(),
            ]);

            return response()->json([
                '_status'  => false,
                '_message' => 'Unable to process body checkups. Please try again.',
            ], 500);
        }
    }
}