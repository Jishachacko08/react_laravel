<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Notifications\TaxDueReminder;
use App\Notifications\TaxPaymentConfirmation;
use Illuminate\Support\Facades\Notification;

class Tax extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'pm_tax_payments';

    protected $fillable = [
        'property_id',
        'unit_id',
        'tax_year',
        'tax_type',
        'tax_amount',
        'payment_date',
        'payment_mode',
        'status',
        'description',
        'user_id',
        'created_by',
        'updated_by',
        'deleted_at',
        'deleted_by',
        'company_id',
    ];

    protected $casts = [
        'payment_date' => 'date',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'deleted_at' => 'datetime',
        'tax_amount' => 'integer',
    ];
    protected static function booted()
    {
        // Trigger TaxDueReminder when a tax is created with a nearing due date
        static::creating(function ($tax) {
            if ($tax->payment_date && now()->diffInDays($tax->payment_date) <= 3 && $tax->status === 'pending') {
                $user = $tax->user;
                Notification::send($user, new TaxDueReminder($tax));
            }
        });

        // Trigger TaxPaymentConfirmation when tax status changes to paid
        static::updating(function ($tax) {
            if ($tax->isDirty('status') && $tax->status === 'paid') {
                $user = $tax->user;
                Notification::send($user, new TaxPaymentConfirmation($tax));
            }
        });

        // Check for overdue status and send reminder
        static::updating(function ($tax) {
            if ($tax->isDirty('status') && $tax->status === 'overdue') {
                $user = $tax->user;
                Notification::send($user, new TaxDueReminder($tax));
            }
        });
    }

    public function property()
    {
        return $this->belongsTo(PmProperty::class, 'property_id');
    }

    public function unit()
    {
        return $this->belongsTo(Unit::class, 'unit_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updatedBy()
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function deletedBy()
    {
        return $this->belongsTo(User::class, 'deleted_by');
    }
}