<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Chunk extends Model
{
    protected $guarded = [];
    protected $casts = ['embedding' => 'array'];
}
