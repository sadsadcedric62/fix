<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\IssuedLog;
use App\Models\Item;
use App\Models\FormRecord;
use App\Models\Notification;

class IssuedReturnController extends Controller
{
    public function returnItem($id)
    {
        // 1. Find issued record
        $issued = IssuedLog::where('issue_id', $id)->firstOrFail();

        // 2. Mark return date
        $issued->actual_return_date = now();
        $issued->save();

        // 3. Update item status to Available
        $item = Item::where('serial_no', $issued->serial_no)->first();
        if ($item) {
            $item->status = "Available";
            $item->save();
        }

        // 4. Create notification
        Notification::create([
            'item_id' => $item ? $item->item_id : null,
            'title'   => 'Item Returned',
            'message' => 'Serial No. ' . $issued->serial_no . ' has been returned.',
            'type'    => 'return',
        ]);

        // 5. ARCHIVING CHECK
        $reference = $issued->reference_no;

        $totalItems = IssuedLog::where('reference_no', $reference)->count();

        $processedItems = IssuedLog::where('reference_no', $reference)
            ->where(function ($q) {
                $q->whereNotNull('actual_return_date')
                  ->orWhere('status', 'Damaged')
                  ->orWhere('status', 'Unserviceable');
            })
            ->count();

        // 6. If ALL items are processed → archive form record
        if ($processedItems == $totalItems) {
            FormRecord::where('reference_no', $reference)
                ->update(['status' => 'Archived']);
        }

        return response()->json([
            'message' => 'Item returned successfully.'
        ]);
    }
}
