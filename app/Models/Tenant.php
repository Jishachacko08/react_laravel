<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Notifications\Notifiable;

class Tenant extends Model
{

    use Notifiable;
    use SoftDeletes;

    protected $table = 'pm_tenants';

    protected $fillable = [
        'name',
        'email',
        'mobile_no',
        'property_id',
        'status',
        'photo',
        'user_id',
        'created_by',
        'updated_by',
        'created_at',
        'updated_at',
        'deleted_at',
        'deleted_by',
        'company_id'
    ];

    protected $casts = [
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'deleted_at' => 'datetime',
    ];

    public function rooms()
    {
        return $this->hasMany(TenantRoom::class, 'tenants_id');
    }

    public function property()
    {
        return $this->belongsTo(PmProperty::class, 'property_id');
    }
    public function agreement()
    {
        return $this->hasOne(TenantAgreement::class, 'tenants_id');
    }
}