<?php

namespace App\Http\Controllers;

use App\Models\{TaxPeriod, DeductionType, InformationArticle};

class CatalogController
{
    public function index()
    {
        return response()->json(['data' => ['periods' => TaxPeriod::where('active', true)->orderByDesc('year')->get(), 'types' => DeductionType::where('active', true)->orderBy('id')->get()]]);
    }
    public function articles()
    {
        return response()->json(['data' => InformationArticle::with('source')->where('active', true)->orderBy('id')->get()]);
    }
}
