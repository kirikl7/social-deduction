<?php

namespace App\Http\Requests;

use App\Models\{DeductionType};
use App\Support\Money;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CalculationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }
    public function rules(): array
    {
        $money = ['nullable', 'string', 'regex:/^\d{1,10}(?:\.\d{1,2})?$/D'];
        return [
            'year' => ['required', 'integer', Rule::exists('tax_periods', 'year')->where('active', true)],
            'prepared_document_ids' => ['sometimes', 'array', 'max:100'], 'prepared_document_ids.*' => ['integer'],
           'title' => ['sometimes', 'nullable', 'string', 'max:150'], 'profile' => ['required', 'array:resident,income,income_scope,tax_paid,other_deductions,social_used,tax_refunded,charity_income'],
            'profile.resident' => ['required', Rule::in(['yes', 'no', 'unknown'])],
            'profile.income_scope' => ['required', Rule::in(['ordinary', 'special', 'unknown'])],
            'profile.income' => $money, 'profile.tax_paid' => $money, 'profile.charity_income' => $money,
            'profile.other_deductions' => $money, 'profile.social_used' => $money, 'profile.tax_refunded' => $money,
            'expenses' => ['required', 'array', 'min:1', 'max:50'],
            'expenses.*' => ['array:type,amount,expense_date,recipient,recipient_key,params'],
            'expenses.*.type' => ['required', 'string', Rule::exists('deduction_types', 'code')->where('active', true)],
            'expenses.*.amount' => ['required', 'string', 'regex:/^\d{1,10}(?:\.\d{1,2})?$/D', 'numeric', 'gt:0'],
            'expenses.*.expense_date' => ['nullable', 'date_format:Y-m-d'],
            'expenses.*.recipient' => ['required', Rule::in(['self', 'child', 'spouse', 'parent', 'sibling', 'ward', 'former_ward', 'other', 'organization'])],
            'expenses.*.recipient_key' => ['nullable', 'string', 'max:80'], 'expenses.*.params' => ['required', 'array'],
        ];
    }
    public function messages(): array
    {
        return ['required' => 'Заполните обязательное поле.', 'exists' => 'Значение недоступно в справочнике.', 'regex' => 'Введите сумму до 10 цифр и не более 2 знаков после точки.',
            'gt' => 'Сумма должна быть больше нуля.', 'in' => 'Выберите значение из списка.', 'date_format' => 'Дата должна иметь формат ГГГГ-ММ-ДД.', 'max' => 'Превышена допустимая длина или количество.'];
    }
    public function after(): array
    {
        return [function ($validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }
            $types = DeductionType::all()->keyBy('code');
            $children = [];
            foreach ($this->input('expenses', []) as $i => $expense) {
                $root = 'expenses.'.$i;
                if (!empty($expense['expense_date']) && (int) substr($expense['expense_date'], 0, 4) !== (int) $this->input('year')) {
                    $validator->errors()->add($root.'.expense_date', 'Дата расхода не относится к выбранному году.');
                }
                $questions = collect($types[$expense['type']]->form_schema['questions'])->keyBy('key');
                foreach ($expense['params'] as $key => $value) {
                    if ($key === 'other_parent_amount') {
                        if ($value !== null && !preg_match('/^\d{1,10}(?:\.\d{1,2})?$/D', (string) $value)) {
                            $validator->errors()->add($root.'.params.'.$key, 'Некорректная сумма другого родителя.');
                        } continue;
                    }
                    $q = $questions->get($key);
                    if (!$q) {
                        $validator->errors()->add($root.'.params.'.$key, 'Неизвестный параметр расхода.');
                        continue;
                    }
                    if ($value === null) {
                        continue;
                    }
                    $valid = match ($q['type']) {
                        'boolean' => is_bool($value),
                        'number' => is_int($value) && $value >= ($q['min'] ?? 0) && $value <= ($q['max'] ?? 120),
                        'select' => is_string($value) && array_key_exists($value, $q['options']),
                        default => false,
                    };
                    if (!$valid) {
                        $validator->errors()->add($root.'.params.'.$key, 'Недопустимое значение параметра.');
                    }
                }
                if ($expense['type'] === 'education' && in_array($expense['recipient'], ['child', 'ward', 'former_ward'], true)) {
                    $key = mb_strtolower(trim($expense['recipient_key'] ?? ''));
                    if ($key === '') {
                        $validator->errors()->add($root.'.recipient_key', 'Укажите постоянное обозначение ребёнка, например «Ребёнок 1».');
                    }
                    $other = $expense['params']['other_parent_amount'] ?? null;
                    if ($other === null) {
                        $validator->errors()->add($root.'.params.other_parent_amount', 'Укажите сумму, заявляемую другим родителем, или 0.');
                    } elseif (preg_match('/^\d{1,10}(?:\.\d{1,2})?$/D', (string) $other)) {
                        $amount = Money::cents((string) $other);
                        if (isset($children[$key]) && $children[$key] !== $amount) {
                            $validator->errors()->add($root.'.params.other_parent_amount', 'Для одного ребёнка сумма другого родителя должна совпадать во всех расходах.');
                        }
                        $children[$key] = $amount;
                    }
                }
            }
            foreach (['other_deductions' => 'income', 'tax_refunded' => 'tax_paid'] as $part => $whole) {
                if ($this->input('profile.'.$part) !== null && $this->input('profile.'.$whole) !== null && Money::cents((string) $this->input('profile.'.$part)) > Money::cents((string) $this->input('profile.'.$whole))) {
                    $validator->errors()->add('profile.'.$part, 'Сумма не может превышать соответствующий доход или уплаченный налог.');
                }
            }
        }];
    }
}
