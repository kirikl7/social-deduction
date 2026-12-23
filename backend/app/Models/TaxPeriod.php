<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TaxPeriod extends Model
{
    protected $guarded = ['id'];
    protected function casts(): array
    {
        return ['year' => 'integer', 'active' => 'boolean'];
    }
    public function brackets()
    {
        return $this->hasMany(TaxBracket::class)->orderBy('lower_bound');
    }
}
