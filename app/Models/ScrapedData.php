<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ScrapedData extends Model
{
    protected $fillable = ['url', 'data', 'user_id', 'title'];

    protected $casts = [
        'data' => 'array',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
