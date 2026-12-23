<?php

namespace App\Http\Controllers;

use App\Http\Requests\CalculationRequest;
use App\Http\Resources\TaxCaseResource;
use App\Models\TaxCase;
use App\Services\{CaseService, PdfReportService};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class TaxCaseController
{
    public function index(Request $request)
    {
        $cases = TaxCase::with('result')->where('user_id', $request->user()->id)->orderByDesc('id')->paginate(15);
        return response()->json(['data' => $cases->getCollection()->map(fn ($c) => ['id' => $c->id, 'title' => $c->title, 'year' => $c->year, 'created_at' => $c->created_at->toIso8601String(), 'refund' => $c->result->snapshot['refund'], 'status' => $c->result->snapshot['status']]), 'meta' => ['current_page' => $cases->currentPage(), 'last_page' => $cases->lastPage(), 'total' => $cases->total()]]);
    }
    public function store(CalculationRequest $request, CaseService $service)
    {
        return (new TaxCaseResource($service->create($request->user(), $request->validated())))->response()->setStatusCode(201);
    }
    public function show(TaxCase $case)
    {
        Gate::authorize('view', $case);
        return new TaxCaseResource($case->load(['result', 'checklist']));
    }
    public function destroy(TaxCase $case)
    {
        Gate::authorize('delete', $case);
        $case->delete();
        return response()->noContent();
    }
    public function checklist(Request $request, TaxCase $case, int $item)
    {
        Gate::authorize('update', $case);
        $data = $request->validate(['completed' => 'required|boolean']);
        $check = $case->checklist()->findOrFail($item);
        $check->update($data);
        return response()->json(['data' => ['id' => $check->id, 'completed' => $check->completed]]);
    }
    public function pdf(TaxCase $case, CaseService $service, PdfReportService $pdf)
    {
        Gate::authorize('view', $case);
        return $pdf->download($service->snapshot($case->load(['result', 'checklist'])));
    }
}
