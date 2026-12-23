<?php

namespace App\Http\Controllers;

use App\Models\AdminAuditLog;
use App\Services\AdminCatalogService;
use App\Support\AdminSchema;
use Illuminate\Http\Request;

class AdminController
{
    public function __construct(private AdminSchema $schema, private AdminCatalogService $service)
    {
    }
    public function index(string $entity)
    {
        $model = $this->schema->model($entity);
        $q = $model::query();
        if ($entity === 'periods') {
            $q->with('brackets');
        }
        return response()->json(['data' => $q->orderBy('id')->limit(2000)->get()]);
    }
    public function store(Request $request, string $entity)
    {
        return response()->json(['data' => $this->service->save($entity, null, $request->validate($this->schema->rules($entity, null)), $request->user()->id)], 201);
    }
    public function update(Request $request, string $entity, int $id)
    {
        return response()->json(['data' => $this->service->save($entity, $id, $request->validate($this->schema->rules($entity, $id)), $request->user()->id)]);
    }
    public function destroy(Request $request, string $entity, int $id)
    {
        $this->service->delete($entity, $id, $request->user()->id);
        return response()->noContent();
    }
    public function audit()
    {
        return response()->json(['data' => AdminAuditLog::orderByDesc('id')->limit(100)->get()]);
    }
}
