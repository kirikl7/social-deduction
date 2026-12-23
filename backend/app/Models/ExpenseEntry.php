<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ExpenseEntry extends Model
{
    protected $guarded = ['id'];
    protected function casts(): array
    {
        return ['amount' => 'decimal:2', 'params' => 'array', 'expense_date' => 'date'];
    }

}
