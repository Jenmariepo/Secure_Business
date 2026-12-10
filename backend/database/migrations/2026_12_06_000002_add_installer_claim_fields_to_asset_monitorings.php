<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('asset_monitorings', function (Blueprint $table) {
            $table->string('installer_token_hash', 64)->nullable()->unique()->after('token_hash');
            $table->timestamp('installer_token_expires_at')->nullable()->after('installer_token_hash');
        });
    }

    public function down(): void
    {
        Schema::table('asset_monitorings', function (Blueprint $table) {
            $table->dropUnique(['installer_token_hash']);
            $table->dropColumn(['installer_token_hash', 'installer_token_expires_at']);
        });
    }
};
