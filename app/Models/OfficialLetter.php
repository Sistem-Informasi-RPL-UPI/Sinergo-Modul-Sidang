<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class OfficialLetter extends Model
{
    public const TYPE_SK_PEMBIMBING = 'sk_pembimbing';

    public const TYPE_ST_SEMPRO = 'st_sempro';

    public const TYPE_ST_KELAYAKAN = 'st_kelayakan';

    public const TYPE_ST_SIDANG_AKHIR = 'st_sidang_akhir';

    /** @var list<string> */
    protected $fillable = [
        'letter_type',
        'letter_number',
        'period_label',
        'event_date_label',
        'status',
        'signed_file_path',
        'signed_file_name',
        'signed_file_size',
        'notes',
        'created_by',
        'published_by',
        'uploaded_at',
        'published_at',
    ];

    protected function casts(): array
    {
        return [
            'uploaded_at' => 'datetime',
            'published_at' => 'datetime',
        ];
    }

    public function items(): HasMany
    {
        return $this->hasMany(OfficialLetterItem::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function publisher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'published_by');
    }
}
