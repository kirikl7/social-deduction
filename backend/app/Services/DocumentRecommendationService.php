<?php

namespace App\Services;

use App\Models\DeductionTypeDocument;
use App\Support\ConditionMatcher;

class DocumentRecommendationService
{
    public function __construct(private ConditionMatcher $matcher)
    {
    }
    public function recommend(int $year, array $expenses): array
    {
        $mappings = DeductionTypeDocument::with('document')->where('start_year', '<=', $year)->where('end_year', '>=', $year)->get();
        $documents = [];
        foreach ($expenses as $expense) {
            if ($expense['status'] === 'ineligible') {
                continue;
            }
            foreach ($mappings as $map) {
                if ($map->deduction_type_id !== $expense['type_id'] || !$map->document->active || !$this->matcher->matches($expense, $map->conditions)) {
                    continue;
                }
                $doc = $map->document;
                $documents[$doc->id] = ['id' => $doc->id, 'name' => $doc->name, 'description' => $doc->description, 'legal_source_id' => $doc->legal_source_id, 'completed' => false];
            }
        }
        return array_values($documents);
    }
    public function actions(int $year): array
    {
        return [
            'Уточните ответы, отмеченные как недостаточные или требующие проверки. Сверьте суммы со справками.',
            'Подготовьте документы из персонального списка. Проверьте переданные организациями сведения в личном кабинете ФНС.',
            'Подайте 3-НДФЛ за '.$year.' год через личный кабинет ФНС. Возможность упрощённого порядка проверьте для выбранного года и категории на сайте ФНС; для благотворительности и лекарств он не применяется.',
            'Перед подачей проверьте другие вычеты, ранее возвращённый налог и срок обращения. Для старых периодов общий срок возврата обычно ограничен тремя годами.',
            'После проверки укажите реквизиты для возврата в официальном сервисе ФНС. Это приложение не отправляет документы.',
        ];
    }
}
