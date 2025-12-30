<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Shipment extends Model
{
    protected $fillable = ['number','supplier_name','origin_port','dest_port','status','manager_id'];

    public function containers()
    {
        return $this->hasMany(Container::class);
    }
}

