<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class NotificationOutbox extends Model
{
    protected $fillable = ['user_id','channel','event_type','payload_json','status','attempts','run_at'];
    protected $casts = ['payload_json' => 'array', 'run_at' => 'datetime'];
}

