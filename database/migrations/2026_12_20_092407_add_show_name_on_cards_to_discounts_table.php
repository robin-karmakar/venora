<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('discounts', function (Blueprint $table) {
            // false for existing discounts, so they keep showing the generic "Sale" badge
            $table->boolean('show_name_on_cards')->default(false)->after('is_active');
        });
    }

    public function down(): void
    {
        Schema::table('discounts', function (Blueprint $table) {
            $table->dropColumn('show_name_on_cards');
        });
    }
};