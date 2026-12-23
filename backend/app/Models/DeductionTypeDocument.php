<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DeductionTypeDocument extends Model
{
    protected $guarded = ['id'];
    protected function casts(): array
    {
        return ['conditions' => 'array'];
    }
    public function document()
    {
        return $this->belongsTo(RequiredDocument::class, 'required_document_id');
    }
}
