<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use App\Models\User;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Storage;

class UserManagementController extends Controller
{
    /**
     * Get all active users for the authenticated user's company
     */
    // public function index(Request $request)
    // {
    //     try {
    //         $user = $request->user();
    //         if (!$user) {
    //             Log::error('No authenticated user found for /api/users');
    //             return response()->json(['message' => 'Unauthorized'], 401);
    //         }

    //         $users = User::whereNull('deleted_at')
    //             ->where('company_id', $user->company_id)
    //             ->get()
    //             ->map(function ($user) {
    //                 $role = match ($user->user_type) {
    //                     1 => 'admin',
    //                     2 => 'property_manager',
    //                     default => 'user',
    //                 };
    //                 return [
    //                     'id' => $user->id,
    //                     'name' => $user->name,
    //                     'email' => $user->email,
    //                     'username' => $user->username,
    //                     'role' => $role,
    //                     'avatar' => $user->image ?? null,
    //                     'created_at' => $user->created_at,
    //                     'last_login' => $user->last_login,
    //                     'status' => $user->status,
    //                     'company_id' => $user->company_id,
    //                 ];
    //             });

    //         return response()->json(['users' => $users], 200);
    //     } catch (\Throwable $e) {
    //         Log::error('Error fetching users: ' . $e->getMessage());
    //         return response()->json(['message' => 'Failed to fetch users'], 500);
    //     }
    // }

    // /**
    //  * Get authenticated user details
    //  */
    // public function show(Request $request)
    // {
    //     Log::info('Entering UserManagementController::show', ['token' => $request->bearerToken()]);
    //     try {
    //         $user = $request->user();
    //         if (!$user) {
    //             Log::error('No authenticated user found for /api/users');
    //             return response()->json(['message' => 'Unauthorized'], 401);
    //         }

    //         $role = match ($user->user_type) {
    //             1 => 'admin',
    //             2 => 'property_manager',
    //             default => 'user',
    //         };

    //         $response = [
    //             'id' => $user->id,
    //             'name' => $user->name,
    //             'email' => $user->email,
    //             'username' => $user->username,
    //             'user_type' => $user->user_type,
    //             'role' => $role,
    //             'avatar' => $user->image ?? null,
    //             'created_at' => $user->created_at,
    //             'last_login' => $user->last_login,
    //             'status' => $user->status,
    //             'company_id' => $user->company_id,
    //             'permissions' => $user->getPermissions(),
    //         ];

    //         Log::info('User data sent to frontend:', $response);
    //         return response()->json($response, 200);
    //     } catch (\Throwable $e) {
    //         Log::error('Error fetching authenticated user: ' . $e->getMessage(), ['trace' => $e->getTraceAsString()]);
    //         return response()->json(['message' => 'Failed to fetch user'], 500);
    //     }
    // }

    public function index(Request $request)
{
    try {
        $user = $request->user();
        if (!$user) {
            Log::error('No authenticated user found for /api/users');
            return response()->json(['message' => 'Unauthorized'], 401);
        }

        $users = User::whereNull('deleted_at')
            ->where('company_id', $user->company_id)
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
                    'created_at' => $user->created_at,
                    'last_login' => $user->last_login,
                    'status' => $user->status,
                    'company_id' => $user->company_id,
                ];
            });

        return response()->json(['users' => $users], 200);
    } catch (\Throwable $e) {
        Log::error('Error fetching users: ' . $e->getMessage());
        return response()->json(['message' => 'Failed to fetch users'], 500);
    }
}

