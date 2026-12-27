<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Copied from the SSO at login; `sso_id` is the service's id there.
        Schema::create('services', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('sso_id')->unique();
            $table->string('name');
            $table->string('abbreviation')->nullable();
            $table->timestamps();
        });

        // One role per service: servant in one, student in another.
        Schema::create('service_user', function (Blueprint $table) {
            $table->id();
            $table->foreignId('service_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('role', 20);
            $table->timestamps();
            $table->unique(['service_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('service_user');
        Schema::dropIfExists('services');
    }
};
