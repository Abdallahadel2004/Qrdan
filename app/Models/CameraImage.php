<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CameraImage extends Model
{
    use HasFactory;

    protected $fillable = [
        'sector_id',
        'image_path',
        'ai_result',
        'captured_at',
    ];

    protected $casts = [
        'ai_result' => 'array',
        'captured_at' => 'datetime',
    ];

    public function sector()
    {
        return $this->belongsTo(Sector::class, 'sector_id', 'id');
    }
}
