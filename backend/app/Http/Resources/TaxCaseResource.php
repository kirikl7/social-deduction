<?php

namespace App\Http\Resources;

use App\Services\CaseService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TaxCaseResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return ['id' => $this->id, 'title' => $this->title, 'year' => $this->year,
            'created_at' => $this->created_at->toIso8601String(), 'result' => app(CaseService::class)->snapshot($this->resource)];
    }
}
