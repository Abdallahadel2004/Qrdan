<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class SensorData extends Model
{
    use HasFactory;

    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'id',
        'sector_id',
        'farmer_id',
        'temperature',
        'humidity',
        'soil_humidity',
        'nitrogen',
        'phosphorus',
        'potassium',
        'recorded_at',
        'created_at',
        'updated_at',
    ];

    protected $casts = [
        'recorded_at' => 'datetime',
    ];

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($model) {
            if (empty($model->id)) {
                $model->id = (string) Str::uuid();
            }

            if (empty($model->farmer_id) && !empty($model->sector_id)) {
                $sector = Sector::find($model->sector_id);
                if ($sector) {
                    $model->farmer_id = $sector->farmer_id;
                }
            }
        });
    }

    public function sector()
    {
        return $this->belongsTo(Sector::class);
    }

    public function farmer()
    {
        return $this->belongsTo(Farmer::class);
    }
}
