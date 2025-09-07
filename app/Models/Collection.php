<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Notifications\PaymentStatusNotification;
use Illuminate\Support\Facades\Notification;
use App\Models\Tenant;

class Collection extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'pm_rental_info';

    protected $fillable = [
        'tenants_id',
        'agreement_id',
        'property_id',
        'rent_amount',
        'amount_receivable',
        'amount_received',
        'sgst',
        'cgst',
        'tds',
        'amount_pending',
        'interest_amount',
        'payment_date',
        'due_date',
        'payment_mode',
        'payment_month',
        'payment_year',
        'payment_status',
        'ref_no',
        'user_id',
        'created_by',
        'updated_by',
        'deleted_by',
        'company_id',
    ];

    protected $casts = [
        'rent_amount' => 'decimal:2',
        'amount_receivable' => 'decimal:2',
        'amount_received' => 'decimal:2',
        'sgst' => 'decimal:2',
        'cgst' => 'decimal:2',
        'tds' => 'decimal:2',
        'amount_pending' => 'decimal:2',
        'interest_amount' => 'decimal:2',
        'due_date' => 'datetime',
        'payment_date' => 'date',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'deleted_at' => 'datetime',
    ];

    protected static function boot()
    {
        parent::boot();

        static::updated(function ($collection) {
            \Log::info('Collection updated', [
                'collection_id' => $collection->id,
                'tenants_id' => $collection->tenants_id,
                'payment_status' => $collection->payment_status,
                'isDirty_payment_status' => $collection->isDirty('payment_status'),
            ]);

            if ($collection->isDirty('payment_status')) {
                if (!$collection->tenants_id) {
                    \Log::warning('Collection updated: tenants_id is null', ['collection_id' => $collection->id]);
                    return;
                }
                $tenant = Tenant::find($collection->tenants_id);
                if ($tenant) {
                    // Refresh the model to ensure it reflects the latest database state
                    $collection->refresh();
                    \Log::info('Sending notification after update', [
                        'collection_id' => $collection->id,
                        'payment_status' => $collection->payment_status,
                    ]);
                    Notification::send($tenant, new PaymentStatusNotification($collection));
                } else {
                    \Log::warning('Collection updated: tenant not found for tenants_id', [
                        'collection_id' => $collection->id,
                        'tenants_id' => $collection->tenants_id,
                    ]);
                }
            }
        });

        static::created(function ($collection) {
            \Log::info('Collection created', [
                'collection_id' => $collection->id,
                'tenants_id' => $collection->tenants_id,
                'payment_status' => $collection->payment_status,
            ]);

            if (in_array($collection->payment_status, [0, 2])) { // 0 = pending, 2 = overdue
                if (!$collection->tenants_id) {
                    \Log::warning('Collection created: tenants_id is null', ['collection_id' => $collection->id]);
                    return;
                }
                $tenant = Tenant::find($collection->tenants_id);
                if ($tenant) {
                    Notification::send($tenant, new PaymentStatusNotification($collection));
                } else {
                    \Log::warning('Collection created: tenant not found for tenants_id', [
                        'collection_id' => $collection->id,
                        'tenants_id' => $collection->tenants_id,
                    ]);
                }
            }
        });
    }

    public function tenant()
    {
        return $this->belongsTo(Tenant::class, 'tenants_id');
    }

    public function property()
    {
        return $this->belongsTo(PmProperty::class, 'property_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}