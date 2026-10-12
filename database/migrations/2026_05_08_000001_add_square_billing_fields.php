<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('nurseries', function (Blueprint $table) {
            if (!Schema::hasColumn('nurseries', 'payment_gateway')) {
                $table->string('payment_gateway', 40)->nullable()->after('billing_currency');
            }
            if (!Schema::hasColumn('nurseries', 'gateway_customer_id')) {
                $table->string('gateway_customer_id')->nullable()->after('payment_gateway');
            }
            if (!Schema::hasColumn('nurseries', 'gateway_payment_method_id')) {
                $table->string('gateway_payment_method_id')->nullable()->after('gateway_customer_id');
            }
            if (!Schema::hasColumn('nurseries', 'gateway_subscription_id')) {
                $table->string('gateway_subscription_id')->nullable()->after('gateway_payment_method_id');
            }
            if (!Schema::hasColumn('nurseries', 'gateway_status')) {
                $table->string('gateway_status', 40)->nullable()->after('gateway_subscription_id');
            }
            if (!Schema::hasColumn('nurseries', 'last_gateway_payment_id')) {
                $table->string('last_gateway_payment_id')->nullable()->after('locked_at');
            }
            if (!Schema::hasColumn('nurseries', 'last_gateway_transaction_id')) {
                $table->string('last_gateway_transaction_id')->nullable()->after('last_gateway_payment_id');
            }
        });

        Schema::table('payments', function (Blueprint $table) {
            if (!Schema::hasColumn('payments', 'gateway')) {
                $table->string('gateway', 40)->nullable()->after('nursery_id');
            }
            if (!Schema::hasColumn('payments', 'gateway_payment_id')) {
                $table->string('gateway_payment_id')->nullable()->unique()->after('gateway');
            }
            if (!Schema::hasColumn('payments', 'gateway_transaction_id')) {
                $table->string('gateway_transaction_id')->nullable()->after('gateway_payment_id');
            }
            if (!Schema::hasColumn('payments', 'receipt_url')) {
                $table->string('receipt_url')->nullable()->after('description');
            }
        });

        DB::table('payments')
            ->whereNull('gateway')
            ->update(['gateway' => 'square']);

        DB::table('payments')
            ->whereNull('gateway_payment_id')
            ->whereNotNull('payment_intent_id')
            ->update([
                'gateway_payment_id' => DB::raw('payment_intent_id'),
                'gateway_transaction_id' => DB::raw('charge_id'),
            ]);
    }

    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            foreach (['receipt_url', 'gateway_transaction_id', 'gateway_payment_id', 'gateway'] as $column) {
                if (Schema::hasColumn('payments', $column)) {
                    $table->dropColumn($column);
                }
            }
        });

        Schema::table('nurseries', function (Blueprint $table) {
            foreach ([
                'last_gateway_transaction_id',
                'last_gateway_payment_id',
                'gateway_status',
                'gateway_subscription_id',
                'gateway_payment_method_id',
                'gateway_customer_id',
                'payment_gateway',
            ] as $column) {
                if (Schema::hasColumn('nurseries', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
