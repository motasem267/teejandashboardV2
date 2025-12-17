<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class student extends Model
{
    protected $fillable = [
        'id',
        'national_id',
        'full_name',
        'grade_id',
    ];
    
    public $incrementing = true;
    
    public $timestamps = false;
    
    /**
     * Get the grade that the student belongs to.
     */
    public function grade(): BelongsTo
    {
        return $this->belongsTo(grade::class);
    }

    /**
     * Get all marks for the student.
     */
    public function marks(): HasMany
    {
        return $this->hasMany(mark::class);
    }
}
