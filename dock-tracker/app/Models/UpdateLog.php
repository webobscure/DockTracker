<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UpdateLog extends Model
{
    public $timestamps = false; // created_at есть, updated_at нет
    protected $fillable = ['entity_type','entity_id','source','diff_json','meta_json','created_at'];
    protected $casts = ['diff_json' => 'array', 'meta_json' => 'array', 'created_at' => 'datetime'];
}
