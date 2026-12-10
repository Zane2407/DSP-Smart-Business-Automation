<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ImportBatch extends Model
{
    protected $fillable = [
        'uploaded_by', 'source_name', 'source_path', 'status', 'rows_total',
        'rows_imported', 'rows_rejected', 'rejected_rows',
    ];

    protected function casts(): array
    {
        return ['rejected_rows' => 'array'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }
}
