<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AcademicPeriod extends Model
{
    public $timestamps = false;
    
    protected $table = 'academicperiods';
    
    protected $fillable = [
        'PeriodName',
        'IsViewed',
    ];
    
    protected $casts = [
        'IsViewed' => 'boolean',
    ];
}
