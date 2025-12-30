<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Container extends Model
{
    protected $fillable = [
        'shipment_id','code','type','etd','eta','eta_raw','status','last_source','last_synced_at'
    ];

    protected $casts = [
        'etd' => 'date',
        'eta' => 'date',
        'last_synced_at' => 'datetime',
    ];

    public function shipment()
    {
        return $this->belongsTo(Shipment::class);
    }
}

