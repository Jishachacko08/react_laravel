<?php

namespace App\Http\Controllers;

use App\Models\Collection;
use App\Models\Tenant;
use App\Models\PmProperty;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;

class CollectionController extends Controller
{
    public function index()
    {
        $user = Auth::user();
        $collections = Collection::where('company_id', $user->company_id)
        ->with(['tenant', 'property'])
            ->whereNull('deleted_at')
            ->get()
            ->map(function ($collection) {
                return [
                    'id' => $collection->id,
                    'tenant_id' => $collection->tenants_id,
                    'property_id' => $collection->property_id,
                    'agreement_id' => $collection->agreement_id,
                    'amount' => $collection->rent_amount, // Change to rent_amount
                    'due_date' => $collection->due_date,
                    'paid_date' => $collection->payment_date,
                    'status' => $this->mapPaymentStatus($collection->payment_status),
                    'method' => $this->mapPaymentMode($collection->payment_mode),
                    'notes' => $collection->ref_no,
                    'tenant_name' => $collection->tenant ? $collection->tenant->name : 'Unknown Tenant',
                    'property_name' => $collection->property ? $collection->property->name : 'Unknown Property',
                ];
            });

        return response()->json($collections);
    }

    public function store(Request $request)
{
    $validator = Validator::make($request->all(), [
        'tenant_id' => 'required|exists:pm_tenants,id',
        'property_id' => 'required|exists:pm_properties,id',
        'amount' => 'required|numeric|min:0',
        'due_date' => 'required|date',
        'status' => 'required|in:pending,paid,overdue',
        'method' => 'required|in:cash,cheque,neft,rtgs',
        'notes' => 'nullable|string|max:50',
        'agreement_id' => 'nullable|exists:pm_tenants_agreement,id',
    ]);

    if ($validator->fails()) {
        return response()->json(['message' => $validator->errors()->first()], 422);
    }

    $user = Auth::user();
    $rentAmount = $request->amount ?? 0.00; // Fallback to 0.00 if amount is missing
    $pendingAmount = $request->status === 'paid' ? 0.00 : $rentAmount;

    $collection = Collection::create([
        'tenants_id' => $request->tenant_id,
        'property_id' => $request->property_id,
        'agreement_id' => $request->agreement_id,
        'rent_amount' => $rentAmount,
        'amount_receivable' => $rentAmount,
        'amount_received' => $request->status === 'paid' ? $rentAmount : 0.00,
        'amount_pending' => $pendingAmount,
        'due_date' => $request->due_date,
        'payment_date' => $request->status === 'paid' ? now() : null,
        'payment_status' => $this->mapStatusToPaymentStatus($request->status),
        'payment_mode' => $this->mapMethodToPaymentMode($request->method),
        'ref_no' => $request->notes,
        'user_id' => $user->id,
        'created_by' => $user->id,
        'updated_by' => $user->id,
        'company_id' => $user->company_id,
    ]);

    return response()->json([
        'collection' => [
            'id' => $collection->id,
            'tenant_id' => $collection->tenants_id,
            'property_id' => $collection->property_id,
            'agreement_id' => $collection->agreement_id,
            'amount' => $collection->rent_amount,
            'due_date' => $collection->due_date,
            'paid_date' => $collection->payment_date,
            'status' => $this->mapPaymentStatus($collection->payment_status),
            'method' => $this->mapPaymentMode($collection->payment_mode),
            'notes' => $collection->ref_no,
        ],
        'message' => 'Collection created successfully',
    ], 201);
}

