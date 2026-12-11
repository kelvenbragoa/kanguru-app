<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('shops', function (Blueprint $table) {
            $table->json('opening_hours')->nullable()->after('is_paused');
            $table->json('delivery_zone')->nullable()->after('opening_hours');
            $table->json('photos')->nullable()->after('image_url');
            $table->string('payout_method', 20)->nullable()->after('photos');
            $table->string('payout_account', 80)->nullable()->after('payout_method');
            $table->string('payout_account_name', 120)->nullable()->after('payout_account');
            $table->string('contract_reference', 80)->nullable()->after('payout_account_name');
            $table->timestamp('contract_accepted_at')->nullable()->after('contract_reference');
        });

        Schema::table('products', function (Blueprint $table) {
            $table->unsignedInteger('stock_before_sold_out')->nullable()->after('stock_qty');
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn('stock_before_sold_out');
        });

        Schema::table('shops', function (Blueprint $table) {
            $table->dropColumn([
                'opening_hours',
                'delivery_zone',
                'photos',
                'payout_method',
                'payout_account',
                'payout_account_name',
                'contract_reference',
                'contract_accepted_at',
            ]);
        });
    }
};
