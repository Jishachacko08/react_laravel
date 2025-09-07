<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Collection;
use App\Models\Tax;
use App\Models\Tenant;
use App\Models\PmProperty;
use App\Mail\ReminderMail;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Auth;

class ReminderController extends Controller
{
    public function index()
    {
        // 1. Rent collections
    $user = Auth::user();
       $collections = Collection::where('company_id', $user->company_id)
        ->with(['tenant', 'property'])
        ->whereIn('payment_status', [0, 2]) // 0 = unpaid, 2 = overdue
        ->get()
        ->map(function ($c) {
            return [
                'id' => $c->id,
                'tenantId' => $c->tenants_id,
                'propertyId' => $c->property_id,
                'dueDate' => $c->due_date,
                'amount' => $c->amount_pending,
                'status' => match($c->payment_status) {
                    0 => 'pending',
                    1 => 'paid',
                    2 => 'overdue',
                    default => 'unknown',
                },
                'reminder_sent' => $c->reminder_sent,
                'tenantName' => optional($c->tenant)->name,
                'propertyName' => optional($c->property)->name,
            ];
        });

        // 2. Taxes
        $taxes = Tax::where('company_id', $user->company_id)->with('property')
            ->where('status', 'pending')
            ->get()
            ->map(function ($t) {
                return [
                    'id' => $t->id,
                    'propertyId' => $t->property_id,
                    'dueDate' => $t->payment_date,
                    'amount' => $t->tax_amount,
                    'description' => $t->description,
                    'status' => $t->status,
                    'propertyName' => optional($t->property)->name,
                ];
            });

        // 3. Tenants
        $tenants = Tenant::where('company_id', $user->company_id)->select('id', 'name')->get();

        // 4. Properties
        $properties = PmProperty::where('company_id', $user->company_id)->select('id', 'name')->get();

        // Final API response
        return response()->json([
            'collections' => $collections,
            'taxes' => $taxes,
            'tenants' => $tenants,
            'properties' => $properties,
        ]);
    }
//     public function sendReminder($tenantId)
//     {
//         $tenant = Tenant::find($tenantId);

//         if (!$tenant || !$tenant->email) {
//             return response()->json(['message' => 'Tenant or email not found'], 404);
//         }

//         // Get the next due collection (overdue or due soon)
//         $collection = Collection::where('tenants_id', $tenantId)
//             ->whereIn('payment_status', ['pending', 0, '0', 'overdue', 2, '2'])
//             ->orderBy('due_date', 'asc')
//             ->first();

//         if (!$collection) {
//             return response()->json(['message' => 'No pending or overdue collections found'], 404);
//         }

//         // Pass both tenant and collection data to the mail
//         Mail::to($tenant->email)->send(new ReminderMail($tenant, $collection));

//         return response()->json(['message' => 'Reminder sent successfully']);
// }
public function sendReminder1(Request $request, $tenantId)

{
     $user = Auth::user();
    \Log::info('Send reminder request: ' . json_encode($request->all()) . ' | tenantId: ' . $tenantId);

    $collectionId = $request->input('collection_id');

    $tenant = Tenant::where('company_id', $user->company_id)->find($tenantId);
    if (!$tenant || !$tenant->email) {
        return response()->json(['message' => 'Tenant or email not found'], 404);
    }

    $collection = Collection::where('company_id', $user->company_id)->where('id', $collectionId)
        ->where('tenants_id', $tenantId)
        ->where('reminder_sent', 0) 
        ->first();

    if (!$collection) {
        return response()->json(['message' => 'Collection not found'], 404);
    }

    Mail::to($tenant->email)->send(new ReminderMail($tenant, $collection));
    $collection->reminder_sent = 0;
    $collection->save();
    if (!$collection) {
    \Log::warning("No matching collection found for ID: $collectionId, tenant: $tenantId with reminder_sent = 0");
    return response()->json(['message' => 'Reminder already sent or invalid collection'], 404);
}


    return response()->json(['message' => 'Reminder sent successfully']);
}
public function sendReminder(Request $request, $tenantId)
{
    $user = Auth::user();
    \Log::info('Send reminder request: ' . json_encode($request->all()) . ' | tenantId: ' . $tenantId);

    $collectionId = $request->input('collection_id');

    $tenant = Tenant::where('company_id', $user->company_id)->find($tenantId);
    if (!$tenant || !$tenant->email) {
        return response()->json(['message' => 'Tenant or email not found'], 404);
    }

    $collection = Collection::where('company_id', $user->company_id)->where('id', $collectionId)
        ->where('tenants_id', $tenantId)
        ->where(function($q) {
            $q->where('reminder_sent', 0)->orWhereNull('reminder_sent');
        })
        ->first();

    if (!$collection) {
        \Log::warning("No matching collection found for ID: $collectionId, tenant: $tenantId with reminder_sent = 0");
        return response()->json(['message' => 'Reminder already sent or invalid collection'], 404);
    }

    // Send email
    Mail::to($tenant->email)->send(new ReminderMail($tenant, $collection));

    // Mark as reminder sent
    $collection->reminder_sent = 1;
    $collection->save();

    return response()->json(['message' => 'Reminder sent successfully']);
}


}
