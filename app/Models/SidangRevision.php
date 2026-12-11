<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SidangRevision extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'sidang_registration_id',
        'file_path',
        'file_name',
        'file_size_label',
        'student_note',
        'supervisor_status',
        'supervisor_feedback',
        'supervisor_verified_at',
        'supervisor_approvals',
        'examiner_status',
        'examiner_feedback',
        'examiner_verified_at',
        'examiner_approvals',
        'uploaded_at',
    ];

    protected function casts(): array
    {
        return [
            'supervisor_verified_at' => 'datetime',
            'supervisor_approvals' => 'array',
            'examiner_verified_at' => 'datetime',
            'examiner_approvals' => 'array',
            'uploaded_at' => 'datetime',
        ];
    }

    public function sidangRegistration(): BelongsTo
    {
        return $this->belongsTo(SidangRegistration::class);
    }
}
