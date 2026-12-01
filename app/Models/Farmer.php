<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Support\Str;
use Laravel\Sanctum\HasApiTokens;

class Farmer extends Authenticatable
{
    use HasApiTokens, HasFactory;

    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'id',
        'name',
        'national_id',
        'phone',
        'login_code',
        'latitude',
        'longitude',
    ];

    protected $hidden = [
        'login_code',
        'token',
        'created_at',
        'updated_at',
    ];

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($farmer) {
            if (empty($farmer->id)) {
                $farmer->id = (string) Str::uuid();
            }
        });
    }

    public function sectors()
    {
        return $this->hasMany(Sector::class);
    }

    public function alerts()
    {
        return $this->hasMany(Alert::class);
    }
}
