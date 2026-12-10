<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('asset_monitorings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('asset_id')->constrained()->cascadeOnDelete();
            $table->unique('asset_id');
            $table->string('token_hash', 64)->unique();
            $table->string('token_prefix', 16);
            $table->boolean('enabled')->default(true);
            $table->timestamp('last_seen')->nullable();
            $table->string('last_ip', 45)->nullable();
            $table->string('agent_version', 40)->nullable();
            $table->json('metrics')->nullable();
            $table->timestamps();
            $table->index(['enabled', 'last_seen']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('asset_monitorings');
    }
};
