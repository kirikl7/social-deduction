<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class CalculationTest extends TestCase
{
    use RefreshDatabase;
    public static function boundaries(): array
    {
        return [['1.00','1.00','0.00'],['149999.00','149999.00','19500.00'],['150000.00','150000.00','19500.00'],['150001.00','150000.00','19500.00']];
    }
    #[DataProvider('boundaries')]
    public function test_shared_limit_boundaries(string $amount, string $accepted, string $refund): void
    {
        $this->postJson('/api/calculations/preview', $this->payload([$this->expense('treatment', $amount)]))->assertOk()->assertJsonPath('data.accepted_expenses', $accepted)->assertJsonPath('data.refund', $refund);
    }
    public function test_old_period_limit(): void
    {
        $this->postJson('/api/calculations/preview', $this->payload([$this->expense('treatment', '200000')], 2023))->assertOk()->assertJsonPath('data.accepted_expenses', '120000.00')->assertJsonPath('data.refund', '15600.00');
    }
    public function test_multiple_categories_share_one_limit(): void
    {
        $r = $this->postJson('/api/calculations/preview', $this->payload([$this->expense(),$this->expense('education', '100000')]))->assertOk();
        $r->assertJsonPath('data.accepted_expenses', '150000.00')->assertJsonPath('data.expenses.1.accepted', '50000.00')->assertJsonCount(1, 'data.limits');
    }
    public function test_expensive_treatment_has_no_shared_limit(): void
    {
        $this->postJson('/api/calculations/preview', $this->payload([$this->expense('treatment', '200000'),$this->expense('expensive_treatment', '300000')]))->assertOk()->assertJsonPath('data.accepted_expenses', '450000.00')->assertJsonPath('data.refund', '58500.00');
    }
    public function test_child_limit_shared_across_entries_and_parents(): void
    {
        $child = ['recipient' => 'child','recipient_key' => 'Ребёнок 1','params' => ['age' => 12,'full_time' => true,'other_parent_amount' => '30000']];
        $this->postJson('/api/calculations/preview', $this->payload([$this->expense('education', '60000', $child),$this->expense('education', '60000', $child),$this->expense()]))->assertOk()->assertJsonPath('data.accepted_expenses', '180000.00')->assertJsonPath('data.expenses.1.accepted', '20000.00');
    }
    public function test_different_children_have_separate_limits(): void
    {
        $child = ['recipient' => 'child','recipient_key' => 'А','params' => ['age' => 12,'full_time' => true,'other_parent_amount' => '0']];
        $second = $child;
        $second['recipient_key'] = 'Б';
        $this->postJson('/api/calculations/preview', $this->payload([$this->expense('education', '200000', $child),$this->expense('education', '200000', $second)]))->assertOk()->assertJsonPath('data.accepted_expenses', '220000.00');
    }
    public function test_old_child_limit(): void
    {
        $this->postJson('/api/calculations/preview', $this->payload([$this->expense('education', '200000', ['recipient' => 'child','recipient_key' => 'А','params' => ['age' => 12,'full_time' => true,'other_parent_amount' => '0']])], 2023))->assertOk()->assertJsonPath('data.accepted_expenses', '50000.00');
    }
    public function test_inconsistent_other_parent_amount_is_rejected(): void
    {
        $child = ['recipient' => 'child','recipient_key' => 'А','params' => ['age' => 12,'full_time' => true,'other_parent_amount' => '0']];
        $other = $child;
        $other['params']['other_parent_amount'] = '10';
        $this->postJson('/api/calculations/preview', $this->payload([$this->expense('education', '200000', $child),$this->expense('education', '200000', $other)]))->assertUnprocessable();
    }
    public function test_spouse_education_starts_in_2024(): void
    {
        $e = $this->expense('education', '100000', ['recipient' => 'spouse','params' => ['full_time' => true]]);
        $this->postJson('/api/calculations/preview', $this->payload([$e], 2023))->assertOk()->assertJsonPath('data.status', 'ineligible');
        $this->postJson('/api/calculations/preview', $this->payload([$e], 2024))->assertOk()->assertJsonPath('data.refund', '13000.00');
    }
    public function test_missing_answer_does_not_add_expense(): void
    {
        $e = $this->expense();
        unset($e['params']['provider_valid']);
        $this->postJson('/api/calculations/preview', $this->payload([$e]))->assertOk()->assertJsonPath('data.status', 'insufficient_data')->assertJsonPath('data.accepted_expenses', '0.00');
    }
    public function test_no_residency(): void
    {
        $p = $this->payload();
        $p['profile']['resident'] = 'no';
        $this->postJson('/api/calculations/preview', $p)->assertOk()->assertJsonPath('data.status', 'ineligible')->assertJsonPath('data.refund', '0.00');
    }
    public function test_manual_review(): void
    {
        $p = $this->payload([$this->expense('treatment', '1000', ['params' => ['special_case' => true]])]);
        $this->postJson('/api/calculations/preview', $p)->assertOk()->assertJsonPath('data.status', 'needs_review')->assertJsonPath('data.accepted_expenses', '0.00');
    }
    public function test_unknown_income_or_tax_does_not_invent_refund(): void
    {
        $p = $this->payload();
        $p['profile']['income'] = null;
        $this->postJson('/api/calculations/preview', $p)->assertOk()->assertJsonPath('data.refund', null);
        $p = $this->payload();
        $p['profile']['tax_paid'] = null;
        $this->postJson('/api/calculations/preview', $p)->assertOk()->assertJsonPath('data.refund', null);
    }
    public function test_zero_income(): void
    {
        $p = $this->payload();
        $p['profile']['income'] = '0';
        $p['profile']['tax_paid'] = '0';
        $this->postJson('/api/calculations/preview', $p)->assertOk()->assertJsonPath('data.refund', '0.00')->assertJsonPath('data.status', 'ineligible');
    }
    public function test_charity_has_separate_income_limit(): void
    {
        $this->postJson('/api/calculations/preview', $this->payload([$this->expense('charity', '400000'),$this->expense()]))->assertOk()->assertJsonPath('data.accepted_expenses', '350000.00');
    }
    public function test_charity_unknown_income_is_not_zero_limit(): void
    {
        $p = $this->payload([$this->expense('charity', '400000')]);
        $p['profile']['income'] = null;
        $this->postJson('/api/calculations/preview', $p)->assertOk()->assertJsonPath('data.expenses.0.status', 'insufficient_data');
    }
    public function test_progressive_2025_crossing_boundary(): void
    {
        $p = $this->payload([$this->expense('treatment', '150000')], 2025);
        $p['profile']['income'] = '2500000';
        $p['profile']['tax_paid'] = '327000';
        $this->postJson('/api/calculations/preview', $p)->assertOk()->assertJsonPath('data.refund', '21500.00');
    }
    public function test_previous_social_deduction_is_not_refunded_twice(): void
    {
        $p = $this->payload([$this->expense('treatment', '150000')]);
        $p['profile']['social_used'] = '100000';
        $p['profile']['tax_refunded'] = '13000';
        $this->postJson('/api/calculations/preview', $p)->assertOk()->assertJsonPath('data.refund', '6500.00');
    }
    public function test_underpaid_tax_is_not_promised_as_refund(): void
    {
        $p = $this->payload();
        $p['profile']['tax_paid'] = '5000';
        $this->postJson('/api/calculations/preview', $p)->assertOk()->assertJsonPath('data.refund', '0.00');
    }
    public static function invalidAmounts(): array
    {
        return [['0'],['-1'],['0.00'],['1.001'],['1e3'],['abc'],[1.23]];
    }
    #[DataProvider('invalidAmounts')]
    public function test_invalid_amounts(mixed $amount): void
    {
        $p = $this->payload();
        $p['expenses'][0]['amount'] = $amount;
        $this->postJson('/api/calculations/preview', $p)->assertUnprocessable();
    }
    public function test_expense_date_and_unsupported_period(): void
    {
        $p = $this->payload();
        $p['expenses'][0]['expense_date'] = '2023-01-01';
        $this->postJson('/api/calculations/preview', $p)->assertUnprocessable();
        $p = $this->payload();
        $p['year'] = 2030;
        $this->postJson('/api/calculations/preview', $p)->assertUnprocessable();
    }
    public function test_child_medical_age_conditions(): void
    {
        $e = $this->expense('treatment', '1000', ['recipient' => 'child','params' => ['age' => 22,'full_time' => false]]);
        $this->postJson('/api/calculations/preview', $this->payload([$e]))->assertOk()->assertJsonPath('data.status', 'ineligible');
        $e['params']['full_time'] = true;
        $this->postJson('/api/calculations/preview', $this->payload([$e]))->assertOk()->assertJsonPath('data.status', 'eligible');
    }
    public function test_medicine_requires_prescription(): void
    {
        $this->postJson('/api/calculations/preview', $this->payload([$this->expense('medicines', '1000', ['params' => ['prescribed' => false]])]))->assertOk()->assertJsonPath('data.status', 'ineligible');
    }

    public static function categoryConditions(): array
    {
        return [
            ['fitness', ['own_funds' => true,'provider_listed' => true,'service_listed' => true], 'eligible'],
            ['fitness', ['own_funds' => true,'provider_listed' => false,'service_listed' => true], 'ineligible'],
            ['dms', ['own_funds' => true,'provider_valid' => true,'medical_only' => true], 'eligible'],
            ['dms', ['own_funds' => true,'provider_valid' => true,'medical_only' => false], 'ineligible'],
            ['pension_insurance', ['own_funds' => true,'provider_valid' => true], 'eligible'],
            ['life_insurance', ['own_funds' => true,'provider_valid' => true,'contract_years' => 5,'beneficiary_valid' => true], 'eligible'],
            ['life_insurance', ['own_funds' => true,'provider_valid' => true,'contract_years' => 4,'beneficiary_valid' => true], 'ineligible'],
            ['life_insurance', ['own_funds' => true,'provider_valid' => true,'contract_years' => 5,'beneficiary_valid' => false], 'ineligible'],
            ['medicines', ['own_funds' => false,'prescribed' => true], 'ineligible'],
        ];
    }
    #[DataProvider('categoryConditions')]
    public function test_category_conditions(string $type, array $params, string $status): void
    {
        $e = ['type' => $type,'amount' => '10000.00','recipient' => 'self','params' => $params];
        $this->postJson('/api/calculations/preview', $this->payload([$e]))->assertOk()->assertJsonPath('data.expenses.0.status', $status);
    }
    public function test_top_rate_and_tax_base_cap(): void
    {
        $p = $this->payload([$this->expense('treatment', '150000')], 2025);
        $p['profile']['income'] = '60000000';
        $p['profile']['tax_paid'] = '11602000';
        $this->postJson('/api/calculations/preview', $p)->assertOk()->assertJsonPath('data.refund', '33000.00');
        $p = $this->payload([$this->expense('expensive_treatment', '2000000')]);
        $this->postJson('/api/calculations/preview', $p)->assertOk()->assertJsonPath('data.deduction', '1000000.00')->assertJsonPath('data.refund', '130000.00');
    }
    public function test_new_period_without_rules_requires_review(): void
    {
        $period = \App\Models\TaxPeriod::create(['year' => 2026,'name' => '2026','active' => true,'legal_source_id' => \App\Models\LegalSource::first()->id]);
        $period->brackets()->create(['lower_bound' => '0','upper_bound' => null,'rate_bps' => 1300]);
        $this->postJson('/api/calculations/preview', $this->payload([], 2026))->assertOk()->assertJsonPath('data.status', 'needs_review');
    }
    public static function supportedYears(): array
    {
        return [[2023], [2024], [2025]];
    }
    #[DataProvider('supportedYears')]
    public function test_former_ward_medical_expense_is_referred_for_review(int $year): void
    {
        $expense = $this->expense('treatment', '10000', ['recipient' => 'former_ward', 'params' => ['age' => 20, 'full_time' => true]]);
        $this->postJson('/api/calculations/preview', $this->payload([$expense], $year))
            ->assertOk()->assertJsonPath('data.status', 'needs_review')
            ->assertJsonPath('data.expenses.0.status', 'needs_review')
            ->assertJsonPath('data.accepted_expenses', '0.00');
    }
    public function test_source_calendar_date_does_not_shift_with_timezone(): void
    {
        \App\Models\LegalSource::where('code', 'medical')->update(['checked_on' => '2024-01-01']);
        $response = $this->postJson('/api/calculations/preview', $this->payload())->assertOk();
        $source = collect($response->json('data.sources'))->firstWhere('code', 'medical');
        $this->assertSame('2024-01-01', $source['checked_on']);
    }
}
