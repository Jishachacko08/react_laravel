<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\PmProperty;
use App\Models\Tenant;
use Carbon\Carbon;
use App\Models\Unit;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class PropertyController extends Controller
{
    // List all properties
    // public function index(Request $request)
    // {
    //     try {
    //         $user = Auth::user();
    //         if (!$user) {
    //             Log::error('No authenticated user found for /api/properties');
    //             return response()->json(['message' => 'Unauthorized'], 401);
    //         }

    //         $properties = PmProperty::where('company_id', $user->company_id)
    //             ->whereNull('deleted_at')
    //             ->get();

    //         return response()->json($properties, 200);
    //     } catch (\Throwable $e) {
    //         Log::error('Error fetching properties: ' . $e->getMessage());
    //         return response()->json(['message' => 'Failed to fetch properties'], 500);
    //     }
    // }

    // // Show a single property
    // public function show(Request $request, $id)
    // {
    //     try {
    //         $user = Auth::user();
    //         if (!$user) {
    //             Log::error('No authenticated user found for /api/properties/' . $id);
    //             return response()->json(['message' => 'Unauthorized'], 401);
    //         }

    //         $property = PmProperty::where('company_id', $user->company_id)
    //             ->where('id', $id)
    //             ->whereNull('deleted_at')
    //             ->firstOrFail();

    //         return response()->json($property, 200);
    //     } catch (\Throwable $e) {
    //         Log::error('Error fetching property: ' . $e->getMessage());
    //         return response()->json(['message' => 'Failed to fetch property'], 500);
    //     }
    // }


    public function index(Request $request)
    {
        try {
            $user = Auth::user();
            if (!$user) {
                Log::error('No authenticated user found for /api/properties');
                return response()->json(['message' => 'Unauthorized'], 401);
            }

            $properties = PmProperty::where('company_id', $user->company_id)
                ->whereNull('deleted_at')
                ->get()
                ->map(function ($property) {
                    return [
                        'id' => $property->id,
                        'name' => $property->name,
                        'address' => $property->address,
                        'building_no' => $property->building_no,
                        'type' => $property->type,
                        'rent' => $property->rent,
                        // Changed: Return properties/property.jpeg if image is null
                        'image' => $property->image ?: 'properties/property.jpeg',
                        'status' => $property->status,
                        'user_id' => $property->user_id,
                        'company_id' => $property->company_id,
                        'created_at' => $property->created_at,
                        'updated_at' => $property->updated_at,
                        'created_by' => $property->created_by,
                        'updated_by' => $property->updated_by,
                    ];
                });

            return response()->json($properties, 200);
        } catch (\Throwable $e) {
            Log::error('Error fetching properties: ' . $e->getMessage());
            return response()->json(['message' => 'Failed to fetch properties'], 500);
        }
    }

    // Show a single property
    public function show(Request $request, $id)
    {
        try {
            $user = Auth::user();
            if (!$user) {
                Log::error('No authenticated user found for /api/properties/' . $id);
                return response()->json(['message' => 'Unauthorized'], 401);
            }

            $property = PmProperty::where('company_id', $user->company_id)
                ->where('id', $id)
                ->whereNull('deleted_at')
                ->firstOrFail();

            return response()->json([
                'id' => $property->id,
                'name' => $property->name,
                'address' => $property->address,
                'building_no' => $property->building_no,
                'type' => $property->type,
                'rent' => $property->rent,
                // Changed: Return properties/property.jpeg if image is null
                'image' => $property->image ?: 'properties/property.jpeg',
                'status' => $property->status,
                'user_id' => $property->user_id,
                'company_id' => $property->company_id,
                'created_at' => $property->created_at,
                'updated_at' => $property->updated_at,
                'created_by' => $property->created_by,
                'updated_by' => $property->updated_by,
            ], 200);
        } catch (\Throwable $e) {
            Log::error('Error fetching property: ' . $e->getMessage());
            return response()->json(['message' => 'Failed to fetch property'], 500);
        }
    }



    public function store(Request $request)
    {
        $data = $request->validate([
            'name'      => 'required|string',
            'address'   => 'required|string',
            'building_no' => 'nullable|string',
            'type'      => 'required|string',
            'rent'      => 'nullable|numeric',
            'image'     => 'nullable|image|mimes:jpg,jpeg,png|max:2048',
            'status'    => 'required|string',

        ]);

        try {
            $user = Auth::user();
            if (!$user) {
                Log::error('No authenticated user found for creating property');
                return response()->json(['message' => 'Unauthorized'], 401);
            }

            $data['company_id'] = $user->company_id;
            $data['created_at'] = Carbon::now();
            $data['created_by'] = $user->id;
            $data['updated_at'] = Carbon::now();
            $data['updated_by'] = $user->id;
            $data['user_id'] = $user->id;

            if ($request->hasFile('image')) {
                $file = $request->file('image');
                $filename = time() . '_' . $file->getClientOriginalName();
                $path = $file->storeAs('properties', $filename, 'public');
                $data['image'] = $path; // Store 'properties/filename.jpg'
                Log::info('Image stored at: ' . $path);
            } else {
                Log::warning('No image file provided in request');
            }

            $property = PmProperty::create($data);

            return response()->json([
                'message' => 'Property created successfully',
                'property' => $property
            ], 201);
        } catch (\Throwable $e) {
            Log::error('Error creating property: ' . $e->getMessage());
            return response()->json(['message' => 'Failed to create property', 'error' => $e->getMessage()], 500);
        }
    }


    public function updates(Request $request, $id)
    {
        Log::info('--- START PROPERTY UPDATE ---');
        Log::info('Property ID: ' . $id);
        Log::info('Full request data:', $request->all());
        Log::info('Uploaded files:', $request->allFiles());

        try {
            $property = PmProperty::findOrFail($id);
            Log::info('Property found:', $property->toArray());

            // Validation rules
            $rules = [
                'name'    => 'required|string|max:255',
                'address' => 'required|string',
                'type'    => 'required|in:apartment,house,commercial',
                'rent'    => 'nullable|numeric',
                'status'  => 'required|in:available,occupied,maintenance',
                'image'   => 'nullable|image|mimes:jpg,jpeg,png|max:2048',
            ];

            // Validate request
            $validated = $request->validate($rules);
            Log::info('Validated data:', $validated);

            // Handle file upload if provided
            if ($request->hasFile('image')) {
                // Delete old image if exists
                if ($property->image) {
                    Storage::disk('public')->delete($property->image);
                }
                $file = $request->file('image');
                $filename = time() . '_' . $file->getClientOriginalName();
                $path = $file->storeAs('properties', $filename, 'public');
                $validated['image'] = $path; // Update with new image path
                Log::info('Image stored at: ' . $path);
            } else {
                // Retain existing image if no new image is provided
                $validated['image'] = $property->image;
                Log::info('No new image provided, retaining existing image: ' . $property->image);
            }

            // Update timestamps and user
            $validated['updated_at'] = Carbon::now();
            $validated['updated_by'] = Auth::id();

            // Update property
            $property->update($validated);
            Log::info('Property updated successfully:', $property->toArray());

            Log::info('--- END PROPERTY UPDATE ---');

            return response()->json([
                'message' => 'Property updated successfully.',
                'property' => $property
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            Log::error('Validation error updating property: ' . json_encode($e->errors()));
            return response()->json([
                'message' => 'Validation failed',
                'errors' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            Log::error('Update property error: ' . $e->getMessage());
            Log::error($e->getTraceAsString());
            return response()->json([
                'error' => 'Server error: ' . $e->getMessage()
            ], 500);
        }
    }
    public function update(Request $request, $id)
    {
        Log::info('--- START PROPERTY UPDATE ---');
        Log::info('Property ID: ' . $id);
        Log::info('Full request data:', $request->all());
        Log::info('Uploaded files:', $request->allFiles());

        try {
            $property = PmProperty::findOrFail($id);
            Log::info('Property found:', $property->toArray());

            // Check if property has units
            $hasUnits = Unit::where('property_id', $id)
                ->where('company_id', Auth::user()->company_id)
                ->whereNull('deleted_at')
                ->exists();

            $rules = [
                'name' => 'required|string|max:255',
                'address' => 'required|string',
                'type' => 'required|in:apartment,house,commercial',
                'status' => 'required|in:available,occupied,maintenance',
                'image' => 'nullable|image|mimes:jpg,jpeg,png|max:2048',
            ];

            // Only include rent in validation if no units exist
            if (!$hasUnits) {
                $rules['rent'] = 'required|numeric';
            }

            $validated = $request->validate($rules);
            Log::info('Validated data:', $validated);

            // If property has units, calculate rent from units
            if ($hasUnits) {
                $validated['rent'] = Unit::where('property_id', $id)
                    ->where('company_id', Auth::user()->company_id)
                    ->whereNull('deleted_at')
                    ->sum('rent');
                Log::info('Property has units, calculated rent: ' . $validated['rent']);
            }

            // Handle file upload if provided
            if ($request->hasFile('image')) {
                if ($property->image) {
                    Storage::disk('public')->delete($property->image);
                }
                $file = $request->file('image');
                $filename = time() . '_' . $file->getClientOriginalName();
                $path = $file->storeAs('properties', $filename, 'public');
                $validated['image'] = $path;
                Log::info('Image stored at: ' . $path);
            } else {
                $validated['image'] = $property->image;
                Log::info('No new image provided, retaining existing image: ' . $property->image);
            }

            $validated['updated_at'] = Carbon::now();
            $validated['updated_by'] = Auth::id();

            $property->update($validated);
            Log::info('Property updated successfully:', $property->toArray());

            return response()->json([
                'message' => 'Property updated successfully.',
                'property' => $property
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            Log::error('Validation error updating property: ' . json_encode($e->errors()));
            return response()->json([
                'message' => 'Validation failed',
                'errors' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            Log::error('Update property error: ' . $e->getMessage());
            Log::error($e->getTraceAsString());
            return response()->json([
                'error' => 'Server error: ' . $e->getMessage()
            ], 500);
        }
    }

    // Delete a property (soft delete)
    public function destroy($id)
    {
        try {
            $user = Auth::user();
            if (!$user) {
                Log::error('No authenticated user found for deleting property/' . $id);
                return response()->json(['message' => 'Unauthorized'], 401);
            }

            $property = PmProperty::where('company_id', $user->company_id)
                ->where('id', $id)
                ->whereNull('deleted_at')
                ->firstOrFail();

            $property->deleted_at = Carbon::now();
            $property->deleted_by = $user->id;
            $property->save();
            $property->delete();

            return response()->json(['message' => 'Property deleted successfully'], 200);
        } catch (\Throwable $e) {
            Log::error('Error deleting property: ' . $e->getMessage());
            return response()->json(['message' => 'Failed to delete property'], 500);
        }
    }
    public function getPropertiesByTenant($tenantId)
    {
        try {
            $user = Auth::user();
            if (!$user) {
                Log::error('No authenticated user found for /api/properties/tenant/' . $tenantId);
                return response()->json(['message' => 'Unauthorized'], 401);
            }

            // Fetch the tenant record, ensuring it belongs to the same company
            $tenant = Tenant::where('id', $tenantId)
                ->whereHas('property', function ($query) use ($user) {
                    $query->where('company_id', $user->company_id);
                })
                ->first();

            if (!$tenant) {
                return response()->json(['properties' => [], 'message' => 'Tenant not found or not associated with your company'], 404);
            }

            // Fetch the property associated with the tenant's property_id
            $property = PmProperty::where('id', $tenant->property_id)
                ->where('company_id', $user->company_id)
                ->whereNull('deleted_at')
                ->first();

            $properties = $property ? [
                [
                    'id' => (string) $property->id,
                    'name' => $property->name,
                    'tenant_id' => (string) $tenantId,
                ]
            ] : [];

            return response()->json(['properties' => $properties], 200);
        } catch (\Throwable $e) {
            Log::error('Error fetching properties by tenant: ' . $e->getMessage());
            return response()->json(['message' => 'Failed to load properties: ' . $e->getMessage()], 500);
        }
    }
}
