<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Section 8: parent Direct Debit through the nursery's own GoCardless account.
 * A parent sets up a mandate once per child; invoices are then collected from it.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('fee_settings', function (Blueprint $table) {
            $table->text('gocardless_access_token')->nullable();
            $table->string('gocardless_environment', 12)->default('live');
            $table->text('gocardless_webhook_secret')->nullable();
            $table->boolean('dd_auto_collect')->default(true);
        });

        Schema::create('direct_debit_mandates', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->id();
            $table->foreignId('nursery_id')->constrained()->cascadeOnDelete();
            $table->foreignId('child_id')->constrained('children')->cascadeOnDelete();
            $table->string('billing_request_id', 100)->nullable()->index();
            $table->string('mandate_id', 100)->nullable()->index();
            $table->string('status', 20)->default('pending');
            $table->string('account_name', 120)->nullable();
            $table->timestamps();
        });

        Schema::table('invoices', function (Blueprint $table) {
            $table->string('gocardless_payment_id', 100)->nullable()->index();
            $table->string('dd_status', 20)->nullable();
        });

        Schema::table('invoice_payments', function (Blueprint $table) {
            $table->string('gocardless_payment_id', 100)->nullable()->unique();
        });
    }

    public function down(): void
    {
        Schema::table('invoice_payments', function (Blueprint $table) {
            $table->dropUnique(['gocardless_payment_id']);
            $table->dropColumn('gocardless_payment_id');
        });
        Schema::table('invoices', function (Blueprint $table) {
            $table->dropIndex(['gocardless_payment_id']);
            $table->dropColumn(['gocardless_payment_id', 'dd_status']);
        });
        Schema::dropIfExists('direct_debit_mandates');
        Schema::table('fee_settings', function (Blueprint $table) {
            $table->dropColumn(['gocardless_access_token', 'gocardless_environment', 'gocardless_webhook_secret', 'dd_auto_collect']);
        });
    }
};
