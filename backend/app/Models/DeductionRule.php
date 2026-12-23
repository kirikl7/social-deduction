<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DeductionRule extends Model
{
    protected $guarded = ['id'];
    protected function casts(): array
    {
        return ['recipients' => 'array', 'conditions' => 'array', 'active' => 'boolean'];
    }
    public function type()
    {
        return $this->belongsTo(DeductionType::class, 'deduction_type_id');
    }
    public function limitGroup()
    {
        return $this->belongsTo(LimitGroup::class);
    }
    public function source()
    {
        return $this->belongsTo(LegalSource::class, 'legal_source_id');
    }
}
