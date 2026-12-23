<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TaxCase extends Model
{
    protected $guarded = ['id'];
    protected function casts(): array
    {
        return ['profile' => 'array', 'year' => 'integer'];
    }
    public function expenses()
    {
        return $this->hasMany(ExpenseEntry::class)->orderBy('id');
    }
    public function result()
    {
        return $this->hasOne(CaseResult::class);
    }
    public function checklist()
    {
        return $this->hasMany(CaseDocumentChecklist::class);
    }
}
