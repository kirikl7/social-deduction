<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LegalSource extends Model
{
    protected $guarded = ['id'];
    protected function casts(): array
    {
        return ['checked_on' => 'date:Y-m-d', 'active' => 'boolean'];
    }

}
