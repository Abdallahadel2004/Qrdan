<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class GrowthStage extends Model
{
    use HasFactory;

    protected $table = 'growth_stages';
    protected $primaryKey = 'id';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'id',
        'stage_name',
        'start_day',
        'end_day',
        'min_temperature',
        'max_temperature',
        'min_soil_humidity',
        'max_soil_humidity',
        'min_nitrogen',
        'max_nitrogen',
        'min_phosphorus',
        'max_phosphorus',
        'min_potassium',
        'max_potassium',
    ];

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($model) {
            if (empty($model->id)) {
                $model->id = (string) Str::uuid();
            }
        });
    }
}
