<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SentimentHistory extends Model
{
    protected $fillable = [
        'text',
        'sentiment',
        'confidence',
        'emotions',
        'summary',
    ];

    protected $casts = [
        'emotions'   => 'array',
        'confidence' => 'integer',
    ];
}
