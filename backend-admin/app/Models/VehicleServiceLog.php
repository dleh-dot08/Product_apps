<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class VehicleServiceLog extends Model
{
    protected $fillable = [
        'recorded_date',
        'external_vehicle_id',
        'asset_number',
        'license_plate',
        'vehicle_name',
        'vehicle_type',
        'brand',
        'model',
        'year',
        'company_name',
        'department',
        'status',
        'is_under_service',
    ];

    protected $casts = [
        'recorded_date' => 'date',
        'is_under_service' => 'boolean',
    ];
}
