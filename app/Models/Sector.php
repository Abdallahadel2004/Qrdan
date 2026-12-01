<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * @property Carbon|null $planting_date
 */
class Sector extends Model
{
    use HasFactory;

    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'id',
        'internal_id',
        'farmer_id',
        'growth_stage_id',
        'sector_number',
        'sodium_level',
        'moisture_level',
        'irrigation_status',
        'planting_date',
    ];

    protected $casts = [
        'irrigation_status' => 'boolean',
        'planting_date' => 'date',
    ];

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($sector) {
            if (empty($sector->id)) {
                $sector->id = (string) Str::uuid();
            }

            if (is_null($sector->internal_id)) {
                $sector->internal_id = (Sector::max('internal_id') ?? 0) + 1;
            }
        });
    }

    public function farmer()
    {
        return $this->belongsTo(Farmer::class);
    }

    public function sensorData()
    {
        return $this->hasMany(SensorData::class);
    }

    public function cameraImages()
    {
        return $this->hasMany(CameraImage::class);
    }

    public function phoneCameraImages()
    {
        return $this->hasMany(CameraImageforphone::class);
    }

    public function alerts()
    {
        return $this->hasMany(Alert::class);
    }

    public function wheatDisease()
    {
        return $this->hasOne(WheatDisease::class);
    }

    public function currentGrowthStage()
    {
        if (!$this->planting_date) {
            return null;
        }

        $daysSincePlanting = max(0, Carbon::parse($this->planting_date)->diffInDays(now(), false));

        return GrowthStage::where('start_day', '<=', $daysSincePlanting)
            ->where('end_day', '>=', $daysSincePlanting)
            ->first();
    }
}
