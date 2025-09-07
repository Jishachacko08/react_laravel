<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class TenantRoom extends Model
{
    use SoftDeletes;

    protected $table = 'pm_tenants_rooms';

    protected $fillable = [
        'tenants_id',
        'room_id',
        'property_id',
        'agreement_date',
        'agreement_expiry',
        'rent_amount',
        'duration',
        'duration_unit',
        'created_by',
        'updated_by',
        'created_at',
        'updated_at',
        'deleted_at',
        'deleted_by',
    ];

    protected $casts = [
        'agreement_date' => 'datetime',
        'agreement_expiry' => 'datetime',
        'rent_amount' => 'float',
        'duration' => 'integer',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'deleted_at' => 'datetime',
    ];

    public function tenant()
    {
        return $this->belongsTo(Tenant::class, 'tenants_id');
    }

    public function room()
    {
        return $this->belongsTo(Unit::class, 'room_id');
    }

    public function property()
    {
        return $this->belongsTo(PmProperty::class, 'property_id');
    }
}