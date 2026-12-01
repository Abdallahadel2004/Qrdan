<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Alert extends Model
{
    use HasFactory;

    protected $fillable = [
        'farmer_id',
        'sector_id',
        'message',
        'alert_time',
    ];

    protected $casts = [
        'alert_time' => 'datetime',
    ];

    public function farmer()
    {
        return $this->belongsTo(Farmer::class);
    }

    public function sector()
    {
        return $this->belongsTo(Sector::class);
    }
}
