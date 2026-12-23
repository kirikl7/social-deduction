<?php

namespace App\Http\Controllers;

use App\Http\Requests\CalculationRequest;
use App\Services\{TaxDeductionCalculator, PdfReportService};

class CalculationController
{
    public function preview(CalculationRequest $request, TaxDeductionCalculator $calculator)
    {
        return response()->json(['data' => $calculator->calculate($request->validated())]);
    }
    public function pdf(CalculationRequest $request, TaxDeductionCalculator $calculator, PdfReportService $pdf)
    {
        return $pdf->download($calculator->calculate($request->validated()));
    }
}
