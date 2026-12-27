<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Rating;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;

class RatingController extends Controller
{
    /**
     * Create a new controller instance.
     */
    public function __construct()
    {
        $this->middleware('auth:sanctum');
    }

    /**
     * Add or Update Rating.
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function add(Request $request)
    {
        // 1. Validate rating input: must be numeric and between 1.0 and 5.0
        $validator = Validator::make($request->all(), [
            'rating'  => 'required|numeric|min:1|max:5',
            'message' => 'nullable|string|max:1000',
        ]);

        if ($validator->fails()) {
            return response()->json([
                '_status'  => false,
                '_message' => 'Please provide a valid rating',
            ], 422);
        }

        $user = Auth::user();

        if (!$user) {
            return response()->json([
                '_status'  => false,
                '_message' => 'Invalid or expired authentication token',
            ], 401);
        }

        try {
            // Ensure request does not hang indefinitely on slow DB locks
            if (DB::getDriverName() === 'mysql') {
                try {
                    DB::statement('SET SESSION innodb_lock_wait_timeout = 5');
                } catch (\Throwable $timeoutEx) {
                    // Ignore if user lacks privilege
                }
            }

            $formattedRating = number_format((float)$request->rating, 1, '.', '');
            $now = Carbon::now();

            $ratingRecord = DB::transaction(function () use ($request, $user, $formattedRating, $now) {
                $existingRating = Rating::where('user_id', $user->id)->first();

                if ($existingRating) {
                    $existingRating->update([
                        'rating'         => $formattedRating,
                        'message'        => $request->has('message') ? $request->input('message') : $existingRating->message,
                        'rating_user_id' => $user->created_by ?? $existingRating->rating_user_id,
                    ]);
                    $record = $existingRating;
                } else {
                    $record = Rating::create([
                        'user_id'        => $user->id,
                        'rating_user_id' => $user->created_by ?? null,
                        'rating'         => $formattedRating,
                        'message'        => $request->input('message'),
                    ]);
                }

                // Direct indexed update on users table (no slow Schema::hasColumn INFORMATION_SCHEMA lookup)
                DB::table('users')->where('id', $user->id)->update([
                    'rating'      => $formattedRating,
                    'rating_date' => $now,
                    'updated_at'  => $now,
                ]);

                return $record;
            });

            return response()->json([
                '_status'  => true,
                '_message' => 'Rating submitted successfully',
                '_data'    => [
                    'id'          => $ratingRecord->id,
                    'rating'      => $formattedRating,
                    'message'     => $ratingRecord->message,
                    'rating_date' => $now->toDateTimeString(),
                ],
            ], 200);

        } catch (\Throwable $e) {
            Log::error('Rating submission error: ' . $e->getMessage(), [
                'user_id' => $user->id ?? null,
                'trace'   => $e->getTraceAsString(),
            ]);

            return response()->json([
                '_status'  => false,
                '_message' => 'Unable to submit rating. Please try again.',
            ], 500);
        }
    }
}
