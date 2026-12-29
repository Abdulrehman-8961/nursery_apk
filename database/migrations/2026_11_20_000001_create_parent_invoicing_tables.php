<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Section 8: parent invoicing and payments. Money is stored in pence.
 * fee_settings: one row per nursery (session prices, funded hour value, due days, the nursery's own Square account).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fee_settings', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->id();
            $table->foreignId('nursery_id')->unique()->constrained()->cascadeOnDelete();
            $table->unsignedInteger('full_day_price')->default(0);
            $table->decimal('full_day_hours', 4, 2)->default(10);
            $table->unsignedInteger('morning_price')->default(0);
            $table->decimal('morning_hours', 4, 2)->default(5);
            $table->unsignedInteger('afternoon_price')->default(0);
            $table->decimal('afternoon_hours', 4, 2)->default(5);
            $table->unsignedInteger('funded_hour_value')->nullable();
            $table->unsignedSmallInteger('due_days')->default(14);
            $table->unsignedSmallInteger('reminder_every_days')->default(7);
            $table->string('invoice_prefix', 12)->default('INV');
            $table->text('payment_instructions')->nullable();
            $table->text('square_access_token')->nullable();
            $table->string('square_location_id', 191)->nullable();
            $table->string('square_environment', 12)->default('production');
            $table->text('square_webhook_signature_key')->nullable();
            $table->timestamps();
        });

        Schema::create('invoices', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->id();
            $table->foreignId('nursery_id')->constrained()->cascadeOnDelete();
            $table->foreignId('child_id')->constrained('children')->cascadeOnDelete();
            $table->string('number', 40);
            $table->date('period_start');
            $table->date('period_end');
            $table->date('issue_date');
            $table->date('due_date');
            $table->string('status', 12)->default('draft');
            $table->integer('subtotal')->default(0);
            $table->integer('funding')->default(0);
            $table->integer('total')->default(0);
            $table->integer('amount_paid')->default(0);
            $table->string('public_token', 64)->unique();
            $table->string('square_payment_link_id', 191)->nullable();
            $table->string('square_order_id', 191)->nullable()->index();
            $table->text('square_payment_url')->nullable();
            $table->text('notes')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamp('last_reminder_at')->nullable();
            $table->unsignedSmallInteger('reminder_count')->default(0);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['nursery_id', 'number']);
            $table->index(['nursery_id', 'period_start']);
        });

        Schema::create('invoice_lines', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->id();
            $table->foreignId('invoice_id')->constrained()->cascadeOnDelete();
            $table->string('kind', 12)->default('extra');
            $table->string('description');
            $table->decimal('quantity', 8, 2)->default(1);
            $table->integer('unit_amount')->default(0);
            $table->integer('amount')->default(0);
            $table->unsignedSmallInteger('sort')->default(0);
            $table->timestamps();
        });

        Schema::create('invoice_payments', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->id();
            $table->foreignId('invoice_id')->constrained()->cascadeOnDelete();
            $table->foreignId('nursery_id')->constrained()->cascadeOnDelete();
            $table->integer('amount');
            $table->string('method', 20);
            $table->date('paid_at');
            $table->string('reference')->nullable();
            $table->string('square_payment_id', 191)->nullable()->unique();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('invoice_payments');
        Schema::dropIfExists('invoice_lines');
        Schema::dropIfExists('invoices');
        Schema::dropIfExists('fee_settings');
    }
};
