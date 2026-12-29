<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Only self-registration sets this, so existing and admin-created accounts keep working.
        Schema::table('guest_account', function (Blueprint $table) {
            $table->boolean('awaiting_email_confirmation')->default(false);
        });
    }

    public function down(): void
    {
        Schema::table('guest_account', function (Blueprint $table) {
            $table->dropColumn('awaiting_email_confirmation');
        });
    }
};
