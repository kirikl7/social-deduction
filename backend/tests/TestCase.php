<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected $seed = true;
    public function createApplication()
    {
        $app = require __DIR__.'/../bootstrap/app.php';
        $app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();
        $connection = $app['config']->get('database.default');
        $database = $app['config']->get('database.connections.'.$connection.'.database');
        if (!$app->environment('testing') || !(
            ($connection === 'sqlite' && $database === ':memory:') ||
            ($connection === 'pgsql' && is_string($database) && str_ends_with($database, '_test'))
        )) {
            throw new \RuntimeException('Тесты разрешены только в SQLite :memory: или отдельной PostgreSQL БД с суффиксом _test при APP_ENV=testing. Удалите кеш конфигурации.');
        }
        return $app;
    }
    protected function setUp(): void
    {
        parent::setUp();
        $this->withHeaders(['Origin' => 'http://localhost:5173', 'Accept' => 'application/json']);
    }
    protected function expense(string $type = 'treatment', string $amount = '100000.00', array $overrides = []): array
    {
        $params = ['own_funds' => true, 'provider_valid' => true, 'medical_code' => '1', 'special_case' => false];
        if ($type === 'education') {
            $params = ['own_funds' => true, 'provider_valid' => true, 'foreign_provider' => false, 'special_case' => false];
        }
        if ($type === 'expensive_treatment') {
            $params['medical_code'] = '2';
            $params['special_funding'] = false;
        }
        if ($type === 'charity') {
            $params = ['own_funds' => true, 'organization_eligible' => true, 'direct_donation' => true, 'no_benefit' => true, 'regional_increase' => false, 'special_case' => false];
        }
        if ($type === 'medicines') {
            $params = ['own_funds' => true, 'prescribed' => true, 'special_case' => false];
        }
        return array_replace_recursive(['type' => $type, 'amount' => $amount, 'recipient' => $type === 'charity' ? 'organization' : 'self', 'params' => $params], $overrides);
    }
    protected function payload(array $expenses = [], int $year = 2024): array
    {
        return ['year' => $year, 'profile' => ['resident' => 'yes', 'income_scope' => 'ordinary', 'income' => '1000000.00', 'tax_paid' => '130000.00', 'other_deductions' => '0', 'social_used' => '0', 'tax_refunded' => '0'], 'expenses' => $expenses ?: [$this->expense()]];
    }
    protected function user(string $role = 'USER'): \App\Models\User
    {
        $u = \App\Models\User::factory()->create();
        if ($role !== 'USER') {
            $u->role = $role;
            $u->save();
        } return $u;
    }
}
