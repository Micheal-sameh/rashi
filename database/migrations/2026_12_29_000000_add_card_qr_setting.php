<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /** The settings page only edits existing rows. 1 shows the QR code, as the cards did so far. */
    public function up(): void
    {
        if (DB::table('settings')->where('name', 'card_qr')->doesntExist()) {
            DB::table('settings')->insert([
                'name' => 'card_qr',
                'type' => 'boolean',
                'value' => '1',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        DB::table('settings')->where('name', 'card_qr')->delete();
    }
};
