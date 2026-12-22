<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * Garante que `php artisan migrate` funciona do zero (antes havia duas
 * migrations criando a tabela `coupons`).
 */
class DatabaseSchemaTest extends TestCase
{
    use RefreshDatabase;

    public function test_migrations_create_the_expected_tables(): void
    {
        foreach (['products', 'product_variations', 'coupons', 'orders'] as $table) {
            $this->assertTrue(Schema::hasTable($table), "Tabela {$table} ausente");
        }
    }

    public function test_coupons_table_matches_the_model(): void
    {
        $this->assertTrue(Schema::hasColumns('coupons', ['code', 'discount', 'min_value', 'expires_at']));
    }

    public function test_product_variations_has_no_leftover_name_column(): void
    {
        $this->assertFalse(Schema::hasColumn('product_variations', 'name'));
    }
}
