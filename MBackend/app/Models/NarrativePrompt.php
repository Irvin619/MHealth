<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NarrativePrompt extends Model
{
    protected $primaryKey = 'prompt_id';

    protected $fillable = [
        'patient_id',
        'prompt_category',
        'disclosure_text',
    ];

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class, 'patient_id', 'patient_id');
    }
}
