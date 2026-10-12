<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('nurseries')
            ->where(function ($query) {
                $query->whereNull('billing_currency')
                    ->orWhere('billing_currency', '')
                    ->orWhereRaw('LOWER(billing_currency) != ?', ['gbp']);
            })
            ->update(['billing_currency' => 'gbp']);

        DB::table('nurseries')
            ->whereNotNull('last_payment_currency')
            ->whereRaw('LOWER(last_payment_currency) != ?', ['gbp'])
            ->update(['last_payment_currency' => 'GBP']);

        DB::table('payment_links')
            ->where(function ($query) {
                $query->whereNull('currency')
                    ->orWhere('currency', '')
                    ->orWhereRaw('LOWER(currency) != ?', ['gbp']);
            })
            ->update(['currency' => 'gbp']);

        DB::table('payments')
            ->where(function ($query) {
                $query->whereNull('currency')
                    ->orWhere('currency', '')
                    ->orWhereRaw('LOWER(currency) != ?', ['gbp']);
            })
            ->update(['currency' => 'GBP']);

        $driver = DB::connection()->getDriverName();
        if ($driver === 'mysql') {
            DB::statement("ALTER TABLE nurseries MODIFY billing_currency VARCHAR(10) NOT NULL DEFAULT 'gbp'");
            DB::statement("ALTER TABLE payment_links MODIFY currency VARCHAR(10) NOT NULL DEFAULT 'gbp'");
        }
    }

    public function down(): void
    {
        $driver = DB::connection()->getDriverName();
        if ($driver === 'mysql') {
            DB::statement("ALTER TABLE nurseries MODIFY billing_currency VARCHAR(10) NOT NULL DEFAULT 'gbp'");
            DB::statement("ALTER TABLE payment_links MODIFY currency VARCHAR(10) NOT NULL DEFAULT 'gbp'");
        }
    }
};
