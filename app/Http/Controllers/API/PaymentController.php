<?php
namespace App\Http\Controllers\API;

use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use App\Http\Controllers\Controller;
use App\Http\Traits\UploadImage;

use App\Models\Transaction;
use Intervention\Image\Facades\Image;

class PaymentController extends Controller
{
    use UploadImage;

    /**
     * Create an controller instance.
     */
    public function __construct()
    {
        $this->middleware('auth:sanctum');
    }

    /**
     * View Transaction.
     *
     * @return \Illuminate\Http\Response|\Illuminate\Contracts\Routing\ResponseFactory
     */
    public function index(Request $request)
    {
        $userInfo = Auth::user();

        $selectColumns = ['id', 'user_id', 'order_id', 'title', 'total_amount', 'payment_type', 'created_at'];
        if (Schema::hasColumn('transactions', 'invoice_number')) {
            $selectColumns[] = 'invoice_number';
        }

        $transactions = Transaction::select($selectColumns)
        ->with([
            'order_info:id,order_number',
            'user:id,name',
        ])
        ->where('user_id', $userInfo->id)
        ->when($request->month, function ($q) use ($request) {
            $q->whereMonth('created_at', $request->month);
        })
        ->when($request->year, function ($q) use ($request) {
            $q->whereYear('created_at', $request->year);
        })
        ->orderBy('id','DESC')->paginate(10);

        $transactions->getCollection()->transform(function ($transaction) use ($userInfo) {
            $invoiceNumber = $transaction->invoice_number ?? null;
            if (empty($invoiceNumber) && $transaction->order_info) {
                $invoiceNumber = $transaction->order_info->invoice_number
                    ?? $transaction->order_info->order_number
                    ?? null;
            }

            $orderId = !empty($transaction->order_id) ? $transaction->order_id : null;

            $title = $transaction->title;
            if (is_string($title) && strcasecmp(trim($title), 'Admin Manual Add') === 0) {
                $userName = $transaction->user ? $transaction->user->name : ($userInfo->name ?? null);
                if (!empty($userName)) {
                    $title = $userName;
                }
            }

            $transaction->title = $title;
            $transaction->order_id = $orderId;
            $transaction->setAttribute('invoice_number', !empty($invoiceNumber) ? $invoiceNumber : null);

            $transaction->unsetRelation('order_info');
            $transaction->unsetRelation('user');

            return $transaction;
        });

        // Set response
        if(!empty($transactions[0])) {
            $response = [
                '_status'  => true,
                '_message' => __('messages.record_found', ['record' => 'transaction']),
                '_data'    => $transactions
            ];
        } else {
            $response = [
                '_status'  => false,
                '_message' => __('messages.record_not_found', ['record' => 'transaction']),
                '_data'    => null
            ];
        }
        //-------------

        return response()->json($response, 200);
    }
}
