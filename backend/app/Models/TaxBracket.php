<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TaxBracket extends Model
{
    protected $guarded = ['id'];
    protected function casts(): array
    {
        return ['lower_bound' => 'decimal:2', 'upper_bound' => 'decimal:2', 'rate_bps' => 'integer'];
    }

}
