<?php

namespace Tests\Feature;

use App\Models\{LimitGroup};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AccessTest extends TestCase
{
    use RefreshDatabase;
    public function test_anonymous_cannot_access_private_api(): void
    {
        $this->getJson('/api/cases')->assertUnauthorized();
        $this->getJson('/api/admin/rules')->assertUnauthorized();
    }
    public function test_create_history_open_delete(): void
    {
        $this->actingAs($this->user());
        $r = $this->postJson('/api/cases', $this->payload([$this->expense(),$this->expense('education', '10000')]))->assertCreated();
        $id = $r->json('data.id');
        $this->assertDatabaseCount('expense_entries', 2);
        $this->getJson('/api/cases')->assertOk()->assertJsonPath('meta.total', 1);
        $this->getJson('/api/cases/'.$id)->assertOk()->assertJsonPath('data.result.refund', '14300.00');
        $this->deleteJson('/api/cases/'.$id)->assertNoContent();
        $this->assertDatabaseCount('expense_entries', 0);
        $this->assertDatabaseCount('case_results', 0);
    }
    public function test_foreign_case_pdf_delete_and_checklist_are_forbidden(): void
    {
        $this->actingAs($this->user());
        $r = $this->postJson('/api/cases', $this->payload())->assertCreated();
        $id = $r->json('data.id');
        $item = $r->json('data.result.documents.0.checklist_id');
        $this->postJson('/api/auth/logout')->assertNoContent();
        $this->actingAs($this->user());
        $this->getJson('/api/cases/'.$id)->assertForbidden();
        $this->getJson('/api/cases/'.$id.'/pdf')->assertForbidden();
        $this->deleteJson('/api/cases/'.$id)->assertForbidden();
        $this->patchJson('/api/cases/'.$id.'/checklist/'.$item, ['completed' => true])->assertForbidden();
    }
    public function test_user_cannot_admin_and_admin_can(): void
    {
        $this->actingAs($this->user());
        $this->getJson('/api/admin/rules')->assertForbidden();
        $this->postJson('/api/admin/sources', [])->assertForbidden();
        $this->postJson('/api/auth/logout')->assertNoContent();
        $this->actingAs($this->user('ADMIN'));
        $this->getJson('/api/admin/rules')->assertOk();
    }
    public function test_document_checklist_is_saved(): void
    {
        $this->actingAs($this->user());
        $r = $this->postJson('/api/cases', $this->payload());
        $id = $r->json('data.id');
        $item = $r->json('data.result.documents.0.checklist_id');
        $this->patchJson('/api/cases/'.$id.'/checklist/'.$item, ['completed' => true])->assertOk();
        $this->getJson('/api/cases/'.$id)->assertJsonPath('data.result.documents.0.completed', true);
    }
    public function test_admin_limit_change_affects_new_results_only(): void
    {
        $this->actingAs($this->user('ADMIN'));
        $p = $this->payload([$this->expense('treatment', '250000')]);
        $id = $this->postJson('/api/cases', $p)->json('data.id');
        $g = LimitGroup::where('code', 'social')->where('start_year', 2024)->first();
        $d = $g->toArray();
        $d['amount'] = '200000.00';
        $this->putJson('/api/admin/limits/'.$g->id, $d)->assertOk();
        $this->assertDatabaseCount('admin_audit_logs', 1);
        $this->postJson('/api/calculations/preview', $p)->assertJsonPath('data.accepted_expenses', '200000.00');
        $this->getJson('/api/cases/'.$id)->assertJsonPath('data.result.accepted_expenses', '150000.00');
        $this->putJson('/api/admin/limits/'.$g->id, $d)->assertStatus(409);
    }
    public function test_overlapping_rule_is_rejected(): void
    {
        $this->actingAs($this->user('ADMIN'));
        $rule = \App\Models\DeductionRule::first()->toArray();
        $rule['code'] = 'duplicate_test';
        $this->postJson('/api/admin/rules', $rule)->assertUnprocessable();
    }
    public function test_pdf_has_pdf_header(): void
    {
        $response = $this->postJson('/api/calculations/pdf', $this->payload())->assertOk()->assertHeader('Content-Type','application/pdf');
        $this->assertStringStartsWith('%PDF-',$response->getContent());
    }
}
