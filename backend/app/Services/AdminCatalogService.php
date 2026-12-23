<?php

namespace App\Services;

use App\Models\{AdminAuditLog, DeductionRule, LimitGroup, TaxCase};
use App\Support\{AdminSchema};
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AdminCatalogService
{
    public function __construct(private AdminSchema $schema, private ProgressiveTaxService $tax)
    {
    }
    public function save(string $entity, ?int $id, array $data, int $userId)
    {
        return DB::transaction(function () use ($entity, $id, $data, $userId) {
            // Сериализует изменение справочников; не допускает гонку проверки пересечений.
            if (DB::getDriverName() === 'pgsql') {
                DB::select('SELECT pg_advisory_xact_lock(?)', [2192026]);
            }
            $model = $this->schema->model($entity);
            $record = $id ? $model::lockForUpdate()->findOrFail($id) : new $model();
            if ($id && (int) $record->revision !== (int) $data['revision']) {
                abort(409, 'Запись изменена. Обновите список и повторите редактирование.');
            }
            $before = $record->exists ? $record->toArray() : null;
            unset($data['updated_at'], $data['revision']);
            $this->validateBusiness($entity, $id, $data);
            $brackets = $data['brackets'] ?? null;
            unset($data['brackets']);
            $record->fill($data);
            if ($id) {
                $record->revision++;
            }
            $record->save();
            $record->refresh();
            if ($brackets !== null) {
                $record->brackets()->delete();
                foreach ($brackets as $bracket) {
                    $record->brackets()->create($bracket);
                } $record->load('brackets');
            }
            AdminAuditLog::create(['user_id' => $userId, 'entity' => $entity, 'entity_id' => $record->id, 'action' => $id ? 'update' : 'create', 'before' => $before, 'after' => $record->toArray()]);
            return $record;
        });
    }
    private function validateBusiness(string $entity, ?int $id, array $data): void
    {
        $error = fn (string $field, string $message) => throw ValidationException::withMessages([$field => $message]);
        if ($entity === 'limits') {
            if (in_array($data['method'], ['shared', 'per_recipient'], true) && !isset($data['amount'])) {
                $error('amount', 'Укажите денежный лимит.');
            }
            if ($data['method'] === 'income_share' && !isset($data['percentage_bps'])) {
                $error('percentage_bps', 'Укажите долю в базисных пунктах: 2500 = 25%.');
            }
            if ($data['active'] && LimitGroup::where('code', $data['code'])->where('active', true)->where('id', '!=', $id ?? 0)->where('start_year', '<=', $data['end_year'])->where('end_year', '>=', $data['start_year'])->exists()) {
                $error('start_year', 'Активные периоды группы лимита пересекаются.');
            }
            if ($id && DeductionRule::where('limit_group_id', $id)->where(fn ($q) => $q->where('start_year', '<', $data['start_year'])->orWhere('end_year', '>', $data['end_year']))->exists()) {
                $error('start_year', 'Период лимита должен покрывать периоды связанных правил.');
            }
        }
        if ($entity === 'rules') {
            $group = LimitGroup::findOrFail($data['limit_group_id']);
            if ($group->start_year > $data['start_year'] || $group->end_year < $data['end_year']) {
                $error('limit_group_id', 'Период группы лимита не покрывает весь период правила.');
            }
            if ($data['active'] && !$group->active) {
                $error('limit_group_id', 'Нельзя активировать правило с отключённым лимитом.');
            }
            $overlaps = DeductionRule::where('deduction_type_id', $data['deduction_type_id'])->where('active', true)->where('id', '!=', $id ?? 0)->where('start_year', '<=', $data['end_year'])->where('end_year', '>=', $data['start_year'])->get();
            foreach ($overlaps as $other) {
                if ($data['active'] && array_intersect($data['recipients'], $other->recipients)) {
                    $error('recipients', 'Правило пересекается по году и получателю с '.$other->code.'.');
                }
            }
            foreach ($data['conditions'] as $condition) {
                if ($condition['operator'] === 'in' && !is_array($condition['value'])) {
                    $error('conditions', 'Для оператора in значение должно быть массивом.');
                }
                if (in_array($condition['operator'], ['lt', 'gte'], true) && !is_int($condition['value'])) {
                    $error('conditions', 'Для сравнения требуется целое число.');
                }
            }
        }
        if ($entity === 'periods') {
            try {
                $this->tax->tax(0, $data['brackets']);
            } catch (\LogicException $e) {
                $error('brackets', $e->getMessage());
            }
            if ($id && TaxCase::where('tax_period_id', $id)->exists() && (int) $data['year'] !== (int) DB::table('tax_periods')->where('id', $id)->value('year')) {
                $error('year', 'Год использован в расчётах. Создайте новый период.');
            }
        }
        if ($entity === 'types') {
            foreach ($data['form_schema']['questions'] as $question) {
                if ($question['type'] === 'select' && (!isset($question['options']) || !is_array($question['options']) || !$question['options'])) {
                    $error('form_schema', 'Для списка вариантов нужен непустой объект options.');
                }
            }
        }
    }
    public function delete(string $entity, int $id, int $userId): void
    {
        try {
            DB::transaction(function () use ($entity, $id, $userId): void {
                $model = $this->schema->model($entity);
                $record = $model::findOrFail($id);
                $before = $record->toArray();
                $record->delete();
                AdminAuditLog::create(['user_id' => $userId, 'entity' => $entity, 'entity_id' => $id, 'action' => 'delete', 'before' => $before]);
            });
        } catch (QueryException $e) {
            if (in_array($e->getCode(), ['23000', '23503'], true)) {
                abort(409, 'Запись используется. Отключите её вместо удаления.');
            }
            throw $e;
        }
    }
}
