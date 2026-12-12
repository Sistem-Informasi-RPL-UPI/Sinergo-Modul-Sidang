<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OfficialLetterItem extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'official_letter_id',
        'thesis_project_id',
        'sidang_registration_id',
    ];

    public function officialLetter(): BelongsTo
    {
        return $this->belongsTo(OfficialLetter::class);
    }

    public function thesisProject(): BelongsTo
    {
        return $this->belongsTo(ThesisProject::class);
    }

    public function sidangRegistration(): BelongsTo
    {
        return $this->belongsTo(SidangRegistration::class);
    }
}
