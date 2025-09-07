<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class TenantAgreement extends Model
{
    use SoftDeletes;

    protected $table = 'pm_tenants_agreement';

    protected $fillable = [
        'tenants_id',
        'agreement_date',
        'agreement_expiry',
        'rent_amount',
        'duration',
        'duration_unit',
        'hike_percentage',
        'apply_gst',
        'gst_percentage',
        'gst_number',
        'deposit_amount',
        'auto_generate_invoice',
        'invoice_day',
        'invoice_month',
        'created_by',
        'updated_by',
        'created_at',
        'updated_at',
        'deleted_at',
        'deleted_by',
    ];

    protected $casts = [
        'agreement_date' => 'date',
        'agreement_expiry' => 'date',
        'rent_amount' => 'float',
        'duration' => 'integer',
        'hike_percentage' => 'float',
        'apply_gst' => 'boolean',
        'gst_percentage' => 'float',
        'deposit_amount' => 'float',
        'auto_generate_invoice' => 'integer',
        'invoice_day' => 'integer',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'deleted_at' => 'datetime',
    ];

    public function tenant()
    {
        return $this->belongsTo(Tenant::class, 'tenants_id');
    }
}