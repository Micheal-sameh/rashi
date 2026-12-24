<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('apple_wallet_registrations', function (Blueprint $table) {
            $table->id();
            $table->foreignIdFor(\App\Models\User::class)->constrained()->cascadeOnDelete();
            $table->string('device_library_identifier');
            $table->string('push_token');
            $table->timestamps();
            $table->unique(['user_id', 'device_library_identifier'], 'apple_wallet_user_device_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('apple_wallet_registrations');
    }
};
