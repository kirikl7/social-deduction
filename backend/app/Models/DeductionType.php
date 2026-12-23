<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DeductionType extends Model
{
    protected $guarded = ['id'];
    protected function casts(): array
    {
        return ['form_schema' => 'array', 'active' => 'boolean'];
    }

}
