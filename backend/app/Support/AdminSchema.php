<?php

namespace App\Support;

use App\Models\{DeductionType, DeductionRule, LimitGroup, RequiredDocument, DeductionTypeDocument, LegalSource, InformationArticle, TaxPeriod};
use Illuminate\Validation\Rule;

final class AdminSchema
{
    public const MODELS = ['types' => DeductionType::class, 'rules' => DeductionRule::class, 'limits' => LimitGroup::class,
        'documents' => RequiredDocument::class, 'mappings' => DeductionTypeDocument::class, 'sources' => LegalSource::class,
        'articles' => InformationArticle::class, 'periods' => TaxPeriod::class];
    public function model(string $entity): string
    {
        abort_unless(isset(self::MODELS[$entity]), 404);
        return self::MODELS[$entity];
    }
    public function rules(string $entity, ?int $id): array
    {
        $table = (new ($this->model($entity))())->getTable();
        $code = ['required', 'regex:/^[a-z][a-z0-9_-]{1,79}$/D', Rule::unique($table, 'code')->ignore($id)];
        $name = ['required', 'string', 'max:255'];
        $text = ['required', 'string', 'max:20000'];
        $active = ['required', 'boolean'];
        $source = ['required', 'integer', 'exists:legal_sources,id'];
        $years = ['start_year' => 'required|integer|between:2000,2100', 'end_year' => 'required|integer|gte:start_year|between:2000,2100'];
        $rules = match ($entity) {
            'types' => ['code' => $code, 'name' => $name, 'description' => $text, 'active' => $active, 'form_schema' => 'required|array',
                'form_schema.recipients' => 'required|array|min:1', 'form_schema.recipients.*' => Rule::in(['self', 'child', 'spouse', 'parent', 'sibling', 'ward', 'former_ward', 'other', 'organization']),
                'form_schema.questions' => 'present|array|max:40', 'form_schema.questions.*.key' => 'required|regex:/^[a-z][a-z0-9_]{0,79}$/D|distinct',
                'form_schema.questions.*.label' => 'required|string|max:400', 'form_schema.questions.*.type' => ['required', Rule::in(['boolean', 'number', 'select'])]],
            'sources' => ['code' => $code, 'title' => 'required|string|max:400', 'url' => ['required', 'url:https', 'max:2000'], 'description' => $text, 'checked_on' => 'required|date_format:Y-m-d', 'active' => $active],
            'articles' => ['slug' => ['required', 'regex:/^[a-z][a-z0-9-]{1,99}$/D', Rule::unique($table, 'slug')->ignore($id)], 'title' => $name, 'body' => $text, 'legal_source_id' => $source, 'active' => $active],
            'documents' => ['code' => $code, 'name' => $name, 'description' => $text, 'legal_source_id' => $source, 'active' => $active],
            'limits' => array_merge($years, ['code' => ['required', 'regex:/^[a-z][a-z0-9_-]{1,79}$/D'], 'name' => $name, 'active' => $active, 'legal_source_id' => $source,
                'method' => ['required', Rule::in(['shared', 'per_recipient', 'income_share', 'unlimited'])], 'amount' => ['nullable', 'regex:/^\d{1,10}(?:\.\d{1,2})?$/D'], 'percentage_bps' => 'nullable|integer|between:1,10000']),
            'rules' => array_merge($years, ['code' => $code, 'name' => $name, 'description' => $text, 'active' => $active, 'legal_source_id' => $source,
                'deduction_type_id' => 'required|integer|exists:deduction_types,id', 'limit_group_id' => 'required|integer|exists:limit_groups,id',
                'recipients' => 'required|array|min:1', 'recipients.*' => ['required', Rule::in(['self', 'child', 'spouse', 'parent', 'sibling', 'ward', 'former_ward', 'other', 'organization'])],
                'review_message' => 'nullable|string|max:1500',
                'conditions' => 'present|array|max:40', 'conditions.*.path' => ['required', 'regex:/^(params\.[a-z][a-z0-9_]*|recipient)$/D'],
                'conditions.*.operator' => ['required', Rule::in(['eq', 'in', 'lt', 'gte'])], 'conditions.*.value' => 'present',
                'conditions.*.message' => 'required|string|max:600', 'conditions.*.when' => 'sometimes|array']),
            'mappings' => array_merge($years, ['deduction_type_id' => 'required|integer|exists:deduction_types,id', 'required_document_id' => 'required|integer|exists:required_documents,id', 'conditions' => 'present|array']),
            'periods' => ['year' => ['required', 'integer', 'between:2000,2100', Rule::unique('tax_periods', 'year')->ignore($id)], 'name' => $name, 'active' => $active, 'legal_source_id' => $source,
                'brackets' => 'required|array|min:1|max:12', 'brackets.*.lower_bound' => ['required', 'regex:/^\d{1,10}(?:\.\d{1,2})?$/D'],
                'brackets.*.upper_bound' => ['nullable', 'regex:/^\d{1,10}(?:\.\d{1,2})?$/D'], 'brackets.*.rate_bps' => 'required|integer|between:1,10000'],
        };
        if ($id) {
            $rules['revision'] = ['required', 'integer', 'min:1'];
        }
        return $rules;
    }
}