 public function update(Request $request, $id)
{
    $user = Auth::user();
    $collection = Collection::where('company_id', $user->company_id)
        ->findOrFail($id);

    $validator = Validator::make($request->all(), [
        'tenant_id' => 'required|exists:pm_tenants,id',
        'property_id' => 'required|exists:pm_properties,id',
        'amount' => 'required|numeric|min:0',
        'due_date' => 'required|date',
        'status' => 'required|in:pending,paid,overdue',
        'method' => 'required|in:cash,cheque,neft,rtgs',
        'notes' => 'nullable|string|max:50',
        'agreement_id' => 'nullable|exists:pm_tenants_agreement,id',
    ]);

    if ($validator->fails()) {
        return response()->json(['message' => $validator->errors()->first()], 422);
    }

    $rentAmount = $request->amount;
    $receivedAmount = $request->status === 'paid' ? $rentAmount : 0.00;
    $pendingAmount = $request->status === 'paid' ? 0.00 : $rentAmount;
    $paymentStatus = $this->mapStatusToPaymentStatus($request->status);

    \Log::info('Updating collection', [
        'collection_id' => $id,
        'request_status' => $request->status,
        'payment_status' => $paymentStatus,
    ]);

    $collection->update([
        'tenants_id' => $request->tenant_id,
        'property_id' => $request->property_id,
        'agreement_id' => $request->agreement_id,
        'rent_amount' => $rentAmount,
        'amount_receivable' => $rentAmount,
        'amount_received' => $receivedAmount,
        'amount_pending' => $pendingAmount,
        'due_date' => $request->due_date,
        'payment_date' => $request->status === 'paid' ? now() : null,
        'payment_status' => $paymentStatus,
        'payment_mode' => $this->mapMethodToPaymentMode($request->method),
        'ref_no' => $request->notes,
        'updated_by' => $user->id,
        'company_id' => $user->company_id,
    ]);

    // Refresh the model to ensure it reflects the database state
    $collection->refresh();

    \Log::info('Collection updated in database', [
        'collection_id' => $collection->id,
        'payment_status' => $collection->payment_status,
    ]);

    return response()->json([
        'collection' => [
            'id' => $collection->id,
            'tenant_id' => $collection->tenants_id,
            'property_id' => $collection->property_id,
            'agreement_id' => $collection->agreement_id,
            'amount' => $collection->rent_amount,
            'due_date' => $collection->due_date,
            'paid_date' => $collection->payment_date,
            'status' => $this->mapPaymentStatus($collection->payment_status),
            'method' => $this->mapPaymentMode($collection->payment_mode),
            'notes' => $collection->ref_no,
        ],
        'message' => 'Collection updated successfully',
    ]);
}

//  public function update(Request $request, $id)
// {
//     $user = Auth::user();
//     $collection = Collection::where('company_id', $user->company_id)->findOrFail($id);

//     $validator = Validator::make($request->all(), [
//         'tenant_id' => 'required|exists:pm_tenants,id',
//         'property_id' => 'required|exists:pm_properties,id',
//         'amount' => 'required|numeric|min:0',
//         'due_date' => 'required|date',
//         'status' => 'required|in:pending,paid,overdue',
//         'method' => 'required|in:cash,cheque,neft,rtgs',
//         'notes' => 'nullable|string|max:50',
//         'agreement_id' => 'nullable|exists:pm_tenants_agreement,id',
//     ]);

//     if ($validator->fails()) {
//         return response()->json(['message' => $validator->errors()->first()], 422);
//     }

//     $rentAmount = $request->amount;
//     $receivedAmount = $request->status === 'paid' ? $rentAmount : 0.00;
//     $pendingAmount = $request->status === 'paid' ? 0.00 : $rentAmount;

//     $collection->update([
//         'tenants_id' => $request->tenant_id,
//         'property_id' => $request->property_id,
//         'agreement_id' => $request->agreement_id,
//         'rent_amount' => $rentAmount,
//         'amount_receivable' => $rentAmount,
//         'amount_received' => $receivedAmount,
//         'amount_pending' => $pendingAmount,
//         'due_date' => $request->due_date,
//         'payment_date' => $request->status === 'paid' ? now() : null,
//         'payment_status' => $this->mapStatusToPaymentStatus($request->status),
//         'payment_mode' => $this->mapMethodToPaymentMode($request->method),
//         'ref_no' => $request->notes,
//         'updated_by' => $user->id,
//         'company_id' => $user->company_id,
//     ]);

//     return response()->json([
//         'collection' => [
//             'id' => $collection->id,
//             'tenant_id' => $collection->tenants_id,
//             'property_id' => $collection->property_id,
//             'agreement_id' => $collection->agreement_id,
//             'amount' => $collection->rent_amount,
//             'due_date' => $collection->due_date,
//             'paid_date' => $collection->payment_date,
//             'status' => $this->mapPaymentStatus($collection->payment_status),
//             'method' => $this->mapPaymentMode($collection->payment_mode),
//             'notes' => $collection->ref_no,
//         ],
//         'message' => 'Collection updated successfully',
//     ]);
// }

    public function destroy($id)
    {
        $user = Auth::user();
        $collection = Collection::where('company_id', $user->company_id)
        ->findOrFail($id);
        
        $collection->update([
            'deleted_at' => now(),
            'deleted_by' => $user->id,
        ]);

        return response()->json(['message' => 'Collection deleted successfully']);
    }

    private function mapPaymentStatus($status)
    {
        switch ($status) {
            case 0: return 'pending';
            case 1: return 'paid';
            case 2: return 'overdue';
            default: return 'pending'; // fallback
        }
    }


    private function mapStatusToPaymentStatus($status)
    {
        switch ($status) {
            case 'pending': return 0;
            case 'paid': return 1;
            case 'overdue': return 2;
            default: return 0; // fallback to pending
        }
    }


    private function mapPaymentMode($mode)
    {
        $modes = [
            1 => 'cash',
            2 => 'cheque',
            3 => 'neft',
            4 => 'rtgs',
        ];
        return $modes[$mode] ?? 'neft';
    }

    private function mapMethodToPaymentMode($method)
    {
        $modes = [
            'cash' => 1,
            'cheque' => 2,
            'neft' => 3,
            'rtgs' => 4,
        ];
        return $modes[$method] ?? 3; // Default to neft
    }
}