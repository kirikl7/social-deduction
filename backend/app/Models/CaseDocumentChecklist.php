<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CaseDocumentChecklist extends Model
{
    protected $guarded = ['id'];
    protected $table = 'case_document_checklist';
    protected function casts(): array
    {
        return ['completed' => 'boolean', 'snapshot' => 'array'];
    }

}
