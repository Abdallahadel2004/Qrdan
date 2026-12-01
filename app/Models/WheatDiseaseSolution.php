<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class WheatDiseaseSolution extends Model
{
    use HasFactory;

    protected $table = 'wheat_disease_solutions';

    protected $fillable = [
        'stage_id',
        'disease_name',
        'stage',
        'solution',
    ];

    public function diseaseStage()
    {
        return $this->belongsTo(WheatDiseaseStage::class, 'stage_id');
    }
}
