<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class PmProperty extends Model
{
    use SoftDeletes;

    protected $table = 'pm_properties';

    protected $fillable = [
        'name',
        'address',
        'building_no',
        'type',
        'rent',
        'image',
        'status',
        'user_id',
        'company_id',
        'created_by',
        'updated_by',
        'deleted_by',
    ];

    protected $dates = [
        'created_at',
        'updated_at',
        'deleted_at',
    ];
    public function tenants()
    {
        return $this->hasMany(Tenant::class, 'property_id');
    }
}
