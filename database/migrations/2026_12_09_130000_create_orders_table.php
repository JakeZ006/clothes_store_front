<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * One row per placed order.
     *
     * Plural, unlike the other tables, because "order" is a reserved SQL word.
     * Indexed columns are the ones analytics will group or filter by.
     */
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('reference')->unique(); // e.g. ORD-01JF…, used in the receipt URL
            // paid → picking → consolidated → packed → dispatched; or cancelled / failed. See Order::STATUS_*.
            $table->string('status')->default('paid')->index();

            // Customer. Every order belongs to an account: guests can't check out. An account with orders
            // can't be deleted, so order history (and what was sold) is never lost with it.
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->string('session_id')->nullable()->index(); // groups orders from the same browser
            $table->string('customer_name');
            $table->string('email')->index();
            $table->string('phone')->nullable();

            // Delivery address.
            $table->string('address_line_1');
            $table->string('address_line_2')->nullable();
            $table->string('city')->index();
            $table->string('county')->nullable();
            $table->string('postcode');
            $table->char('country', 2)->default('GB')->index();

            // Money, stored exactly like product.price.
            $table->char('currency', 3)->default('GBP');
            $table->decimal('subtotal', 10, 2);
            $table->decimal('total', 10, 2);

            // Basket shape.
            $table->unsignedInteger('item_count'); // total units
            $table->unsignedInteger('line_count'); // different products

            // Where the order came from.
            $table->string('device_type')->index(); // desktop, mobile or tablet
            $table->text('user_agent')->nullable();

            $table->timestamp('placed_at')->index();
            // When payment was taken. The factory picks orders oldest-paid first. No payment is taken in
            // this proof of concept, so it's set at checkout, the same moment as placed_at.
            $table->timestamp('paid_at')->nullable()->index();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
