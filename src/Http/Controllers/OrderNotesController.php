<?php

namespace Khairulkabir\Steadfast\Http\Controllers;

use Botble\Base\Http\Controllers\BaseController;
use Botble\Ecommerce\Models\Order;
use Botble\Ecommerce\Models\OrderHistory;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Saves the two admin-facing order notes (see helpers/helpers.php):
 *
 *  - admin note  : internal only. Always editable; never leaves the admin.
 *  - courier note : goes out in the courier parcel payload (SteadfastHenddler
 *                   ::filterData). Frozen once the parcel has been handed to the
 *                   courier -- editing it locally afterwards would silently
 *                   disagree with what the courier already holds. The admin note
 *                   stays editable regardless.
 *
 * Both live on ec_order_metadata, so there is no schema change and nothing to
 * migrate.
 */
class OrderNotesController extends BaseController
{
    public function update(Request $request, int $id): JsonResponse
    {
        $request->validate([
            'admin_note' => 'nullable|string|max:5000',
            'courier_note' => 'nullable|string|max:5000',
        ]);

        $order = Order::findOrFail($id);

        $adminNote = trim((string) $request->input('admin_note', ''));
        $courierNote = trim((string) $request->input('courier_note', ''));

        $previousCourierNote = steadfast_order_courier_note($order);

        // The courier note is locked once the parcel is sent -- match the same
        // steadfast_is_sent gate the product manager uses.
        $courierLocked = (bool) optional(
            DB::table('steadfasts')->where('order_id', $order->id)->first()
        )->steadfast_is_sent;

        if ($courierLocked && $courierNote !== $previousCourierNote) {
            return response()->json([
                'error' => true,
                'message' => 'কুরিয়ারে পাঠানো অর্ডারের কুরিয়ার নোট আর পরিবর্তন করা যাবে না।',
            ], 422);
        }

        $order->setOrderMetadata(STEADFAST_ORDER_ADMIN_NOTE_KEY, $adminNote);

        if (! $courierLocked) {
            $order->setOrderMetadata(STEADFAST_ORDER_COURIER_NOTE_KEY, $courierNote);
        }

        OrderHistory::create([
            'action' => 'order_notes_updated',
            'description' => 'অ্যাডমিন/কুরিয়ার নোট হালনাগাদ করা হয়েছে।',
            'order_id' => $order->id,
            'user_id' => Auth::id() ?: 0,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'নোট সংরক্ষিত হয়েছে।',
            'data' => [
                'admin_note' => $adminNote,
                'courier_note' => $courierLocked ? $previousCourierNote : $courierNote,
                'courier_locked' => $courierLocked,
            ],
        ]);
    }
}
