<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Laravel\Sanctum\HasApiTokens;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;


class User extends Authenticatable
{
    use HasFactory, HasApiTokens, SoftDeletes, Notifiable;
    protected $table = 'users';
    protected $fillable = [
        'name',
        'username',
        'email',
        'password',
        'image',
        'user_type',
        'company_id',
        'last_login',
        'api_token',
        'status',
        'deleted_by'
    ];

    protected $hidden = [
        'password',
        'api_token'
    ];

    protected $casts = [
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'last_login' => 'datetime',
        'deleted_at' => 'datetime',
    ];

  public function getPermissions()
    {
        \Log::info('Fetching permissions for user', ['user_id' => $this->id, 'user_type' => $this->user_type]);

        $menuPermissions = MenuPermission::all()->mapWithKeys(function ($permission) {
            $key = Str::snake(str_replace(' ', '_', strtolower($permission->menu_name))) . '_view';
            $value = $this->hasPermission($permission);
            \Log::info('Menu permission', ['menu_name' => $permission->menu_name, 'key' => $key, 'value' => $value]);
            return [$key => $value];
        })->toArray();

        $actionPermissions = MenuActionPermission::all()->mapWithKeys(function ($permission) {
            $key = Str::snake(str_replace(' ', '_', strtolower($permission->action_name)));
            return [$key => $this->hasPermission($permission)];
        })->toArray();

        return [
            'menu' => $menuPermissions,
            'action' => $actionPermissions,
        ];
    }

    protected function hasPermission($permission)
    {
        $hasPermission = match ($this->user_type) {
            1 => (bool) $permission->admin_permission,
            2 => (bool) $permission->manager_permission,
            default => (bool) $permission->user_permission,
        };
        \Log::info('Checking permission for user_type', [
            'user_type' => $this->user_type,
            'permission_id' => $permission->id,
            'hasPermission' => $hasPermission
        ]);
        return $hasPermission;
    }
    public function sendPasswordResetNotification($token)
    {
        $url = env('FRONTEND_URL', 'http://localhost:5174') . '/login?token=' . $token . '&email=' . urlencode($this->email);
        $this->notify(new \App\Notifications\ResetPasswordNotification($url));
    }
     public static function boot()
    {
        parent::boot();

        static::created(function ($user) {
            if (empty($user->company_id)) {
                $dateTime = $user->created_at->format('Ymd-His');
                $user->company_id = "{$user->id}-{$dateTime}";
                $user->save();
            }
        });
    }
}
