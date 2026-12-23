<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class InformationArticle extends Model
{
    protected $guarded = ['id'];
    protected function casts(): array
    {
        return ['active' => 'boolean'];
    }
    public function source()
    {
        return $this->belongsTo(LegalSource::class, 'legal_source_id');
    }
}
