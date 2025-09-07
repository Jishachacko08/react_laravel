<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class UserSetting extends Model
{
    use SoftDeletes;

    protected $table = 'user_settings';

    protected $fillable = [
        'user_id',
        'country',
        'currency',
        'date_format',
        'time_format',
        'timezone',
        'language',
        'theme',
        'notifications_email',
        'notifications_push',
        'notifications_sms',
        'notifications_reminders',
        'notifications_payments',
        'notifications_maintenance',
        'privacy_profile_visibility',
        'privacy_data_sharing',
        'privacy_analytics',
        'created_by',
        'updated_by',
        'deleted_by',
    ];

    protected $casts = [
        'notifications_email' => 'boolean',
        'notifications_push' => 'boolean',
        'notifications_sms' => 'boolean',
        'notifications_reminders' => 'boolean',
        'notifications_payments' => 'boolean',
        'notifications_maintenance' => 'boolean',
        'privacy_data_sharing' => 'boolean',
        'privacy_analytics' => 'boolean',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater()
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function deleter()
    {
        return $this->belongsTo(User::class, 'deleted_by');
    }
}