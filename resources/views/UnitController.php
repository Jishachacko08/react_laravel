<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Unit;
use Illuminate\Support\Facades\Auth;

class UnitController extends Controller
{
    public function index()
    {
        return response()->json(Unit::all());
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
            'description' => 'required|string',
        ]);

        $validated['created_by'] = Auth::id();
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
            $validated['amenities'] = json_encode([]); // Default to empty array
        }

        $unit = Unit::create($validated);

        return response()->json(['unit' => $unit], 201);
    }

    public function update(Request $request, $id)
    {
        $unit = Unit::findOrFail($id);

        $validated = $request->validate([
            'room_no' => 'nullable|string',
            'room_name' => 'nullable|string',
            'type' => 'sometimes|string',
            'rent' => 'sometimes|numeric',
            'size' => 'sometimes|integer',
            'status' => 'sometimes|string',
            'amenities' => 'nullable|array',
            'description' => 'sometimes|string',
        ]);

        $validated['updated_by'] = Auth::id();
        if (isset($validated['amenities'])) {
            $validated['amenities'] = json_encode($validated['amenities']);
        }

        $unit->update($validated);

        return response()->json(['unit' => $unit]);
    }

    public function destroy($id)
    {
        $unit = Unit::findOrFail($id);
        $unit->delete();

        return response()->json(['message' => 'Unit deleted']);
    }
     public function getByProperty($propertyId)
    {
        try {
            $units = Unit::where('property_id', $propertyId)
                ->whereNull('deleted_at')
                ->get()
                ->map(function ($unit) {
                    return [
                        'id' => $unit->id,
                        'property_id' => $unit->property_id,
                        'room_no' => $unit->room_no,
                        'type' => $unit->type,
                        'rent' => $unit->rent,
                        'size' => $unit->size,
                        'status' => $unit->status,
                        'description' => $unit->description,
                        'amenities' => json_decode($unit->amenities, true) ?? [],
                        'created_at' => $unit->created_at->toISOString(),
                    ];
                });

            return response()->json($units, 200);
        } catch (\Exception $e) {
            return response()->json(['message' => 'Failed to fetch units', 'error' => $e->getMessage()], 500);
        }
    }
}
