<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        $m = fn($t, $c, $d = 0) => $t->decimal($c, 12, 2)->default($d);

        Schema::create('settings', function (Blueprint $t) {
            $t->string('key')->primary();
            $t->text('value')->nullable();
        });

        Schema::create('accounts', function (Blueprint $t) use ($m) {
            $t->id();
            $t->string('name');
            $t->string('type')->default('cash'); // cash, bank, upi, wallet, other
            $t->string('account_no')->nullable();
            $m($t, 'opening_balance'); $m($t, 'current_balance');
            $t->boolean('is_active')->default(true);
            $t->text('notes')->nullable();
            $t->softDeletes(); $t->timestamps();
        });

        Schema::create('account_entries', function (Blueprint $t) use ($m) {
            $t->id();
            $t->foreignId('account_id')->constrained();
            $t->string('date')->index();
            $t->string('direction'); // credit | debit
            $m($t, 'amount'); $m($t, 'balance_after');
            $t->string('source_type')->nullable();
            $t->unsignedBigInteger('source_id')->nullable();
            $t->string('description')->nullable();
            $t->boolean('reversed')->default(false);
            $t->foreignId('user_id')->nullable();
            $t->timestamps();
            $t->index(['source_type', 'source_id']);
        });

        Schema::create('customers', function (Blueprint $t) use ($m) {
            $t->id();
            $t->string('code')->unique();
            $t->string('name');
            $t->string('mobile')->nullable()->index();
            $t->string('email')->nullable();
            $t->text('address')->nullable();
            $m($t, 'advance_balance');
            $t->text('notes')->nullable();
            $t->boolean('is_active')->default(true);
            $t->softDeletes(); $t->timestamps();
        });

        Schema::create('attachments', function (Blueprint $t) {
            $t->id();
            $t->string('attachable_type'); $t->unsignedBigInteger('attachable_id');
            $t->string('name'); $t->string('path');
            $t->foreignId('user_id')->nullable();
            $t->timestamps();
            $t->index(['attachable_type', 'attachable_id']);
        });

        Schema::create('service_categories', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('group')->default('other'); // government, banking, document, other
            $t->text('description')->nullable();
            $t->boolean('is_active')->default(true);
            $t->softDeletes(); $t->timestamps();
        });

        Schema::create('providers', function (Blueprint $t) use ($m) {
            $t->id();
            $t->string('name');
            $t->text('account_details')->nullable();
            $m($t, 'opening_balance'); $m($t, 'wallet_balance'); $m($t, 'low_balance_alert', 1000);
            $t->boolean('is_active')->default(true);
            $t->softDeletes(); $t->timestamps();
        });

        Schema::create('services', function (Blueprint $t) use ($m) {
            $t->id();
            $t->string('code')->unique();
            $t->string('name');
            $t->foreignId('service_category_id')->constrained();
            $t->text('description')->nullable();
            $t->string('pricing_type')->default('fixed'); // fixed | variable
            $m($t, 'default_charge'); $m($t, 'portal_fee'); $m($t, 'service_cost'); $m($t, 'commission');
            $t->foreignId('provider_id')->nullable();
            $t->text('custom_fields')->nullable(); // one label per line
            $t->text('instructions')->nullable();
            $t->boolean('is_active')->default(true);
            $t->softDeletes(); $t->timestamps();
        });

        Schema::create('provider_entries', function (Blueprint $t) use ($m) {
            $t->id();
            $t->foreignId('provider_id')->constrained();
            $t->string('date')->index();
            $t->string('direction'); // credit | debit
            $t->string('type'); // opening, recharge, deduction, refund, adjustment
            $m($t, 'amount'); $m($t, 'balance_after');
            $t->unsignedBigInteger('transaction_id')->nullable()->index();
            $t->unsignedBigInteger('account_id')->nullable();
            $t->boolean('reversed')->default(false);
            $t->string('note')->nullable();
            $t->foreignId('user_id')->nullable();
            $t->timestamps();
        });

        Schema::create('transactions', function (Blueprint $t) use ($m) {
            $t->id();
            $t->string('receipt_no')->unique();
            $t->string('date')->index();
            $t->foreignId('customer_id')->nullable()->index();
            $t->string('walk_in_name')->nullable(); $t->string('walk_in_mobile')->nullable();
            $t->foreignId('service_id')->constrained();
            $t->unsignedInteger('quantity')->default(1);
            $m($t, 'service_charge'); $m($t, 'portal_fee'); $m($t, 'additional_charge'); $m($t, 'discount');
            $m($t, 'gst_amount'); $m($t, 'total'); $m($t, 'paid'); $m($t, 'due');
            $t->string('due_date')->nullable()->index();
            $m($t, 'service_cost'); $m($t, 'commission'); $m($t, 'income'); $m($t, 'profit');
            $t->string('status')->default('completed')->index(); // pending, processing, completed, failed, cancelled
            $t->foreignId('provider_id')->nullable();
            $t->string('reference_no')->nullable();
            $t->text('remarks')->nullable();
            $t->text('extra_data')->nullable();
            $t->foreignId('user_id')->nullable()->index();
            $t->string('cancelled_at')->nullable(); $t->string('cancel_reason')->nullable();
            $t->softDeletes(); $t->timestamps();
        });

        Schema::create('payments', function (Blueprint $t) use ($m) {
            $t->id();
            $t->foreignId('transaction_id')->nullable()->index();
            $t->foreignId('customer_id')->nullable()->index();
            $t->foreignId('account_id')->nullable();
            // payment | advance_deposit | advance_use | refund | advance_refund
            $t->string('type')->index();
            $t->string('method')->nullable();
            $m($t, 'amount');
            $t->string('date')->index();
            $t->string('reference')->nullable(); $t->string('note')->nullable();
            $t->foreignId('user_id')->nullable();
            $t->timestamps();
        });

        Schema::create('expense_categories', function (Blueprint $t) {
            $t->id(); $t->string('name'); $t->softDeletes(); $t->timestamps();
        });

        Schema::create('expenses', function (Blueprint $t) use ($m) {
            $t->id();
            $t->foreignId('expense_category_id')->constrained();
            $t->foreignId('account_id')->constrained();
            $t->string('date')->index();
            $m($t, 'amount');
            $t->string('payee')->nullable(); $t->text('description')->nullable();
            $t->foreignId('employee_id')->nullable();
            $t->boolean('is_recurring')->default(false);
            $t->string('recur_every')->nullable(); // weekly, monthly, yearly
            $t->string('next_due')->nullable();
            $t->string('attachment')->nullable();
            $t->foreignId('user_id')->nullable();
            $t->softDeletes(); $t->timestamps();
        });

        Schema::create('transfers', function (Blueprint $t) use ($m) {
            $t->id();
            $t->foreignId('from_account_id'); $t->foreignId('to_account_id');
            $m($t, 'amount'); $t->string('date')->index(); $t->string('note')->nullable();
            $t->foreignId('user_id')->nullable(); $t->timestamps();
        });

        Schema::create('products', function (Blueprint $t) use ($m) {
            $t->id();
            $t->string('name'); $t->string('sku')->nullable(); $t->string('category')->nullable();
            $t->string('unit')->default('pcs');
            $m($t, 'purchase_price'); $m($t, 'selling_price'); $m($t, 'stock'); $m($t, 'min_stock', 5);
            $t->boolean('is_active')->default(true);
            $t->softDeletes(); $t->timestamps();
        });

        Schema::create('purchases', function (Blueprint $t) use ($m) {
            $t->id();
            $t->string('invoice_no')->nullable(); $t->string('date')->index();
            $m($t, 'total');
            $t->foreignId('account_id')->constrained(); // account the purchase was paid from
            $t->text('note')->nullable(); $t->foreignId('user_id')->nullable();
            $t->softDeletes(); $t->timestamps();
        });

        Schema::create('purchase_items', function (Blueprint $t) use ($m) {
            $t->id();
            $t->foreignId('purchase_id')->constrained()->cascadeOnDelete();
            $t->foreignId('product_id')->constrained();
            $m($t, 'qty'); $m($t, 'rate'); $m($t, 'amount');
            $t->timestamps();
        });

        Schema::create('stock_movements', function (Blueprint $t) use ($m) {
            $t->id();
            $t->foreignId('product_id')->constrained();
            $t->string('type'); // in, out, adjust
            $m($t, 'qty'); $t->string('date')->index();
            $t->string('reference_type')->nullable(); $t->unsignedBigInteger('reference_id')->nullable();
            $t->string('note')->nullable(); $t->foreignId('user_id')->nullable(); $t->timestamps();
        });

        Schema::create('attendances', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained(); $t->string('date');
            $t->string('status')->default('present'); $t->string('note')->nullable();
            $t->timestamps(); $t->unique(['user_id', 'date']);
        });

        Schema::create('daily_closings', function (Blueprint $t) use ($m) {
            $t->id();
            $t->string('date')->unique();
            foreach (['opening_cash','cash_in','cash_out','expected_cash','actual_cash','difference','revenue','expenses','profit'] as $c) $m($t, $c);
            $t->text('notes')->nullable(); $t->foreignId('closed_by')->nullable(); $t->timestamps();
        });

        Schema::create('activity_logs', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->nullable();
            $t->string('action'); $t->string('subject_type')->nullable(); $t->unsignedBigInteger('subject_id')->nullable();
            $t->text('description')->nullable(); $t->string('ip')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['activity_logs','daily_closings','attendances','stock_movements','purchase_items','purchases','products','transfers','expenses','expense_categories','payments','transactions','provider_entries','services','providers','service_categories','attachments','customers','account_entries','accounts','settings'] as $t) Schema::dropIfExists($t);
    }
};
