<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CaseResult extends Model
{
    protected $guarded = ['id'];
    protected function casts(): array
    {
        return ['snapshot' => 'array'];
    }

}
