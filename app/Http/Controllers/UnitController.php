<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Unit;
use App\Models\PmProperty;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use App\Models\TenantAgreement;
use App\Models\Tenant;
use App\Models\TenantRoom;

use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;


class UnitController extends Controller
{
    public function index(Request $request)
    {
        try {
            $user = Auth::user();
            if (!$user) {
                Log::error('No authenticated user found for /api/units');
                return response()->json(['message' => 'Unauthorized'], 401);
            }

            $units = Unit::where('company_id', $user->company_id)
                ->whereNull('deleted_at')
                ->get()
                ->map(function ($unit) {
                    return [
                        'id' => $unit->id,
                        'property_id' => $unit->property_id,
                        'room_no' => $unit->room_no,
                        'room_name' => $unit->room_name,
                        'type' => $unit->type,
                        'rent' => $unit->rent,
                        'size' => $unit->size,
                        'status' => $unit->status,
                        'description' => $unit->description,
                        'amenities' => json_decode($unit->amenities, true) ?? [],
                        'created_at' => $unit->created_at->toISOString(),
                        'company_id' => $unit->company_id,
                    ];
                });

            return response()->json($units, 200);
        } catch (\Throwable $e) {
            Log::error('Error fetching units: ' . $e->getMessage());
            return response()->json(['message' => 'Failed to fetch units'], 500);
        }
    }
    //  private function updatePropertyRent($propertyId, $companyId)
    // {
    //     try {
    //         $totalRent = Unit::where('property_id', $propertyId)
    //             ->where('company_id', $companyId)
    //             ->whereNull('deleted_at')
    //             ->sum('rent');

    //         $property = PmProperty::where('id', $propertyId)
    //             ->where('company_id', $companyId)
    //             ->first();

