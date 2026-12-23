<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LimitGroup extends Model
{
    protected $guarded = ['id'];
    protected function casts(): array
    {
        return ['amount' => 'decimal:2', 'percentage_bps' => 'integer', 'active' => 'boolean'];
    }
    public function source()
    {
        return $this->belongsTo(LegalSource::class, 'legal_source_id');
    }
}
