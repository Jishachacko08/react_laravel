<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class AgreementTemplate extends Model
{
    use SoftDeletes;

    protected $table = 'pm_agreement_templates';
    
    protected $fillable = [
        'name',
        'type',
        'content',
        'parameters',
        'user_id',
        'created_by',
        'updated_by',
        'deleted_by',
        'company_id',
    ];

    protected $casts = [
        'parameters' => 'array',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'deleted_at' => 'datetime',
    ];
}