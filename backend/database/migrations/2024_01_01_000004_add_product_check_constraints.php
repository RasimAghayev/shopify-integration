<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Guard rails mirroring the domain invariants. PostgreSQL-only via
     * ALTER TABLE; SQLite does not support adding CHECK constraints
     * after creation, so this is a no-op there (and in tests).
     */
    public function up(): void
    {
        if (DB::connection()->getDriverName() !== 'pgsql') {
            return;
        }

        DB::statement('ALTER TABLE products ADD CONSTRAINT chk_products_price_nonnegative CHECK (price >= 0)');
        DB::statement('ALTER TABLE products ADD CONSTRAINT chk_products_inventory_nonnegative CHECK (inventory_quantity >= 0)');
        DB::statement('ALTER TABLE product_variants ADD CONSTRAINT chk_variants_price_nonnegative CHECK (price >= 0)');
        DB::statement('ALTER TABLE product_variants ADD CONSTRAINT chk_variants_inventory_nonnegative CHECK (inventory_quantity >= 0)');
    }

    public function down(): void
    {
        if (DB::connection()->getDriverName() !== 'pgsql') {
            return;
        }

        DB::statement('ALTER TABLE products DROP CONSTRAINT IF EXISTS chk_products_price_nonnegative');
        DB::statement('ALTER TABLE products DROP CONSTRAINT IF EXISTS chk_products_inventory_nonnegative');
        DB::statement('ALTER TABLE product_variants DROP CONSTRAINT IF EXISTS chk_variants_price_nonnegative');
        DB::statement('ALTER TABLE product_variants DROP CONSTRAINT IF EXISTS chk_variants_inventory_nonnegative');
    }
};
