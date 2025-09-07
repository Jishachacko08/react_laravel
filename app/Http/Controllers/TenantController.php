<?php

namespace App\Http\Controllers;

use App\Models\Tenant;
use App\Models\TenantRoom;
use App\Models\Unit;
use App\Models\TenantAgreement;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use Illuminate\Support\Facades\Storage;

class TenantController extends Controller
{
    /**
     * List all tenants.
     */
    public function index()
    {
        try {
            $user = Auth::user();
            if (!$user) {
                \Log::error('No authenticated user found for /api/tenants');
                return response()->json(['message' => 'Unauthorized'], 401);
            }
            $tenants = Tenant::where('company_id', $user->company_id)
            ->with(['rooms' => function ($query) {
                $query->whereNull('pm_tenants_rooms.deleted_at');
            }])
                ->whereNull('deleted_at')
                ->get()
                ->map(function ($tenant) {
                    return $this->formatTenant($tenant);
                });

            return response()->json($tenants, 200);
        } catch (\Exception $e) {
            return response()->json(['message' => 'Failed to fetch tenants', 'error' => $e->getMessage()], 500);
        }
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:pm_tenants,email',
            'phone' => [
                'required',
                'string',
                'max:20',
                'regex:/^(\+\d{1,3}\s?)?(\(\d{3}\)|\d{3})[\s-]?\d{3}[\s-]?\d{4}$/' // Validates formats like (123) 456-7890, 123-456-7890, 1234567890, +1 123-456-7890
            ],
            'property_id' => 'required|exists:pm_properties,id',
            'unit_ids' => 'required|array',
            'unit_ids.*' => 'exists:pm_rooms,id',
            'rent_amount' => 'required|numeric|min:0',
            'move_in_date' => 'required|date',
            'lease_end_date' => 'required|date|after:move_in_date',
            'status' => 'required|in:active,inactive',
            'avatar' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048' 
        ], [
            'phone.regex' => 'The phone number format is invalid. Use formats like (123) 456-7890, 123-456-7890, or +1 123-456-7890.'
        ]);

        if ($validator->fails()) {
            return response()->json(['message' => 'Validation failed', 'errors' => $validator->errors()], 422);
        }

        try {
            $user = Auth::user();
            if (!$user) {
                \Log::error('No authenticated user found for creating tenant');
                return response()->json(['message' => 'Unauthorized'], 401);
            }
            DB::beginTransaction();

            $userId = Auth::id();
             $avatarPath = $request->hasFile('avatar')
                ? $request->file('avatar')->store('tenants', 'public')
                : 'tenants/tenant.jpeg';
            $tenant = Tenant::create([
                'name' => $request->name,
                'email' => $request->email,
                'mobile_no' => $request->phone,
                'property_id' => $request->property_id,
                'status' => $request->status,
                'photo' => $avatarPath,

                'user_id' => $userId,
                'created_by' => $userId,
                'updated_by' => $userId,
                'company_id' => $user->company_id,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            foreach ($request->unit_ids as $unitId) {
                $room = Unit::where('id', $unitId)
                    ->where('property_id', $request->property_id)
                    ->where('company_id', $user->company_id)
                    ->whereNull('deleted_at')
                    ->first();

                if (!$room) {
                    DB::rollBack();
                    return response()->json(['message' => 'Invalid unit or unit does not belong to the specified property'], 422);
                }

                TenantRoom::create([
                    'tenants_id' => $tenant->id,
                    'room_id' => $unitId,
                    'property_id' => $request->property_id,
                    'created_by' => $userId,
                    'updated_by' => $userId,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                $room->status = 'occupied';
                $room->save();
            }

            $moveInDate = Carbon::parse($request->move_in_date);
            $leaseEndDate = Carbon::parse($request->lease_end_date);
            $duration = $moveInDate->diffInMonths($leaseEndDate);

            TenantAgreement::create([
                'tenants_id' => $tenant->id,
                'agreement_date' => $request->move_in_date,
                'agreement_expiry' => $request->lease_end_date,
                'rent_amount' => $request->rent_amount,
                'duration' => $duration,
                'duration_unit' => 'months',
                'hike_percentage' => $request->hike_percentage ?? 0,
                'apply_gst' => $request->apply_gst ?? 0,
                'gst_percentage' => $request->gst_percentage ?? null,
                'gst_number' => $request->gst_number ?? null,
                'deposit_amount' => $request->deposit_amount ?? null,
                'auto_generate_invoice' => $request->auto_generate_invoice ?? null,
                'invoice_day' => $request->invoice_day ?? null,
                'invoice_month' => $request->invoice_month ?? null,
                'created_by' => $userId,
                'updated_by' => $userId,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            DB::commit();

            $tenant = Tenant::with(['rooms', 'agreement'])->find($tenant->id);
            return response()->json(['message' => 'Tenant created successfully', 'tenant' => $this->formatTenant($tenant)], 201);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['message' => 'Failed to create tenant', 'error' => $e->getMessage()], 500);
        }
    }

    public function show($id)
    {
        try {
            $user = Auth::user();
            if (!$user) {
                \Log::error('No authenticated user found for /api/tenants/' . $id);
                return response()->json(['message' => 'Unauthorized'], 401);
            }
            $tenant = Tenant::where('company_id', $user->company_id)
                        ->with(['rooms' => function ($query) {
                $query->whereNull('pm_tenants_rooms.deleted_at');
            }])
                ->whereNull('deleted_at')
                ->findOrFail($id);

            return response()->json($this->formatTenant($tenant), 200);
        } catch (\Exception $e) {
            return response()->json(['message' => 'Tenant not found', 'error' => $e->getMessage()], 404);
        }
    }

    public function update(Request $request, $id)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:pm_tenants,email,' . $id,
            'phone' => [
                'required',
                'string',
                'max:20',
                'regex:/^(\+\d{1,3}\s?)?(\(\d{3}\)|\d{3})[\s-]?\d{3}[\s-]?\d{4}$/' // Validates formats like (123) 456-7890, 123-456-7890, 1234567890, +1 123-456-7890
            ],
            'property_id' => 'required|exists:pm_properties,id',
            'unit_ids' => 'required|array',
            'unit_ids.*' => 'exists:pm_rooms,id',
            'rent_amount' => 'required|numeric|min:0',
            'move_in_date' => 'required|date',
            'lease_end_date' => 'required|date|after:move_in_date',
            'status' => 'required|in:active,inactive',
            'avatar' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048' 
        ], [
            'phone.regex' => 'The phone number format is invalid. Use formats like (123) 456-7890, 123-456-7890, or +1 123-456-7890.'
        ]);

        if ($validator->fails()) {
            return response()->json(['message' => 'Validation failed', 'errors' => $validator->errors()], 422);
        }

        try {
            $user = Auth::user();
            if (!$user) {
                \Log::error('No authenticated user found for updating tenant/' . $id);
                return response()->json(['message' => 'Unauthorized'], 401);
            }
            DB::beginTransaction();

            $tenant = Tenant::where('company_id', $user->company_id)
            ->whereNull('deleted_at')->findOrFail($id);
            $userId = Auth::id();
                $avatarPath = $tenant->photo;
            if ($request->hasFile('avatar')) {
                // Delete old avatar if it exists and is not the default
                if ($avatarPath && $avatarPath !== 'tenants/tenant.jpeg') {
                    Storage::disk('public')->delete($avatarPath);
                }
                $avatarPath = $request->file('avatar')->store('tenants', 'public');
            }

            $tenant->update([
                'name' => $request->name,
                'email' => $request->email,
                'mobile_no' => $request->phone,
                'property_id' => $request->property_id,
                'status' => $request->status,
                'photo' => $avatarPath,

                'updated_by' => $userId,
                'updated_at' => now(),
            ]);

            $previousUnitIds = TenantRoom::where('tenants_id', $tenant->id)
                ->whereNull('deleted_at')
                ->pluck('room_id')
                ->toArray();

            TenantRoom::where('tenants_id', $tenant->id)
                ->whereNull('deleted_at')
                ->update([
                    'deleted_at' => now(),
                    'deleted_by' => $userId,
                ]);

            foreach ($request->unit_ids as $unitId) {
                $room = Unit::where('id', $unitId)
                    ->where('property_id', $request->property_id)
                    ->where('company_id', $user->company_id)
                    ->whereNull('deleted_at')
                    ->first();

                if (!$room) {
                    DB::rollBack();
                    return response()->json(['message' => 'Invalid unit or unit does not belong to the specified property'], 422);
                }

                TenantRoom::create([
                    'tenants_id' => $tenant->id,
                    'room_id' => $unitId,
                    'property_id' => $request->property_id,
                    'created_by' => $userId,
                    'updated_by' => $userId,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                $room->status = 'occupied';
                $room->save();
            }

            $unitsToSetAvailable = array_diff($previousUnitIds, $request->unit_ids);
            Unit::whereIn('id', $unitsToSetAvailable)
                ->where('company_id', $user->company_id)
                ->whereNull('deleted_at')
                ->update(['status' => 'available']);

            $moveInDate = Carbon::parse($request->move_in_date);
            $leaseEndDate = Carbon::parse($request->lease_end_date);
            $duration = $moveInDate->diffInMonths($leaseEndDate);

            TenantAgreement::updateOrCreate(
                ['tenants_id' => $tenant->id],
                [
                    'agreement_date' => $request->move_in_date,
                    'agreement_expiry' => $request->lease_end_date,
                    'rent_amount' => $request->rent_amount,
                    'duration' => $duration,
                    'duration_unit' => 'months',
                    'hike_percentage' => $request->hike_percentage ?? 0,
                    'apply_gst' => $request->apply_gst ?? 0,
                    'gst_percentage' => $request->gst_percentage ?? null,
                    'gst_number' => $request->gst_number ?? null,
                    'deposit_amount' => $request->deposit_amount ?? null,
                    'auto_generate_invoice' => $request->auto_generate_invoice ?? null,
                    'invoice_day' => $request->invoice_day ?? null,
                    'invoice_month' => $request->invoice_month ?? null,
                    'updated_by' => $userId,
                    'updated_at' => now(),
                ]
            );

            DB::commit();

            $tenant = Tenant::with(['rooms', 'agreement'])->find($tenant->id);
            return response()->json(['message' => 'Tenant updated successfully', 'tenant' => $this->formatTenant($tenant)], 200);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['message' => 'Failed to update tenant', 'error' => $e->getMessage()], 500);
        }
    }

    /**
     * Delete a tenant (soft delete).
     */
    public function destroy($id)
    {
        try {
            $user = Auth::user();
            if (!$user) {
                \Log::error('No authenticated user found for deleting tenant/' . $id);
                return response()->json(['message' => 'Unauthorized'], 401);
            }

            DB::beginTransaction();

            $tenant = Tenant::where('company_id', $user->company_id)
            ->whereNull('deleted_at')->findOrFail($id);
            $userId = Auth::id();

            $tenant->update([
                'deleted_at' => now(),
                'deleted_by' => $userId,
            ]);

            $unitIds = TenantRoom::where('tenants_id', $id)
                ->whereNull('deleted_at')
                ->pluck('room_id')
                ->toArray();

            TenantRoom::where('tenants_id', $id)
                ->whereNull('deleted_at')
                ->update([
                    'deleted_at' => now(),
                    'deleted_by' => $userId,
                ]);

            Unit::whereIn('id', $unitIds)
                ->where('company_id', $user->company_id)
                ->whereNull('deleted_at')
                ->update(['status' => 'available']);

            DB::commit();
            return response()->json(['message' => 'Tenant deleted successfully'], 200);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['message' => 'Failed to delete tenant', 'error' => $e->getMessage()], 500);
        }
    }

    private function formatTenant($tenant)
    {
        $unitIds = $tenant->rooms->pluck('room_id')->toArray();
        $tenantAgreement = $tenant->agreement;

        return [
            'id' => $tenant->id,
            'name' => $tenant->name,
            'email' => $tenant->email,
            'phone' => $tenant->mobile_no,
            'propertyId' => $tenant->property_id,
            'unitIds' => $unitIds,
            'rentAmount' => $tenantAgreement->rent_amount ?? 0,
            'moveInDate' => $tenantAgreement->agreement_date ? Carbon::parse($tenantAgreement->agreement_date)->toISOString() : null,
            'leaseEndDate' => $tenantAgreement->agreement_expiry ? Carbon::parse($tenantAgreement->agreement_expiry)->toISOString() : null,
            'status' => $tenant->status,
            'avatar' => $tenant->photo,
        ];
    }
}