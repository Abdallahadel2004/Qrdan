<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PreventiveAlert extends Model
{
    use HasFactory;

    protected $fillable = [
        'stage',
        'day',
        'message',
        'repetition',
    ];
}
