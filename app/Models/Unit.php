<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Unit extends Model
{
    use SoftDeletes;
    protected $table = 'pm_rooms';
    protected $fillable = [
        'property_id',
        'room_no',
        'room_name',
        'type',
        'rent',
        'size',
        'status',
        'amenities',
        'created_by',
        'updated_by',
        'description',
        'company_id',
        'user_id'
    ];

    protected $casts = [
        'amenities' => 'array',
    ];
   public function property()
    {
        return $this->belongsTo(PmProperty::class, 'property_id');
    }

    public function tenants()
    {
        return $this->hasMany(TenantRoom::class, 'room_id');
    }
}
