<?php

namespace App\Http\Controllers;

use App\Models\Tax;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;

class TaxController extends Controller
{
    private $taxTypeMap = [
        1 => 'property',
        2 => 'income',
        3 => 'other',
    ];

    private $taxTypeReverseMap = [
        'property' => 1,
        'income' => 2,
        'other' => 3,
    ];

    private $paymentModeMap = [
        1 => 'cash',
        2 => 'check',
        3 => 'neft',
        4 => 'rtgs',
    ];

    private $paymentModeReverseMap = [
        'cash' => 1,
        'check' => 2,
        'neft' => 3,
        'rtgs' => 4,
    ];

    public function index()
    {
        try {
            $user = Auth::user();
            $taxes = Tax::where('company_id', $user->company_id)
                ->with(['property'])->get()->map(function ($tax) {
                return [
                    'id' => (string) $tax->id,
                    'propertyId' => (string) $tax->property_id,
                    'type' => $this->taxTypeMap[$tax->tax_type] ?? 'other',
                    'amount' => (int) $tax->tax_amount,
                    'dueDate' => $tax->payment_date->toISOString(),
                    'paidDate' => $tax->status === 'paid' ? $tax->payment_date->toISOString() : null,
                    'status' => $tax->status ?? 'pending',
                    'description' => $tax->description ?? '',
                ];
            });
            \Log::info('Tax statuses:', $taxes->pluck('status')->toArray());


            return response()->json($taxes, 200);
        } catch (\Exception $e) {
            return response()->json(['message' => 'Failed to load taxes: ' . $e->getMessage()], 500);
        }
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'propertyId' => 'required|exists:pm_properties,id',
            'type' => 'required|in:property,income,other',
            'amount' => 'required|integer|min:0',
            'dueDate' => 'required|date',
            'status' => 'required|in:pending,paid,overdue',
            'description' => 'nullable|string|max:255',
            'paymentMode' => 'nullable|in:cash,check,neft,rtgs',
        ]);

        if ($validator->fails()) {
            return response()->json(['message' => $validator->errors()->first()], 422);
        }
        $user = Auth::user();
        try {
            $tax = Tax::create([
                'property_id' => $request->propertyId,
                'tax_year' => date('Y'), // Default to current year
                'tax_type' => $this->taxTypeReverseMap[$request->type] ?? 3,
                'tax_amount' => $request->amount,
                'payment_date' => $request->dueDate,
                'payment_mode' => $this->paymentModeReverseMap[$request->paymentMode] ?? 3,
                'status' => $request->status,
                'description' => $request->description,
                'user_id' => Auth::id() ?? 1, // Fallback to 1 if Auth::id() is null
                'created_by' => Auth::id() ?? 1,
                'updated_by' => Auth::id() ?? 1,
                'company_id' => $user->company_id,
            ]);

            return response()->json([
                'tax' => [
                    'id' => (string) $tax->id,
                    'propertyId' => (string) $tax->property_id,
                    'type' => $this->taxTypeMap[$tax->tax_type] ?? 'other',
                    'amount' => (int) $tax->tax_amount,
                    'dueDate' => $tax->payment_date->toISOString(),
                    'paidDate' => $tax->status === 'paid' ? $tax->payment_date->toISOString() : null,
                    'status' => $tax->status ?? 'pending',
                    'description' => $tax->description ?? '',
                ],
                'message' => 'Tax created successfully',
            ], 201);
        } catch (\Exception $e) {
            return response()->json(['message' => 'Failed to create tax: ' . $e->getMessage()], 500);
        }
    }

    public function show($id)
    {
        try {
            $user = Auth::user();
            $tax = Tax::where('company_id', $user->company_id)
            ->with(['property'])->findOrFail($id);
            return response()->json([
                'id' => (string) $tax->id,
                'propertyId' => (string) $tax->property_id,
                'type' => $this->taxTypeMap[$tax->tax_type] ?? 'other',
                'amount' => (int) $tax->tax_amount,
                'dueDate' => $tax->payment_date->toISOString(),
                'paidDate' => $tax->status === 'paid' ? $tax->payment_date->toISOString() : null,
                'status' => $tax->status ?? 'pending',
                'description' => $tax->description ?? '',
            ], 200);
        } catch (\Exception $e) {
            return response()->json(['message' => 'Tax not found: ' . $e->getMessage()], 404);
        }
    }

    // public function update(Request $request, $id)
    // {
    //     $validator = Validator::make($request->all(), [
    //         'propertyId' => 'required|exists:pm_properties,id',
    //         'type' => 'required|in:property,income,other',
    //         'amount' => 'required|integer|min:0',
    //         'dueDate' => 'required|date',
    //         'status' => 'required|in:pending,paid,overdue',
    //         'description' => 'nullable|string|max:255',
    //         'paymentMode' => 'required|in:cash,check,neft,rtgs',
    //     ]);

    //     if ($validator->fails()) {
    //         return response()->json(['message' => $validator->errors()->first()], 422);
    //     }
    //     $user = Auth::user();
    //     try {
    //         $tax = Tax::findOrFail($id);
    //         $tax->update([
    //             'property_id' => $request->propertyId,
    //             'tax_type' => $this->taxTypeReverseMap[$request->type] ?? 3,
    //             'tax_amount' => $request->amount,
    //             'payment_date' => $request->dueDate,
    //             'payment_mode' => $this->paymentModeReverseMap[$request->paymentMode] ?? 3,
    //             'status' => $request->status,
    //             'description' => $request->description,
    //             'updated_by' => Auth::id() ?? 1,
    //             'company_id' => $user->company_id,
    //         ]);

    //         return response()->json([
    //             'tax' => [
    //                 'id' => (string) $tax->id,
    //                 'propertyId' => (string) $tax->property_id,
    //                 'type' => $this->taxTypeMap[$tax->tax_type] ?? 'other',
    //                 'amount' => (int) $tax->tax_amount,
    //                 'dueDate' => $tax->payment_date->toISOString(),
    //                 'paidDate' => $tax->status === 'paid' ? $tax->payment_date->toISOString() : null,
    //                 'status' => $tax->status ?? 'pending',
    //                 'description' => $tax->description ?? '',
    //             ],
    //             'message' => 'Tax updated successfully',
    //         ], 200);
    //     } catch (\Exception $e) {
    //         return response()->json(['message' => 'Failed to update tax: ' . $e->getMessage()], 500);
    //     }
    // }
    public function update(Request $request, $id)
{
    $validator = Validator::make($request->all(), [
        'propertyId' => 'required|exists:pm_properties,id',
        'type' => 'required|in:property,income,other',
        'amount' => 'required|integer|min:0',
        'dueDate' => 'required|date',
        'status' => 'required|in:pending,paid,overdue',
        'description' => 'nullable|string|max:255',
        'paymentMode' => 'required|in:cash,check,neft,rtgs',
    ]);

    if ($validator->fails()) {
        return response()->json(['message' => $validator->errors()->first()], 422);
    }

    $user = Auth::user();
    $tax = Tax::where('company_id', $user->company_id)->findOrFail($id);

    $tax->update([
        'property_id' => $request->propertyId,
        'tax_type' => $this->taxTypeReverseMap[$request->type] ?? 3,
        'tax_amount' => $request->amount,
        'payment_date' => $request->dueDate,
        'payment_mode' => $this->paymentModeReverseMap[$request->paymentMode] ?? 3,
        'status' => $request->status,
        'description' => $request->description,
        'updated_by' => Auth::id() ?? 1,
        'company_id' => $user->company_id,
    ]);

    // Notification is handled by the model, no need for manual trigger here

    return response()->json([
        'tax' => [
            'id' => (string) $tax->id,
            'propertyId' => (string) $tax->property_id,
            'type' => $this->taxTypeMap[$tax->tax_type] ?? 'other',
            'amount' => (int) $tax->tax_amount,
            'dueDate' => $tax->payment_date->toISOString(),
            'paidDate' => $tax->status === 'paid' ? $tax->payment_date->toISOString() : null,
            'status' => $tax->status ?? 'pending',
            'description' => $tax->description ?? '',
        ],
        'message' => 'Tax updated successfully',
    ], 200);
}

    public function destroy($id)
    {
        try {
            $user = Auth::user();
            $tax = Tax::where('company_id', $user->company_id)
            ->findOrFail($id);
            $tax->update([
                'deleted_by' => Auth::id() ?? 1,
                'deleted_at' => now(),
            ]);
            $tax->delete();
            return response()->json(['message' => 'Tax deleted successfully'], 200);
        } catch (\Exception $e) {
            return response()->json(['message' => 'Failed to delete tax: ' . $e->getMessage()], 500);
        }
    }
}