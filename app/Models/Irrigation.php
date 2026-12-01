<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Irrigation extends Model
{
    use HasFactory;

    protected $fillable = ['sector_id', 'humidity', 'action', 'irrigation_status'];

    public function sector()
    {
        return $this->belongsTo(Sector::class);
    }
}
