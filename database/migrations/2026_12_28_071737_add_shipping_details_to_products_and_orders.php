<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations: product codes for Shiprocket and invoices (SKU, HSN, GST), and
     * what Shiprocket tells us about each shipment and return.
     */
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->string('sku', 50)->nullable()->after('slug');
            $table->string('hsn_code', 12)->nullable()->after('ship_height');
            $table->decimal('gst_rate', 5, 2)->nullable()->after('hsn_code');
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->json('delivery_address')->nullable()->after('pin');
            $table->unsignedInteger('courier_id')->nullable()->after('courier_name');
            $table->decimal('shipping_charge', 10, 2)->nullable()->after('courier_id');
            $table->string('estimated_delivery', 40)->nullable()->after('shipping_status');
            $table->json('tracking_history')->nullable()->after('estimated_delivery');
            $table->string('invoice_url', 500)->nullable()->after('label_url');
            $table->string('manifest_url', 500)->nullable()->after('invoice_url');
            $table->unsignedBigInteger('return_shiprocket_order_id')->nullable();
            $table->unsignedBigInteger('return_shipment_id')->nullable();
            $table->string('return_awb_code')->nullable();
            $table->string('return_status', 60)->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn([
                'delivery_address', 'courier_id', 'shipping_charge', 'estimated_delivery', 'tracking_history', 'invoice_url', 'manifest_url',
                'return_shiprocket_order_id', 'return_shipment_id', 'return_awb_code', 'return_status',
            ]);
        });

        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn(['sku', 'hsn_code', 'gst_rate']);
        });
    }
};
