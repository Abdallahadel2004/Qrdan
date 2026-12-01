<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class WheatDiseaseStage extends Model
{
    use HasFactory;

    protected $table = 'wheat_disease_stages';

    protected $fillable = ['disease_name', 'stage', 'min_months', 'max_months'];
}
