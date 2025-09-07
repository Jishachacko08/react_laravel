<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class RentalAgreement extends Model
{
    use SoftDeletes;

    protected $table = 'pm_rental_agreements';
    
    protected $fillable = [
        'template_id',
        'template_name',
        'tenant_id',
        'property_id',
        'variables',
        'content',
        'status',
        'user_id',
        'created_by',
        'updated_by',
        'deleted_by',
        'company_id',
    ];

    protected $casts = [
        'variables' => 'array',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'deleted_at' => 'datetime',
        'status' => 'string',
    ];

    public function template()
    {
        return $this->belongsTo(AgreementTemplate::class, 'template_id');
    }

    public function tenant()
    {
        return $this->belongsTo(Tenant::class, 'tenant_id');
    }

    public function property()
    {
        return $this->belongsTo(PmProperty::class, 'property_id');
    }
}