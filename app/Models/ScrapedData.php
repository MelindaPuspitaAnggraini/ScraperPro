<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ScrapedData extends Model
{
    protected $fillable = ['url', 'data'];

    protected $casts = [
        'data' => 'array',
    ];
}
