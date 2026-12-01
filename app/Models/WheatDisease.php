<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class WheatDisease extends Model
{
    use HasFactory;

    protected $fillable = [
        'sector_id',
        'rust',
        'septoria_blotch',
        'powdery_mildew',
        'aphid',
        'rust_detected_at',
        'septoria_blotch_detected_at',
        'powdery_mildew_detected_at',
        'aphid_detected_at',
    ];

    public function sector()
    {
        return $this->belongsTo(Sector::class);
    }
}
