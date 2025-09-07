<?php

namespace App\Http\Controllers;

use App\Models\UserSetting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Log;
use App\Models\PmProperty;
use App\Models\Tenant;
use App\Models\Unit;
use App\Models\Tax;
use App\Models\Collection;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;


class SettingsController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    public function getSettings()
    {
        $user = Auth::user();
        $settings = UserSetting::withTrashed()->firstOrCreate(
            ['user_id' => $user->id],
            [
                'country' => 'US',
                'currency' => 'USD',
                'date_format' => 'MM/DD/YYYY',
                'time_format' => '12',
                'timezone' => 'America/New_York',
                'language' => 'en',
                'theme' => 'light',
                'notifications_email' => true,
                'notifications_push' => true,
                'notifications_sms' => false,
                'notifications_reminders' => true,
                'notifications_payments' => true,
                'notifications_maintenance' => true,
                'privacy_profile_visibility' => 'private',
                'privacy_data_sharing' => false,
                'privacy_analytics' => true,
            ]
        );

        // Restore settings if soft-deleted
        if ($settings->trashed()) {
            $settings->restore();
        }

        return response()->json([
            'country' => $settings->country,
            'currency' => $settings->currency,
            'dateFormat' => $settings->date_format,
            'timeFormat' => $settings->time_format,
            'timezone' => $settings->timezone,
            'language' => $settings->language,
            'theme' => $settings->theme,
            'notifications' => [
                'email' => $settings->notifications_email,
                'push' => $settings->notifications_push,
                'sms' => $settings->notifications_sms,
                'reminders' => $settings->notifications_reminders,
                'payments' => $settings->notifications_payments,
                'maintenance' => $settings->notifications_maintenance,
            ],
            'privacy' => [
                'profileVisibility' => $settings->privacy_profile_visibility,
                'dataSharing' => $settings->privacy_data_sharing,
                'analytics' => $settings->privacy_analytics,
            ],
        ]);
    }

    public function updateSettings(Request $request)
    {
        $user = Auth::user();

        $validator = Validator::make($request->all(), [
            'country' => 'required|string|size:2',
            'currency' => 'required|string|size:3',
            'dateFormat' => 'required|string|in:MM/DD/YYYY,DD/MM/YYYY,YYYY-MM-DD,DD MMM YYYY',
            'timeFormat' => 'required|string|in:12,24',
            'timezone' => 'required|string|timezone',
            'language' => 'required|string|size:2',
            'theme' => 'required|string|in:light,dark,auto',
            'notifications.email' => 'required|boolean',
            'notifications.push' => 'required|boolean',
            'notifications.sms' => 'required|boolean',
            'notifications.reminders' => 'required|boolean',
            'notifications.payments' => 'required|boolean',
            'notifications.maintenance' => 'required|boolean',
            'privacy.profileVisibility' => 'required|string|in:private,team,public',
            'privacy.dataSharing' => 'required|boolean',
            'privacy.analytics' => 'required|boolean',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $settings = UserSetting::where('user_id', $user->id)->firstOrFail();

        $settings->update([
            'country' => $request->country,
            'currency' => $request->currency,
            'date_format' => $request->dateFormat,
            'time_format' => $request->timeFormat,
            'timezone' => $request->timezone,
            'language' => $request->language,
            'theme' => $request->theme,
            'notifications_email' => $request->notifications['email'],
            'notifications_push' => $request->notifications['push'],
            'notifications_sms' => $request->notifications['sms'],
            'notifications_reminders' => $request->notifications['reminders'],
            'notifications_payments' => $request->notifications['payments'],
            'notifications_maintenance' => $request->notifications['maintenance'],
            'privacy_profile_visibility' => $request->privacy['profileVisibility'],
            'privacy_data_sharing' => $request->privacy['dataSharing'],
            'privacy_analytics' => $request->privacy['analytics'],
            'created_by' => $user->id,
            'updated_by' => $user->id,
        
        ]);

        return response()->json(['message' => 'Settings updated successfully']);
    }

    // public function downloadData()
    // {
    //     $user = Auth::user();
    //     $settings = UserSetting::where('user_id', $user->id)->firstOrFail();

    //     $data = [
    //         'settings' => $settings->toArray(),
    //         // Add other user-related data here
    //     ];

    //     $json = json_encode($data, JSON_PRETTY_PRINT);
    //     $fileName = 'user_data_' . $user->id . '_' . now()->format('YmdHis') . '.json';

    //     return response($json)
    //         ->header('Content-Type', 'application/json')
    //         ->header('Content-Disposition', 'attachment; filename="' . $fileName . '"');
    // }

     
    public function deleteAccount()
    {
        try {
            $user = Auth::user();
            if (!$user) {
                Log::error('No authenticated user found for account deletion');
                return response()->json(['message' => 'Unauthorized'], 401);
            }

            $companyId = $user->company_id;
            if (!$companyId) {
                Log::error('No company ID found for user', ['user_id' => $user->id]);
                return response()->json(['message' => 'Company ID not found'], 400);
            }

            // Soft delete related data
            UserSetting::where('user_id', $user->id)->update([
                'deleted_by' => $user->id,
                'deleted_at' => now(),
            ]);

            PmProperty::where('company_id', $companyId)->update([
                'deleted_by' => $user->id,
                'deleted_at' => now(),
            ]);

            Tenant::where('company_id', $companyId)->update([
                'deleted_by' => $user->id,
                'deleted_at' => now(),
            ]);

            Unit::where('company_id', $companyId)->update([
                'deleted_by' => $user->id,
                'deleted_at' => now(),
            ]);

            Tax::where('company_id', $companyId)->update([
                'deleted_by' => $user->id,
                'deleted_at' => now(),
            ]);

            Collection::where('company_id', $companyId)->update([
                'deleted_by' => $user->id,
                'deleted_at' => now(),
            ]);

            // Soft delete the user
            $user->deleted_by = $user->id;
            $user->deleted_at = now();
            $user->save();

            Log::info('Account and associated data soft deleted successfully', [
                'user_id' => $user->id,
                'company_id' => $companyId,
            ]);

            return response()->json(['message' => 'Account and associated data soft deleted successfully']);
        } catch (\Throwable $e) {
            Log::error('Error soft deleting account: ' . $e->getMessage(), [
                'user_id' => $user->id ?? 'N/A',
                'company_id' => $companyId ?? 'N/A',
                'trace' => $e->getTraceAsString(),
            ]);
            return response()->json(['message' => 'Failed to soft delete account'], 500);
        }
    }
    // In app/Http/Controllers/SettingsController.php
public function getNotifications()
{
    $user = Auth::user();
    $notifications = $user->notifications()
        ->where('type', 'App\Notifications\PaymentStatusNotification')
        ->get()
        ->map(function ($notification) {
            return [
                'id' => $notification->id,
                'message' => $notification->data['message'] ?? 'Payment status updated',
                'created_at' => $notification->created_at,
                'read_at' => $notification->read_at,
            ];
        });

    return response()->json($notifications);
}


    public function downloadData_bkp(Request $request)
    {
        try {
            $user = Auth::user();
            if (!$user) {
                \Log::error('No authenticated user found for /api/download-data');
                return response()->json(['message' => 'Unauthorized'], 401);
            }

            // Fetch data for the user's company
            $companyId = $user->company_id;

            // Fetch properties
            $properties = PmProperty::where('company_id', $companyId)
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
                        'image' => $property->image ?: 'properties/property.jpeg',
                        'status' => $property->status,
                        'user_id' => $property->user_id,
                        'created_at' => $property->created_at->toISOString(),
                        'updated_at' => $property->updated_at->toISOString(),
                        'created_by' => $property->created_by,
                        'updated_by' => $property->updated_by,
                    ];
                });

            // Fetch tenants
            $tenants = Tenant::where('company_id', $companyId)
                ->whereNull('deleted_at')
                ->get()
                ->map(function ($tenant) {
                    return [
                        'id' => $tenant->id,
                        'name' => $tenant->name,
                        'email' => $tenant->email,
                        'phone' => $tenant->phone,
                        'property_id' => $tenant->property_id,
                        'status' => $tenant->status,
                        'created_at' => $tenant->created_at->toISOString(),
                        'updated_at' => $tenant->updated_at->toISOString(),
                        'created_by' => $tenant->created_by,
                        'updated_by' => $tenant->updated_by,
                    ];
                });

            // Fetch units
            $units = Unit::where('company_id', $companyId)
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
                        'updated_at' => $unit->updated_at->toISOString(),
                        'created_by' => $unit->created_by,
                        'updated_by' => $unit->updated_by,
                    ];
                });

            // Fetch taxes
            $taxes = Tax::where('company_id', $companyId)
                ->whereNull('deleted_at')
                ->get()
                ->map(function ($tax) {
                    $taxTypeMap = [
                        1 => 'property',
                        2 => 'income',
                        3 => 'other',
                    ];
                    return [
                        'id' => (string) $tax->id,
                        'property_id' => (string) $tax->property_id,
                        'type' => $taxTypeMap[$tax->tax_type] ?? 'other',
                        'amount' => (int) $tax->tax_amount,
                        'due_date' => $tax->payment_date->toISOString(),
                        'paid_date' => $tax->status === 'paid' ? $tax->payment_date->toISOString() : null,
                        'status' => $tax->status ?? 'pending',
                        'description' => $tax->description ?? '',
                        'created_at' => $tax->created_at->toISOString(),
                        'updated_at' => $tax->updated_at->toISOString(),
                        'created_by' => $tax->created_by,
                        'updated_by' => $tax->updated_by,
                    ];
                });

            // Fetch collections
            $collections = Collection::where('company_id', $companyId)
                ->whereNull('deleted_at')
                ->get()
                ->map(function ($collection) {
                    $paymentStatusMap = [
                        0 => 'pending',
                        1 => 'paid',
                        2 => 'overdue',
                    ];
                    $paymentModeMap = [
                        1 => 'cash',
                        2 => 'cheque',
                        3 => 'neft',
                        4 => 'rtgs',
                    ];
                    return [
                        'id' => $collection->id,
                        'tenant_id' => $collection->tenants_id,
                        'property_id' => $collection->property_id,
                        'agreement_id' => $collection->agreement_id,
                        'amount' => $collection->rent_amount,
                        'due_date' => $collection->due_date ? $collection->due_date->toISOString() : null,
                        'paid_date' => $collection->payment_date ? $collection->payment_date->toISOString() : null,
                        'status' => $paymentStatusMap[$collection->payment_status] ?? 'pending',
                        'method' => $paymentModeMap[$collection->payment_mode] ?? 'neft',
                        'notes' => $collection->ref_no,
                        'created_at' => $collection->created_at->toISOString(),
                        'updated_at' => $collection->updated_at->toISOString(),
                        'created_by' => $collection->created_by,
                        'updated_by' => $collection->updated_by,
                    ];
                });

            // Fetch users
            $users = User::where('company_id', $companyId)
                ->whereNull('deleted_at')
                ->get()
                ->map(function ($user) {
                    $role = match ($user->user_type) {
                        1 => 'admin',
                        2 => 'property_manager',
                        default => 'user',
                    };
                    return [
                        'id' => $user->id,
                        'name' => $user->name,
                        'email' => $user->email,
                        'username' => $user->username,
                        'role' => $role,
                        'avatar' => $user->image ?: 'user/default.jpeg',
                        'created_at' => $user->created_at->toISOString(),
                        'updated_at' => $user->updated_at->toISOString(),
                        'last_login' => $user->last_login ? $user->last_login->toISOString() : null,
                        'status' => $user->status,
                        'company_id' => $user->company_id,
                    ];
                });

            // Compile the data
            $data = [
                'company_id' => $companyId,
                'user_id' => $user->id,
                'properties' => $properties,
                'tenants' => $tenants,
                'units' => $units,
                'taxes' => $taxes,
                'collections' => $collections,
                'users' => $users,
                'exported_at' => now()->toISOString(),
            ];

            // Generate JSON content
            $json = json_encode($data, JSON_PRETTY_PRINT);
            $fileName = 'company_data_' . $companyId . '_' . now()->format('YmdHis') . '.json';

            // Log the export action
            \Log::info('Data exported for company_id: ' . $companyId, [
                'user_id' => $user->id,
                'file_name' => $fileName,
                'property_count' => $properties->count(),
                'tenant_count' => $tenants->count(),
                'unit_count' => $units->count(),
                'tax_count' => $taxes->count(),
                'collection_count' => $collections->count(),
                'user_count' => $users->count(),
            ]);

            // Return the JSON file as a download
            return response($json)
                ->header('Content-Type', 'application/json')
                ->header('Content-Disposition', 'attachment; filename="' . $fileName . '"');
        } catch (\Throwable $e) {
            \Log::error('Error exporting data: ' . $e->getMessage(), [
                'user_id' => $user->id ?? null,
                'company_id' => $companyId ?? null,
                'trace' => $e->getTraceAsString(),
            ]);
            return response()->json(['message' => 'Failed to export data: ' . $e->getMessage()], 500);
        }
    }


       public function downloadData(Request $request)
    {
        try {
            // Fetch authenticated user
            $user = Auth::user();
            if (!$user) {
                Log::error('No authenticated user found for /api/download-data');
                return response()->json(['message' => 'Unauthorized'], 401);
            }

            // Ensure $user is an object and extract company_id safely
            $companyId = is_array($user) ? ($user['company_id'] ?? null) : ($user->company_id ?? null);
            if (!$companyId) {
                Log::error('No company ID found for user', ['user' => json_encode($user)]);
                return response()->json(['message' => 'Company ID not found'], 400);
            }

            // Fetch properties
            $properties = PmProperty::where('company_id', $companyId)
                ->whereNull('deleted_at')
                ->get()
                ->map(function ($property, $index) {
                    if (!is_object($property)) {
                        Log::error('Invalid property data detected at index ' . $index, [
                            'data' => json_encode($property),
                            'type' => gettype($property)
                        ]);
                        return null;
                    }
                    return [
                        'id' => (string) ($property->id ?? 'N/A'),
                        'name' => $property->name ?? 'N/A',
                        'address' => $property->address ?? 'N/A',
                        'building_no' => $property->building_no ?? 'N/A',
                        'type' => $property->type ?? 'N/A',
                        'rent' => $property->rent ?? 0,
                        'image' => $property->image ?: 'properties/property.jpeg',
                        'status' => $property->status ?? 'N/A',
                        'user_id' => (string) ($property->user_id ?? 'N/A'),
                        'created_at' => $property->created_at ? $property->created_at->toISOString() : 'N/A',
                        'updated_at' => $property->updated_at ? $property->updated_at->toISOString() : 'N/A',
                        'created_by' => (string) ($property->created_by ?? 'N/A'),
                        'updated_by' => (string) ($property->updated_by ?? 'N/A'),
                    ];
                })->filter(fn($item) => is_array($item) && isset($item['id']))->values();
            Log::debug('Properties data:', ['count' => $properties->count(), 'sample' => $properties->first()]);

            // Fetch tenants
            $tenants = Tenant::where('company_id', $companyId)
                ->whereNull('deleted_at')
                ->get()
                ->map(function ($tenant, $index) {
                    if (!is_object($tenant)) {
                        Log::error('Invalid tenant data detected at index ' . $index, [
                            'data' => json_encode($tenant),
                            'type' => gettype($tenant)
                        ]);
                        return null;
                    }
                    return [
                        'id' => (string) ($tenant->id ?? 'N/A'),
                        'name' => $tenant->name ?? 'N/A',
                        'email' => $tenant->email ?? 'N/A',
                        'phone' => $tenant->phone ?? 'N/A',
                        'property_id' => (string) ($tenant->property_id ?? 'N/A'),
                        'status' => $tenant->status ?? 'N/A',
                        'created_at' => $tenant->created_at ? $tenant->created_at->toISOString() : 'N/A',
                        'updated_at' => $tenant->updated_at ? $tenant->updated_at->toISOString() : 'N/A',
                        'created_by' => (string) ($tenant->created_by ?? 'N/A'),
                        'updated_by' => (string) ($tenant->updated_by ?? 'N/A'),
                    ];
                })->filter(fn($item) => is_array($item) && isset($item['id']))->values();
            Log::debug('Tenants data:', ['count' => $tenants->count(), 'sample' => $tenants->first()]);

            // Fetch units
            $units = Unit::where('company_id', $companyId)
                ->whereNull('deleted_at')
                ->get()
                ->map(function ($unit, $index) {
                    if (!is_object($unit)) {
                        Log::error('Invalid unit data detected at index ' . $index, [
                            'data' => json_encode($unit),
                            'type' => gettype($unit)
                        ]);
                        return null;
                    }
                    return [
                        'id' => (string) ($unit->id ?? 'N/A'),
                        'property_id' => (string) ($unit->property_id ?? 'N/A'),
                        'room_no' => $unit->room_no ?? 'N/A',
                        'room_name' => $unit->room_name ?? 'N/A',
                        'type' => $unit->type ?? 'N/A',
                        'rent' => $unit->rent ?? 0,
                        'size' => $unit->size ?? 'N/A',
                        'status' => $unit->status ?? 'N/A',
                        'description' => $unit->description ?? 'N/A',
                        'amenities' => json_decode($unit->amenities, true) ?? [],
                        'created_at' => $unit->created_at ? $unit->created_at->toISOString() : 'N/A',
                        'updated_at' => $unit->updated_at ? $unit->updated_at->toISOString() : 'N/A',
                        'created_by' => (string) ($unit->created_by ?? 'N/A'),
                        'updated_by' => (string) ($unit->updated_by ?? 'N/A'),
                    ];
                })->filter(fn($item) => is_array($item) && isset($item['id']))->values();
            Log::debug('Units data:', ['count' => $units->count(), 'sample' => $units->first()]);

            // Fetch taxes
            $taxes = Tax::where('company_id', $companyId)
                ->whereNull('deleted_at')
                ->get()
                ->map(function ($tax, $index) {
                    if (!is_object($tax)) {
                        Log::error('Invalid tax data detected at index ' . $index, [
                            'data' => json_encode($tax),
                            'type' => gettype($tax)
                        ]);
                        return null;
                    }
                    $taxTypeMap = [
                        1 => 'property',
                        2 => 'income',
                        3 => 'other',
                    ];
                    return [
                        'id' => (string) ($tax->id ?? 'N/A'),
                        'property_id' => (string) ($tax->property_id ?? 'N/A'),
                        'type' => $taxTypeMap[$tax->tax_type] ?? 'other',
                        'amount' => (int) ($tax->tax_amount ?? 0),
                        'due_date' => $tax->payment_date ? $tax->payment_date->toISOString() : 'N/A',
                        'paid_date' => $tax->status === 'paid' && $tax->payment_date ? $tax->payment_date->toISOString() : 'N/A',
                        'status' => $tax->status ?? 'pending',
                        'description' => $tax->description ?? 'N/A',
                        'created_at' => $tax->created_at ? $tax->created_at->toISOString() : 'N/A',
                        'updated_at' => $tax->updated_at ? $tax->updated_at->toISOString() : 'N/A',
                        'created_by' => (string) ($tax->created_by ?? 'N/A'),
                        'updated_by' => (string) ($tax->updated_by ?? 'N/A'),
                    ];
                })->filter(fn($item) => is_array($item) && isset($item['id']))->values();
            Log::debug('Taxes data:', ['count' => $taxes->count(), 'sample' => $taxes->first()]);

            // Fetch collections
            $collections = Collection::where('company_id', $companyId)
                ->whereNull('deleted_at')
                ->get()
                ->map(function ($collection, $index) {
                    if (!is_object($collection)) {
                        Log::error('Invalid collection data detected at index ' . $index, [
                            'data' => json_encode($collection),
                            'type' => gettype($collection)
                        ]);
                        return null;
                    }
                    $paymentStatusMap = [
                        0 => 'pending',
                        1 => 'paid',
                        2 => 'overdue',
                    ];
                    $paymentModeMap = [
                        1 => 'cash',
                        2 => 'cheque',
                        3 => 'neft',
                        4 => 'rtgs',
                    ];
                    return [
                        'id' => (string) ($collection->id ?? 'N/A'),
                        'tenant_id' => (string) ($collection->tenants_id ?? 'N/A'),
                        'property_id' => (string) ($collection->property_id ?? 'N/A'),
                        'agreement_id' => (string) ($collection->agreement_id ?? 'N/A'),
                        'amount' => $collection->rent_amount ?? 0,
                        'due_date' => $collection->due_date ? $collection->due_date->toISOString() : 'N/A',
                        'paid_date' => $collection->payment_date ? $collection->payment_date->toISOString() : 'N/A',
                        'status' => $paymentStatusMap[$collection->payment_status] ?? 'pending',
                        'method' => $paymentModeMap[$collection->payment_mode] ?? 'neft',
                        'notes' => $collection->ref_no ?? 'N/A',
                        'created_at' => $collection->created_at ? $collection->created_at->toISOString() : 'N/A',
                        'updated_at' => $collection->updated_at ? $collection->updated_at->toISOString() : 'N/A',
                        'created_by' => (string) ($collection->created_by ?? 'N/A'),
                        'updated_by' => (string) ($collection->updated_by ?? 'N/A'),
                    ];
                })->filter(fn($item) => is_array($item) && isset($item['id']))->values();
            Log::debug('Collections data:', ['count' => $collections->count(), 'sample' => $collections->first()]);

            // Fetch users
            $users = User::where('company_id', $companyId)
                ->whereNull('deleted_at')
                ->get()
                ->map(function ($user, $index) {
                    if (!is_object($user)) {
                        Log::error('Invalid user data detected at index ' . $index, [
                            'data' => json_encode($user),
                            'type' => gettype($user)
                        ]);
                        return null;
                    }
                    $role = match ($user->user_type) {
                        1 => 'admin',
                        2 => 'property_manager',
                        default => 'user',
                    };
                    return [
                        'id' => (string) ($user->id ?? 'N/A'),
                        'name' => $user->name ?? 'N/A',
                        'email' => $user->email ?? 'N/A',
                        'username' => $user->username ?? 'N/A',
                        'role' => $role,
                        'avatar' => $user->image ?: 'user/default.jpeg',
                        'created_at' => $user->created_at ? $user->created_at->toISOString() : 'N/A',
                        'updated_at' => $user->updated_at ? $user->updated_at->toISOString() : 'N/A',
                        'last_login' => $user->last_login ? $user->last_login->toISOString() : 'N/A',
                        'status' => (string) ($user->status ?? 'N/A'),
                        'company_id' => $user->company_id ?? 'N/A',
                    ];
                })->filter(fn($item) => is_array($item) && isset($item['id']))->values();
            Log::debug('Users data:', ['count' => $users->count(), 'sample' => $users->first()]);

            // Log raw collections for debugging
            Log::debug('Raw collections before validation:', [
                'properties' => $properties->toArray(),
                'tenants' => $tenants->toArray(),
                'units' => $units->toArray(),
                'taxes' => $taxes->toArray(),
                'collections' => $collections->toArray(),
                'users' => $users->toArray(),
            ]);

            // Validate data consistency
            $validPropertyIds = $properties->pluck('id')->filter()->toArray();
            $validTenantIds = $tenants->pluck('id')->filter()->toArray();
            $invalidTenants = $tenants->filter(fn($tenant) => is_array($tenant) && $tenant['property_id'] !== 'N/A' && !in_array($tenant['property_id'], $validPropertyIds));
            $invalidUnits = $units->filter(fn($unit) => is_array($unit) && $unit['property_id'] !== 'N/A' && !in_array($unit['property_id'], $validPropertyIds));
            $invalidTaxes = $taxes->filter(fn($tax) => is_array($tax) && $tax['property_id'] !== 'N/A' && !in_array($tax['property_id'], $validPropertyIds));
            $invalidCollections = $collections->filter(fn($collection) => is_array($collection) && (($collection['property_id'] !== 'N/A' && !in_array($collection['property_id'], $validPropertyIds)) || ($collection['tenant_id'] !== 'N/A' && !in_array($collection['tenant_id'], $validTenantIds))));

            // Log invalid references
            $invalidTenantIds = $invalidTenants->filter(fn($item) => is_array($item) && isset($item['id']))->pluck('id')->toArray();
            $invalidUnitIds = $invalidUnits->filter(fn($item) => is_array($item) && isset($item['id']))->pluck('id')->toArray();
            $invalidTaxIds = $invalidTaxes->filter(fn($item) => is_array($item) && isset($item['id']))->pluck('id')->toArray();
            $invalidCollectionIds = $invalidCollections->filter(fn($item) => is_array($item) && isset($item['id']))->pluck('id')->toArray();
            Log::warning('Invalid references detected', [
                'invalid_tenants' => $invalidTenantIds,
                'invalid_units' => $invalidUnitIds,
                'invalid_taxes' => $invalidTaxIds,
                'invalid_collections' => $invalidCollectionIds,
            ]);

            // Filter out invalid references
            $tenants = $tenants->filter(fn($tenant) => is_array($tenant) && ($tenant['property_id'] === 'N/A' || in_array($tenant['property_id'], $validPropertyIds)));
            $units = $units->filter(fn($unit) => is_array($unit) && ($unit['property_id'] === 'N/A' || in_array($unit['property_id'], $validPropertyIds)));
            $taxes = $taxes->filter(fn($tax) => is_array($tax) && ($tax['property_id'] === 'N/A' || in_array($tax['property_id'], $validPropertyIds)));
            $collections = $collections->filter(fn($collection) => is_array($collection) && ($collection['property_id'] === 'N/A' || in_array($collection['property_id'], $validPropertyIds)) && ($collection['tenant_id'] === 'N/A' || in_array($collection['tenant_id'], $validTenantIds)));

            // Generate HTML for PDF
            $html = '<!DOCTYPE html><html><head><title>Company Data Export</title>';
            $html .= '<style>table {width: 100%; border-collapse: collapse; margin-bottom: 20px;}';
            $html .= 'th, td {border: 1px solid black; padding: 8px; text-align: left; font-size: 12px;}';
            $html .= 'th {background-color: #f2f2f2;} h1 {text-align: center;} h2 {margin-top: 20px;}';
            $html .= 'p {margin: 5px 0;} body {font-family: Arial, sans-serif;}</style></head><body>';
            $html .= '<h1>Company Data Export</h1>';
            $html .= '<p><strong>Company ID:</strong> ' . htmlspecialchars($companyId) . '</p>';
            $html .= '<p><strong>Exported at:</strong> ' . now()->format('Y-m-d H:i:s') . '</p>';

            // Properties Table
            $html .= '<h2>Properties</h2>';
            if ($properties->isEmpty()) {
                $html .= '<p>No properties found.</p>';
            } else {
                $html .= '<table><tr><th>ID</th><th>Name</th><th>Address</th><th>Type</th><th>Rent</th><th>Status</th><th>Created At</th><th>Updated At</th></tr>';
                foreach ($properties as $property) {
                    if (!is_array($property) || !isset($property['id'])) {
                        Log::error('Non-array or invalid property detected in PDF generation', ['property' => json_encode($property)]);
                        continue;
                    }
                    $html .= sprintf(
                        '<tr><td>%s</td><td>%s</td><td>%s</td><td>%s</td><td>%s</td><td>%s</td><td>%s</td><td>%s</td></tr>',
                        htmlspecialchars($property['id'] ?? 'N/A'),
                        htmlspecialchars($property['name'] ?? 'N/A'),
                        htmlspecialchars($property['address'] ?? 'N/A'),
                        htmlspecialchars($property['type'] ?? 'N/A'),
                        htmlspecialchars($property['rent'] ?? '0'),
                        htmlspecialchars($property['status'] ?? 'N/A'),
                        htmlspecialchars($property['created_at'] ?? 'N/A'),
                        htmlspecialchars($property['updated_at'] ?? 'N/A')
                    );
                }
                $html .= '</table>';
            }

            // Tenants Table
            $html .= '<h2>Tenants</h2>';
            if ($tenants->isEmpty()) {
                $html .= '<p>No tenants found.</p>';
            } else {
                $html .= '<table><tr><th>ID</th><th>Name</th><th>Email</th><th>Property ID</th><th>Status</th><th>Created At</th><th>Updated At</th></tr>';
                foreach ($tenants as $tenant) {
                    if (!is_array($tenant) || !isset($tenant['id'])) {
                        Log::error('Non-array or invalid tenant detected in PDF generation', ['tenant' => json_encode($tenant)]);
                        continue;
                    }
                    $html .= sprintf(
                        '<tr><td>%s</td><td>%s</td><td>%s</td><td>%s</td><td>%s</td><td>%s</td><td>%s</td></tr>',
                        htmlspecialchars($tenant['id'] ?? 'N/A'),
                        htmlspecialchars($tenant['name'] ?? 'N/A'),
                        htmlspecialchars($tenant['email'] ?? 'N/A'),
                        htmlspecialchars($tenant['property_id'] ?? 'N/A'),
                        htmlspecialchars($tenant['status'] ?? 'N/A'),
                        htmlspecialchars($tenant['created_at'] ?? 'N/A'),
                        htmlspecialchars($tenant['updated_at'] ?? 'N/A')
                    );
                }
                $html .= '</table>';
            }

            // Units Table
            $html .= '<h2>Units</h2>';
            if ($units->isEmpty()) {
                $html .= '<p>No units found.</p>';
            } else {
                $html .= '<table><tr><th>ID</th><th>Property ID</th><th>Room No</th><th>Type</th><th>Rent</th><th>Size</th><th>Status</th><th>Created At</th><th>Updated At</th></tr>';
                foreach ($units as $unit) {
                    if (!is_array($unit) || !isset($unit['id'])) {
                        Log::error('Non-array or invalid unit detected in PDF generation', ['unit' => json_encode($unit)]);
                        continue;
                    }
                    $html .= sprintf(
                        '<tr><td>%s</td><td>%s</td><td>%s</td><td>%s</td><td>%s</td><td>%s</td><td>%s</td><td>%s</td><td>%s</td></tr>',
                        htmlspecialchars($unit['id'] ?? 'N/A'),
                        htmlspecialchars($unit['property_id'] ?? 'N/A'),
                        htmlspecialchars($unit['room_no'] ?? 'N/A'),
                        htmlspecialchars($unit['type'] ?? 'N/A'),
                        htmlspecialchars($unit['rent'] ?? '0'),
                        htmlspecialchars($unit['size'] ?? 'N/A'),
                        htmlspecialchars($unit['status'] ?? 'N/A'),
                        htmlspecialchars($unit['created_at'] ?? 'N/A'),
                        htmlspecialchars($unit['updated_at'] ?? 'N/A')
                    );
                }
                $html .= '</table>';
            }

            // Taxes Table
            $html .= '<h2>Taxes</h2>';
            if ($taxes->isEmpty()) {
                $html .= '<p>No taxes found.</p>';
            } else {
                $html .= '<table><tr><th>ID</th><th>Property ID</th><th>Type</th><th>Amount</th><th>Due Date</th><th>Status</th><th>Description</th></tr>';
                foreach ($taxes as $tax) {
                    if (!is_array($tax) || !isset($tax['id'])) {
                        Log::error('Non-array or invalid tax detected in PDF generation', ['tax' => json_encode($tax)]);
                        continue;
                    }
                    $html .= sprintf(
                        '<tr><td>%s</td><td>%s</td><td>%s</td><td>%s</td><td>%s</td><td>%s</td><td>%s</td></tr>',
                        htmlspecialchars($tax['id'] ?? 'N/A'),
                        htmlspecialchars($tax['property_id'] ?? 'N/A'),
                        htmlspecialchars($tax['type'] ?? 'N/A'),
                        htmlspecialchars($tax['amount'] ?? '0'),
                        htmlspecialchars($tax['due_date'] ?? 'N/A'),
                        htmlspecialchars($tax['status'] ?? 'N/A'),
                        htmlspecialchars($tax['description'] ?? 'N/A')
                    );
                }
                $html .= '</table>';
            }

            // Collections Table
            $html .= '<h2>Collections</h2>';
            if ($collections->isEmpty()) {
                $html .= '<p>No collections found.</p>';
            } else {
                $html .= '<table><tr><th>ID</th><th>Tenant ID</th><th>Property ID</th><th>Amount</th><th>Due Date</th><th>Status</th><th>Method</th><th>Notes</th><th>Created At</th></tr>';
                foreach ($collections as $collection) {
                    if (!is_array($collection) || !isset($collection['id'])) {
                        Log::error('Non-array or invalid collection detected in PDF generation', ['collection' => json_encode($collection)]);
                        continue;
                    }
                    $html .= sprintf(
                        '<tr><td>%s</td><td>%s</td><td>%s</td><td>%s</td><td>%s</td><td>%s</td><td>%s</td><td>%s</td><td>%s</td></tr>',
                        htmlspecialchars($collection['id'] ?? 'N/A'),
                        htmlspecialchars($collection['tenant_id'] ?? 'N/A'),
                        htmlspecialchars($collection['property_id'] ?? 'N/A'),
                        htmlspecialchars($collection['amount'] ?? '0'),
                        htmlspecialchars($collection['due_date'] ?? 'N/A'),
                        htmlspecialchars($collection['status'] ?? 'N/A'),
                        htmlspecialchars($collection['method'] ?? 'N/A'),
                        htmlspecialchars($collection['notes'] ?? 'N/A'),
                        htmlspecialchars($collection['created_at'] ?? 'N/A')
                    );
                }
                $html .= '</table>';
            }

            // Users Table
            $html .= '<h2>Users</h2>';
            if ($users->isEmpty()) {
                $html .= '<p>No users found.</p>';
            } else {
                $html .= '<table><tr><th>ID</th><th>Name</th><th>Email</th><th>Role</th><th>Status</th><th>Created At</th><th>Last Login</th></tr>';
                foreach ($users as $userItem) {
                    if (!is_array($userItem) || !isset($userItem['id'])) {
                        Log::error('Non-array or invalid user detected in PDF generation', ['user' => json_encode($userItem)]);
                        continue;
                    }
                    $html .= sprintf(
                        '<tr><td>%s</td><td>%s</td><td>%s</td><td>%s</td><td>%s</td><td>%s</td><td>%s</td></tr>',
                        htmlspecialchars($userItem['id'] ?? 'N/A'),
                        htmlspecialchars($userItem['name'] ?? 'N/A'),
                        htmlspecialchars($userItem['email'] ?? 'N/A'),
                        htmlspecialchars($userItem['role'] ?? 'N/A'),
                        htmlspecialchars($userItem['status'] ?? 'N/A'),
                        htmlspecialchars($userItem['created_at'] ?? 'N/A'),
                        htmlspecialchars($userItem['last_login'] ?? 'N/A')
                    );
                }
                $html .= '</table>';
            }

            $html .= '</body></html>';

            // Generate PDF
            $pdf = Pdf::loadHTML($html);
            $fileName = 'company_data_' . $companyId . '_' . now()->format('YmdHis') . '.pdf';

            // Log the export action
            $userId = is_array($user) ? ($user['id'] ?? 'N/A') : ($user->id ?? 'N/A');
            Log::info('Data exported for company_id: ' . $companyId, [
                'user_id' => $userId,
                'file_name' => $fileName,
                'property_count' => $properties->count(),
                'tenant_count' => $tenants->count(),
                'unit_count' => $units->count(),
                'tax_count' => $taxes->count(),
                'collection_count' => $collections->count(),
                'user_count' => $users->count(),
            ]);

            // Return PDF response
            return $pdf->download($fileName);
        } catch (\Throwable $e) {
            // Log error with safe user ID extraction
            $userId = isset($user) ? (is_array($user) ? ($user['id'] ?? 'N/A') : ($user->id ?? 'N/A')) : 'N/A';
            Log::error('Error exporting data: ' . $e->getMessage(), [
                'user_id' => $userId,
                'company_id' => $companyId ?? 'N/A',
                'trace' => $e->getTraceAsString(),
            ]);
            return response()->json(['message' => 'Failed to export data. Please check logs for details.'], 500);
        }
    }
}



