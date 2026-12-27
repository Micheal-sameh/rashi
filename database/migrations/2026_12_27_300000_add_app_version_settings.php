<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * The settings page only edits existing rows, so without these two there was
     * no way to require an app update. 1.0.0 is what /versions already answered,
     * so adding them forces nobody.
     */
    public function up(): void
    {
        foreach (['android_version', 'ios_version'] as $name) {
            if (DB::table('settings')->where('name', $name)->doesntExist()) {
                DB::table('settings')->insert([
                    'name' => $name,
                    'type' => 'string',
                    'value' => '1.0.0',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }
    }

    // The rows may have existed before, with versions that must not be lost.
    public function down(): void {}
};
