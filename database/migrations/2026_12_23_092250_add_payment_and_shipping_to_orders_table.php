<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->string('payment_method', 20)->default('cod')->after('total');
            $table->string('payment_status', 20)->default('unpaid')->after('payment_method')->index();
            $table->string('payment_token', 64)->nullable()->after('payment_status');
            $table->string('razorpay_order_id', 40)->nullable()->after('payment_token')->unique();
            $table->string('razorpay_payment_id', 40)->nullable()->after('razorpay_order_id');
            $table->timestamp('paid_at')->nullable()->after('razorpay_payment_id');

            $table->unsignedBigInteger('shiprocket_order_id')->nullable()->after('paid_at');
            $table->unsignedBigInteger('shiprocket_shipment_id')->nullable()->after('shiprocket_order_id');
            $table->string('awb_code', 40)->nullable()->after('shiprocket_shipment_id');
            $table->string('courier_name', 100)->nullable()->after('awb_code');
            $table->string('shipping_status', 60)->nullable()->after('courier_name');
            $table->string('label_url', 500)->nullable()->after('shipping_status');
            $table->timestamp('pickup_scheduled_at')->nullable()->after('label_url');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropUnique(['razorpay_order_id']);
            $table->dropIndex(['payment_status']);
            $table->dropColumn([
                'payment_method', 'payment_status', 'payment_token', 'razorpay_order_id', 'razorpay_payment_id', 'paid_at',
                'shiprocket_order_id', 'shiprocket_shipment_id', 'awb_code', 'courier_name', 'shipping_status',
                'label_url', 'pickup_scheduled_at',
            ]);
        });
    }
};
