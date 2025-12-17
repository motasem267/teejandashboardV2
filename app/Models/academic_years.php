<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class academic_years extends Model
{
    public $timestamps = false;
    
    protected $fillable = [
        'year_label',
    ];

    /**
     * Get all marks for the academic year.
     */
    public function marks(): HasMany
    {
        return $this->hasMany(mark::class, 'academic_year_id');
    }
}