public function show(Request $request)
{
    Log::info('Entering UserManagementController::show', ['token' => $request->bearerToken()]);
    try {
        $user = $request->user();
        if (!$user) {
            Log::error('No authenticated user found for /api/users');
            return response()->json(['message' => 'Unauthorized'], 401);
        }

        $role = match ($user->user_type) {
            1 => 'admin',
            2 => 'property_manager',
            default => 'user',
        };

        $response = [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'username' => $user->username,
            'user_type' => $user->user_type,
            'role' => $role,
            'avatar' => $user->image ?: 'user/default.jpeg',
            'created_at' => $user->created_at,
            'last_login' => $user->last_login,
            'status' => $user->status,
            'company_id' => $user->company_id,
            'permissions' => $user->getPermissions(),
        ];

        Log::info('User data sent to frontend:', $response);
        return response()->json($response, 200);
    } catch (\Throwable $e) {
        Log::error('Error fetching authenticated user: ' . $e->getMessage(), ['trace' => $e->getTraceAsString()]);
        return response()->json(['message' => 'Failed to fetch user'], 500);
    }
}

    /**
     * Create a new user
     */
    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users,email',
            'username' => 'required|string|max:255|unique:users,username',
            'password' => 'required|string|min:8|confirmed',
            'role' => 'required|string|in:admin,user,property_manager',
            // 'image' => 'nullable|string',
            'image' => 'nullable|image|mimes:jpg,jpeg,png,gif|max:2048',
        ]);

        try {
            $user = new User();
            $user->name = $request->name;
            $user->email = $request->email;
            $user->username = $request->username;
            $user->password = Hash::make($request->password);
            $user->image = $request->image;
            $user->user_type = match ($request->role) {
                'admin' => 1,
                'property_manager' => 2,
                default => 0,
            };
            $user->status = 1;
            $user->api_token = Str::random(60);
            $user->company_id = $request->user()->company_id; // Inherit company_id from authenticated user
            if ($request->hasFile('image')) {
                // Store file in 'public/user' folder
                $path = $request->file('image')->store('user', 'public');

                // Save the relative path in DB
                $user->image = $path; // Example: user/abc123.jpg
            } 
            //else {
            //     $user->image = 'user/default.jpeg';
            //     Log::warning('No image file provided in request');
            // }

            $user->save();

            return response()->json([
                'user' => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'username' => $user->username,
                    'role' => $request->role,
                    'avatar' => $user->image,
                    'created_at' => $user->created_at,
                    'company_id' => $user->company_id,
                ],
                'message' => 'User created successfully'
            ], 201);
        } catch (\Throwable $e) {
            Log::error('Error creating user: ' . $e->getMessage());
            return response()->json(['message' => 'Failed to create user'], 500);
        }
    }

    /**
     * Update an existing user
     */
    public function updates(Request $request, $id)
    {
        $request->validate([
            'name' => 'sometimes|string|max:255',
            'email' => 'sometimes|string|email|max:255|unique:users,email,' . $id,
            'username' => 'sometimes|string|max:255|unique:users,username,' . $id,
            'password' => 'nullable|string|min:8|confirmed',
            'role' => 'sometimes|string|in:admin,user,property_manager',
            'image' => 'nullable|string',
            'status' => 'sometimes|integer|in:0,1',
        ]);

        try {
            $user = User::where('company_id', $request->user()->company_id)->findOrFail($id);
            if ($request->has('name')) $user->name = $request->name;
            if ($request->has('email')) $user->email = $request->email;
            if ($request->has('username')) $user->username = $request->username;
            if ($request->has('password')) $user->password = Hash::make($request->password);
            if ($request->has('image')) $user->image = $request->image;
            if ($request->has('role')) {
                $user->user_type = match ($request->role) {
                    'admin' => 1,
                    'property_manager' => 2,
                    default => 0,
                };
            }
            if ($request->has('status')) $user->status = $request->status;
            if ($request->hasFile('image')) {
                // Store file in 'public/user' folder
                $path = $request->file('image')->store('user', 'public');

                // Save the relative path in DB
                $user->image = $path; // Example: user/abc123.jpg
            } else {
                Log::warning('No image file provided in request');
            }

            $user->save();

            $role = match ($user->user_type) {
                1 => 'admin',
                2 => 'property_manager',
                default => 'user',
            };

            return response()->json([
                'user' => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'username' => $user->username,
                    'role' => $role,
                    'avatar' => $user->image,
                    'created_at' => $user->created_at,
                    'status' => $user->status,
                    'company_id' => $user->company_id,
                ],
                'message' => 'User updated successfully'
            ], 200);
        } catch (\Throwable $e) {
            Log::error('Error updating user: ' . $e->getMessage());
            return response()->json(['message' => 'Failed to update user'], 500);
        }
    }

    public function update(Request $request, $id)
    {
        Log::info("Starting user update for user ID: {$id}");

        $request->validate([
            'name' => 'sometimes|string|max:255',
            'email' => 'sometimes|string|email|max:255|unique:users,email,' . $id,
            'username' => 'sometimes|string|max:255|unique:users,username,' . $id,
            'password' => 'nullable|string|min:8|confirmed',
            'role' => 'sometimes|string|in:admin,user,property_manager',
            'image' => 'nullable|image|mimes:jpg,jpeg,png,gif|max:2048', // Fix: allow file, not string
            'status' => 'sometimes|integer|in:0,1',
        ]);
        Log::info("Validation passed for user update, data: ", $request->only(['name', 'email', 'username', 'role', 'status']));

        try {
            $user = User::where('company_id', $request->user()->company_id)->findOrFail($id);
            Log::info("Found user with ID {$id} for company_id {$request->user()->company_id}");

            if ($request->has('name')) $user->name = $request->name;
            if ($request->has('email')) $user->email = $request->email;
            if ($request->has('username')) $user->username = $request->username;
            if ($request->has('password')) $user->password = Hash::make($request->password);
            if ($request->has('role')) {
                $user->user_type = match ($request->role) {
                    'admin' => 1,
                    'property_manager' => 2,
                    default => 0,
                };
            }
            if ($request->has('status')) $user->status = $request->status;

            if ($request->hasFile('image')) {
                Log::info("Image file detected in request, processing upload");
                // Delete old image if exists
                if ($user->image) {
                    Storage::disk('public')->delete($user->image);
                    Log::info("Deleted old image: {$user->image}");
                }
                $path = $request->file('image')->store('user', 'public');
                $user->image = $path;
                Log::info("Stored new image file at: {$path}");
            } // No else—keep old if no new image sent

            $user->save();
            Log::info("User data saved successfully for user ID: {$id}");

            $role = match ($user->user_type) {
                1 => 'admin',
                2 => 'property_manager',
                default => 'user',
            };

            return response()->json([
                'user' => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'username' => $user->username,
                    'role' => $role,
                    'avatar' => $user->image,
                    'created_at' => $user->created_at,
                    'status' => $user->status,
                    'company_id' => $user->company_id,
                ],
                'message' => 'User updated successfully'
            ], 200);
        } catch (\Throwable $e) {
            Log::error('Error updating user: ' . $e->getMessage());
            return response()->json(['message' => 'Failed to update user'], 500);
        }
    }


    /**
     * Soft delete a user
     */
    // public function destroy(Request $request, $id)
    // {
    //     try {
    //         $user = User::where('company_id', $request->user()->company_id)->findOrFail($id);
    //         $user->deleted_at = now();
    //         $user->deleted_by = $request->user()->id;
    //         $user->save();

    //         $user->tokens()->delete();

    //         return response()->json(['message' => 'User deleted successfully'], 200);
    //     } catch (\Throwable $e) {
    //         Log::error('Error deleting user: ' . $e->getMessage());
    //         return response()->json(['message' => 'Failed to delete user'], 500);
    //     }
    // }
     public function destroy(Request $request, $id)
    {
        try {
            $authUser = $request->user();
            if ($authUser->id == $id) {
                Log::warning('User attempted to delete their own account', ['user_id' => $id]);
                return response()->json(['message' => 'You cannot delete your own account'], 403);
            }

            $user = User::where('company_id', $authUser->company_id)->findOrFail($id);
            $user->deleted_at = now();
            $user->deleted_by = $authUser->id;
            $user->save();

            $user->tokens()->delete();

            return response()->json(['message' => 'User deleted successfully'], 200);
        } catch (\Throwable $e) {
            Log::error('Error deleting user: ' . $e->getMessage());
            return response()->json(['message' => 'Failed to delete user'], 500);
        }
    }


    /**
     * Change authenticated user's password
     */
    public function changePassword(Request $request)
    {
        $request->validate([
            'current_password' => 'required|string',
            'new_password' => 'required|string|min:6|confirmed',
        ]);

        try {
            $user = $request->user();
            if (!$user) {
                Log::error('No authenticated user found for password change');
                return response()->json(['message' => 'Unauthorized'], 401);
            }

            if (!Hash::check($request->current_password, $user->password)) {
                return response()->json(['message' => 'Current password is incorrect'], 400);
            }

            $user->password = Hash::make($request->new_password);
            $user->save();

            Log::info('Password changed successfully for user: ' . $user->id);
            return response()->json(['message' => 'Password changed successfully'], 200);
        } catch (\Throwable $e) {
            Log::error('Error changing password: ' . $e->getMessage());
            return response()->json(['message' => 'Failed to change password'], 500);
        }
    }

    /**
     * Send password reset link
     */
    public function sendPasswordResetLink(Request $request)
    {
        $request->validate(['email' => 'required|email']);

        Log::info('Sending password reset link', ['email' => $request->email]);

        $user = User::where('email', $request->email)->first();
        if (!$user) {
            Log::error('User not found for password reset', ['email' => $request->email]);
            return response()->json(['message' => 'No user found with this email'], 404);
        }

        $status = Password::sendResetLink(
            $request->only('email')
        );

        if ($status === Password::RESET_LINK_SENT) {
            $resetEntry = DB::table('password_resets')->where('email', $request->email)->first();
            Log::info('Password reset link sent', [
                'email' => $request->email,
                'reset_entry' => $resetEntry,
            ]);
            return response()->json(['message' => 'Password reset link sent successfully'], 200);
        }

        Log::error('Failed to send password reset link', [
            'email' => $request->email,
            'status' => $status,
        ]);
        return response()->json(['message' => $this->getResetLinkErrorMessage($status)], 400);
    }

    /**
     * Reset password
     */
    public function resetPassword(Request $request)
    {
        Log::info('Password reset attempt', [
            'email' => $request->email,
            'token' => $request->token,
            'password' => '****',
            'password_confirmation' => '****',
        ]);

        $request->validate([
            'token' => 'required',
            'email' => 'required|email',
            'password' => 'required|min:8|confirmed',
        ]);

        $hashedToken = hash_hmac('sha256', $request->token, config('app.key'));
        $resetEntry = DB::table('password_resets')->where('email', $request->email)->where('token', $hashedToken)->first();

        Log::info('Checking password reset token', [
            'email' => $request->email,
            'token' => $request->token,
            'hashed_token' => $hashedToken,
            'reset_entry' => $resetEntry,
            'app_key' => config('app.key'),
        ]);

        $status = Password::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function ($user, $password) {
                Log::info('Resetting password for user', ['email' => $user->email]);
                $user->forceFill([
                    'password' => Hash::make($password),
                    'api_token' => Str::random(60),
                ])->save();
                DB::table('password_resets')->where('email', $user->email)->delete();
                Log::info('Password updated in users table', ['email' => $user->email]);
            }
        );

        if ($status === Password::PASSWORD_RESET) {
            Log::info('Password reset successful', ['email' => $request->email]);
            return response()->json(['message' => 'Password reset successfully'], 200);
        }

        Log::error('Password reset failed', [
            'status' => $status,
            'email' => $request->email,
            'token' => $request->token,
            'hashed_token' => $hashedToken,
            'reset_entry' => $resetEntry,
        ]);

        return response()->json(['message' => $this->getResetErrorMessage($status)], 400);
    }

    private function getResetLinkErrorMessage($status)
    {
        return match ($status) {
            Password::INVALID_USER => 'No user found with this email',
            default => 'Unable to send reset link',
        };
    }

    private function getResetErrorMessage($status)
    {
        return match ($status) {
            Password::INVALID_TOKEN => 'Invalid or expired reset token',
            Password::INVALID_USER => 'No user found with this email',
            default => 'Unable to reset password',
        };
    }

    /**
     * Register a new user
     */
    public function register(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users,email',
            'password' => 'required|string|min:8|confirmed',
        ]);
        if ($validator->fails()) {
            return response()->json([
                'status' => 'error',
                'errors' => $validator->errors()
            ], 422);
        }
        try {
            $user = new User();
            $user->name = $request->name;
            $user->email = $request->email;
            $user->username = $request->email;
            // $user->image = 'user/default.jpeg';
            $user->password = Hash::make($request->password);
            $user->user_type = 1; // Default to admin
            $user->status = 1;
            $user->api_token = Str::random(60);
            // company_id is automatically generated via User model boot method
            $user->save();

            return response()->json([
                'user' => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'username' => $user->username,
                    'role' => 'admin',
                    'created_at' => $user->created_at,
                    'company_id' => $user->company_id,
                ],
                'message' => 'Registration successful. Please log in.'
            ], 201);
        } catch (\Throwable $e) {
            Log::error('Error registering user: ' . $e->getMessage());
            return response()->json(['message' => 'Failed to register user'], 500);
        }
    }
}
