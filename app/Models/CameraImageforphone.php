<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use Carbon\Carbon;

class CameraImageforphone extends Model
{
    use HasFactory;

    const DAILY_IMAGE_LIMIT = 200;

    // Add this line to specify the correct table name
    protected $table = 'phone_camera_images';

    protected $fillable = [
        'sector_id',
        'image_path',
        'ai_result',
        'captured_at'
    ];

    protected $casts = [
        'ai_result' => 'array',
        'captured_at' => 'datetime'
    ];

    public $incrementing = false;
    protected $keyType = 'string';

    protected static function boot()
    {
        parent::boot();
        
        static::creating(function ($model) {
            if (empty($model->id)) {
                $model->id = (string) Str::uuid();
            }
        });
    }

    public function sector()
    {
        return $this->belongsTo(Sector::class);
    }

    public static function getDailyImageCount($sectorId)
    {
        return static::where('sector_id', $sectorId)
            ->whereDate('created_at', Carbon::today())
            ->count();
    }

    public static function hasReachedDailyLimit($sectorId)
    {
        return static::getDailyImageCount($sectorId) >= static::DAILY_IMAGE_LIMIT;
    }
}