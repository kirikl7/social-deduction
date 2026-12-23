<!doctype html>
<html lang="ru"><head><meta charset="utf-8"><style>
@page { margin: 20mm 16mm 19mm; }
body { font-family: "DejaVu Sans", sans-serif; font-size: 10pt; line-height: 1.45; color: #20344c; }
h1 { font-size: 22pt; line-height: 1.2; margin: 5mm 0; } h2 { font-size: 13pt; color: #153d69; margin: 7mm 0 3mm; page-break-after: avoid; }
.expenses-title { page-break-before: always; margin-top: 0; }
.brand { color: #176acf; font-weight: bold; letter-spacing: 1pt; } .muted { color: #617287; font-size: 9pt; }
.summary { background: #edf4fc; padding: 5mm; margin: 5mm 0; } .number { font-size: 22pt; font-weight: bold; color: #154f8f; }
table { width: 100%; border-collapse: collapse; font-size: 9pt; } th { background: #eaf0f6; text-align: left; } td, th { padding: 2.5mm; border-bottom: .3mm solid #dbe3ec; vertical-align: top; }
tr { page-break-inside: avoid; } thead { display: table-header-group; } .right { text-align: right; white-space: nowrap; }
p { margin: 2mm 0; page-break-inside: avoid; } .note { border-left: 1mm solid #a8bed6; padding-left: 3mm; } a { color: #176acf; overflow-wrap: anywhere; }
.footer { position: fixed; bottom: -10mm; left: 0; right: 0; font-size: 8pt; color: #64748b; border-top: .2mm solid #dbe3ec; padding-top: 2mm; }
</style></head><body>
@php
$money = fn ($v) => $v === null ? 'Не определено' : \App\Support\Money::display(\App\Support\Money::cents($v));
$statuses = ['eligible'=>'Предварительно соответствует условиям','ineligible'=>'Не соответствует условиям','insufficient_data'=>'Недостаточно данных','needs_review'=>'Требуется дополнительная проверка'];
$recipients = ['self'=>'За себя','child'=>'Ребёнок','spouse'=>'Супруг(а)','parent'=>'Родитель','sibling'=>'Брат / сестра','ward'=>'Подопечный','former_ward'=>'Бывший подопечный','other'=>'Другое лицо','organization'=>'Организация'];
@endphp
<div class="footer">Вычет · информационный помощник · расчёт за {{ $result['year'] }} год</div>
<div class="brand">ВЫЧЕТ / ПОМОЩНИК</div>
<h1>Отчёт о социальном<br>налоговом вычете</h1>
<p>Налоговый период: <strong>{{ $result['year'] }} год</strong></p>
<p class="muted">Сформирован: {{ now()->format('d.m.Y H:i') }} (Москва). Расчёт: {{ \Carbon\Carbon::parse($result['generated_at'])->format('d.m.Y H:i') }}.</p>
<div class="summary"><p>Предварительный дополнительный возврат</p><div class="number">{{ $money($result['refund']) }}</div><p>{{ $statuses[$result['status']] }}</p></div>
<p class="note">{{ $result['disclaimer'] }}</p>
<h2>1. Исходные сведения</h2>
<table><tr><td>Налоговое резидентство</td><td>{{ ['yes'=>'Да','no'=>'Нет','unknown'=>'Не определено'][$result['profile']['resident']] }}</td></tr>
<tr><td>Доход основной базы</td><td>{{ $money($result['profile']['income'] ?? null) }}</td></tr>
<tr><td>Уплаченный НДФЛ</td><td>{{ $money($result['profile']['tax_paid'] ?? null) }}</td></tr>
<tr><td>Другие вычеты (база)</td><td>{{ $money($result['profile']['other_deductions'] ?? '0') }}</td></tr>
<tr><td>Ранее использованная социальная база</td><td>{{ $money($result['profile']['social_used'] ?? '0') }}</td></tr>
<tr><td>Ранее возвращённый НДФЛ</td><td>{{ $money($result['profile']['tax_refunded'] ?? '0') }}</td></tr>
<tr><td>Облагаемый доход для благотворительности</td><td>{{ $money($result['profile']['charity_income'] ?? $result['profile']['income'] ?? null) }}</td></tr>
<tr><td>Состав дохода</td><td>{{ ['ordinary'=>'Обычная основная база','special'=>'Есть специальные базы','unknown'=>'Не определено'][$result['profile']['income_scope']] }}</td></tr>
</table>
<h2 class="expenses-title">2. Расходы</h2>
<table><thead><tr><th>Расход / получатель</th><th class="right">Оплачено</th><th class="right">В пределах лимитов</th></tr></thead><tbody>
@foreach ($result['expenses'] as $expense)
<tr><td><strong>{{ $expense['type_name'] }}</strong><br>{{ !empty($expense['recipient_key']) ? $expense['recipient_key'] : ($recipients[$expense['recipient']] ?? $expense['recipient']) }}<br><span class="muted">{{ $expense['expense_date'] ?? 'Дата не указана' }}</span></td><td class="right">{{ $money($expense['amount']) }}</td><td class="right">{{ $money($expense['accepted']) }}</td></tr>
@endforeach
<tr><td><strong>Всего</strong></td><td class="right">{{ $money($result['total_expenses']) }}</td><td class="right">{{ $money($result['accepted_expenses']) }}</td></tr></tbody></table>
@foreach ($result['expenses'] as $expense)
<p><strong>{{ $expense['number'] }}. {{ $expense['type_name'] }} — {{ $statuses[$expense['status']] }}</strong></p>
@foreach ($expense['reasons'] as $reason)<p>{{ $reason }}</p>@endforeach
@foreach ($expense['answers'] ?? [] as $answer)<p class="muted">{{ $answer['label'] }} — {{ $answer['value'] }}</p>@endforeach
@endforeach
<h2>3. Лимиты и расчёт</h2>
@foreach ($result['limits'] as $limit)
<p><strong>{{ $limit['name'] }} {{ $limit['recipient_key'] ?? '' }}</strong>: предел {{ $limit['limit'] === null ? 'без общего ограничения' : $money($limit['limit']) }}, использовано {{ $money($limit['used']) }}.</p>
@endforeach
@foreach ($result['explanation'] as $text)<p>{{ $text }}</p>@endforeach
@foreach ($result['warnings'] as $text)<p class="note">{{ $text }}</p>@endforeach
<p>База вычета с учётом дохода: {{ $money($result['deduction']) }}. Дополнительная база: {{ $money($result['additional_deduction']) }}.</p>
<h2>4. Документы</h2>
@forelse ($result['documents'] as $document)<p><strong>{{ $document['completed'] ? '[Готово]' : '[ ]' }} {{ $document['name'] }}</strong><br>{{ $document['description'] }}</p>@empty<p>Нет расходов, для которых сформирован перечень. Уточните исходные данные.</p>@endforelse
<h2>5. Дальнейшие действия</h2>
@foreach ($result['actions'] as $text)<p>{{ $loop->iteration }}. {{ $text }}</p>@endforeach
<h2>6. Применённые правила и источники</h2>
@foreach ($result['rules'] as $rule)<p class="muted">{{ $rule['code'] }}: {{ $rule['name'] }} ({{ $rule['start_year'] }}–{{ $rule['end_year'] }}), группа «{{ $rule['limit_group']['name'] }}».</p>@endforeach
@foreach ($result['sources'] as $source)<p><strong>{{ $source['title'] }}</strong><br><a href="{{ $source['url'] }}">{{ $source['url'] }}</a><br><span class="muted">Проверено: {{ substr($source['checked_on'], 0, 10) }}.</span></p>@endforeach
<p class="note">{{ $result['disclaimer'] }}</p>
</body></html>