    //         if ($property) {
    //             $property->rent = $totalRent;
    //             $property->updated_at = Carbon::now();
    //             $property->updated_by = Auth::id();
    //             $property->save();
    //             Log::info("Property ID {$propertyId} rent updated to {$totalRent}");
    //         }
    //     } catch (\Throwable $e) {
    //         Log::error("Error updating property rent for property ID {$propertyId}: " . $e->getMessage());
    //     }
    // }
    private function updatePropertyRent($propertyId, $companyId)
    {
        try {
            $units = Unit::where('property_id', $propertyId)
                ->where('company_id', $companyId)
                ->whereNull('deleted_at')
                ->get();
            $totalRent = $units->sum('rent');
            Log::info("Calculating rent for property ID {$propertyId}", [
                'units' => $units->toArray(),
                'totalRent' => $totalRent
            ]);

            $property = PmProperty::where('id', $propertyId)
                ->where('company_id', $companyId)
                ->first();

            if ($property) {
                $property->rent = $totalRent;
                $property->updated_at = Carbon::now();
                $property->updated_by = Auth::id();
                $property->save();
                Log::info("Property ID {$propertyId} rent updated to {$totalRent}");
            } else {
                Log::warning("Property ID {$propertyId} not found for company ID {$companyId}");
            }
        } catch (\Throwable $e) {
            Log::error("Error updating property rent for property ID {$propertyId}: " . $e->getMessage());
        }
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'property_id' => 'required|integer',
            'room_no' => 'nullable|string',
            'room_name' => 'nullable|string',
            'type' => 'required|string',
            'rent' => 'required|numeric',
            'size' => 'required|integer',
            'status' => 'required|string',
            'amenities' => 'nullable|string', // Accept JSON string
            'description' => 'nullable|string',
        ]);

        try {
            $user = Auth::user();
            if (!$user) {
                Log::error('No authenticated user found for creating unit');
                return response()->json(['message' => 'Unauthorized'], 401);
            }

            // Validate that the property belongs to the user's company
            $property = PmProperty::where('id', $validated['property_id'])
                ->where('company_id', $user->company_id)
                ->first();
            if (!$property) {
                return response()->json(['message' => 'Property not found or not associated with your company'], 403);
            }

            $validated['company_id'] = $user->company_id;
            $validated['user_id'] = $user->id;
            $validated['created_by'] = $user->id;
            $validated['updated_by'] = $user->id;

            // Validate that amenities is a valid JSON string and decodes to an array
            if ($validated['amenities']) {
                $amenitiesArray = json_decode($validated['amenities'], true);
                if (json_last_error() !== JSON_ERROR_NONE || !is_array($amenitiesArray)) {
                    return response()->json([
                        'message' => 'The amenities must be a valid JSON array.',
                        'errors' => ['amenities' => ['The amenities must be a valid JSON array.']],
                    ], 422);
                }
            } else {
                $validated['amenities'] = json_encode([]);
            }

            $unit = Unit::create($validated);
            $this->updatePropertyRent($validated['property_id'], $user->company_id);

            return response()->json(['unit' => $unit, 'message' => 'Unit created successfully'], 201);
        } catch (\Throwable $e) {
            Log::error('Error creating unit: ' . $e->getMessage());
            return response()->json(['message' => 'Failed to create unit'], 500);
        }
    }

    public function update_bkp(Request $request, $id)
    {
        try {
            $user = Auth::user();
            if (!$user) {
                Log::error('No authenticated user found for updating unit/' . $id);
                return response()->json(['message' => 'Unauthorized'], 401);
            }

            $unit = Unit::where('company_id', $user->company_id)
                ->where('id', $id)
                ->whereNull('deleted_at')
                ->firstOrFail();

            $validated = $request->validate([
                'property_id' => 'sometimes|integer|exists:pm_properties,id',
                'room_no' => 'nullable|string',
                'room_name' => 'nullable|string',
                'type' => 'sometimes|string',
                'rent' => 'sometimes|numeric',
                'size' => 'sometimes|integer',
                'status' => 'sometimes|string',
                'amenities' => 'nullable|array',
                'description' => 'nullable|string',
            ]);

            // Validate property_id if provided
            if (isset($validated['property_id'])) {
                $property = PmProperty::where('id', $validated['property_id'])
                    ->where('company_id', $user->company_id)
                    ->first();
                if (!$property) {
                    return response()->json(['message' => 'Property not found or not associated with your company'], 403);
                }
            }

            $validated['updated_by'] = $user->id;
            if (isset($validated['amenities'])) {
                $validated['amenities'] = json_encode($validated['amenities']);
            }

            $unit->update($validated);

            return response()->json(['unit' => $unit, 'message' => 'Unit updated successfully'], 200);
        } catch (\Throwable $e) {
            Log::error('Error updating unit: ' . $e->getMessage());
            return response()->json(['message' => 'Failed to update unit'], 500);
        }
    }
    public function update(Request $request, $id)
    {
        try {
            $user = Auth::user();
            if (!$user) {
                Log::error('No authenticated user found for updating unit/' . $id);
                return response()->json(['message' => 'Unauthorized'], 401);
            }

            $unit = Unit::where('company_id', $user->company_id)
                ->where('id', $id)
                ->whereNull('deleted_at')
                ->firstOrFail();

            $validated = $request->validate([
                'property_id' => 'sometimes|integer|exists:pm_properties,id',
                'room_no' => 'nullable|string',
                'room_name' => 'nullable|string',
                'type' => 'sometimes|string',
                'rent' => 'sometimes|numeric',
                'size' => 'sometimes|integer',
                'status' => 'sometimes|string',
                'amenities' => 'nullable|array',
                'description' => 'nullable|string',
            ]);

            // Validate property_id if provided
            if (isset($validated['property_id'])) {
                $property = PmProperty::where('id', $validated['property_id'])
                    ->where('company_id', $user->company_id)
                    ->first();
                if (!$property) {
                    return response()->json(['message' => 'Property not found or not associated with your company'], 403);
                }
            }

            // Start a transaction to ensure atomic updates
            DB::beginTransaction();

            $validated['updated_by'] = $user->id;
            if (isset($validated['amenities'])) {
                $validated['amenities'] = json_encode($validated['amenities']);
            }

            // Check if rent is being updated
            $oldRent = $unit->rent;
            $newRent = $validated['rent'] ?? $oldRent;

            // Update the unit
            $unit->update($validated);

            // If rent has changed, update TenantAgreement for associated tenants
            if (isset($validated['rent']) && $newRent != $oldRent) {
                // Find all TenantRoom records associated with this unit
                $tenantRooms = TenantRoom::where('room_id', $unit->id)
                    ->whereNull('deleted_at')
                    ->get();

                foreach ($tenantRooms as $tenantRoom) {
                    // Update the corresponding TenantAgreement
                    TenantAgreement::where('tenants_id', $tenantRoom->tenants_id)
                        ->update([
                            'rent_amount' => $newRent,
                            'updated_by' => $user->id,
                            'updated_at' => now(),
                        ]);
                }
            }
            $this->updatePropertyRent($unit->property_id, $user->company_id);
            DB::commit();

            return response()->json(['unit' => $unit, 'message' => 'Unit updated successfully'], 200);
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('Error updating unit: ' . $e->getMessage());
            return response()->json(['message' => 'Failed to update unit'], 500);
        }
    }

    public function destroy(Request $request, $id)
    {
        try {
            $user = Auth::user();
            if (!$user) {
                Log::error('No authenticated user found for deleting unit/' . $id);
                return response()->json(['message' => 'Unauthorized'], 401);
            }

            $unit = Unit::where('company_id', $user->company_id)
                ->where('id', $id)
                ->whereNull('deleted_at')
                ->firstOrFail();
            $propertyId = $unit->property_id;

            $unit->delete();
            $this->updatePropertyRent($propertyId, $user->company_id);
            return response()->json(['message' => 'Unit deleted successfully'], 200);
        } catch (\Throwable $e) {
            Log::error('Error deleting unit: ' . $e->getMessage());
            return response()->json(['message' => 'Failed to delete unit'], 500);
        }
    }
    public function getAvailableUnits(Request $request, $propertyId)
    {
        try {
            $user = Auth::user();
            if (!$user) {
                Log::error('No authenticated user found for /api/units/available/' . $propertyId);
                return response()->json(['message' => 'Unauthorized'], 401);
            }

            // Validate that the property belongs to the user's company
            $property = PmProperty::where('id', $propertyId)
                ->where('company_id', $user->company_id)
                ->first();
            if (!$property) {
                return response()->json(['message' => 'Property not found or not associated with your company'], 403);
            }

            $units = Unit::where('property_id', $propertyId)
                ->where('company_id', $user->company_id)
                ->where('status', 'available')
                ->whereNull('deleted_at')
                ->get()
                ->map(function ($unit) {
                    return [
                        'id' => $unit->id,
                        'property_id' => $unit->property_id,
                        'room_no' => $unit->room_no,
                        'room_name' => $unit->room_name,
                        'type' => $unit->type,
                        'rent' => $unit->rent,
                        'size' => $unit->size,
                        'status' => $unit->status,
                        'description' => $unit->description,
                        'amenities' => json_decode($unit->amenities, true) ?? [],
                        'created_at' => $unit->created_at->toISOString(),
                        'company_id' => $unit->company_id,
                    ];
                });

            return response()->json($units, 200);
        } catch (\Throwable $e) {
            Log::error('Error fetching available units: ' . $e->getMessage());
            return response()->json(['message' => 'Failed to fetch available units'], 500);
        }
    }

    /**
     * Get units by property
     */
    public function getByProperty(Request $request, $propertyId)
    {
        try {
            $user = Auth::user();
            if (!$user) {
                Log::error('No authenticated user found for /api/units/property/' . $propertyId);
                return response()->json(['message' => 'Unauthorized'], 401);
            }

            // Validate that the property belongs to the user's company
            $property = PmProperty::where('id', $propertyId)
                ->where('company_id', $user->company_id)
                ->first();
            if (!$property) {
                return response()->json(['message' => 'Property not found or not associated with your company'], 403);
            }

            $units = Unit::where('property_id', $propertyId)
                ->where('company_id', $user->company_id)
                ->whereNull('deleted_at')
                ->get()
                ->map(function ($unit) {
                    return [
                        'id' => $unit->id,
                        'property_id' => $unit->property_id,
                        'room_no' => $unit->room_no,
                        'room_name' => $unit->room_name,
                        'type' => $unit->type,
                        'rent' => $unit->rent,
                        'size' => $unit->size,
                        'status' => $unit->status,
                        'description' => $unit->description,
                        'amenities' => json_decode($unit->amenities, true) ?? [],
                        'created_at' => $unit->created_at->toISOString(),
                        'company_id' => $unit->company_id,
                    ];
                });

            return response()->json($units, 200);
        } catch (\Throwable $e) {
            Log::error('Error fetching units by property: ' . $e->getMessage());
            return response()->json(['message' => 'Failed to fetch units'], 500);
        }
    }
}
