<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The product palette moved from teal/navy to the deep-green brand. Only rows
 * still holding the old factory defaults are rewritten; a pharmacy that chose
 * its own colors keeps them.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('settings')) {
            return;
        }

        $now = now();

        DB::table('settings')
            ->where('key', 'brand_primary_color')
            ->whereIn('value', ['#12A594', '#12a594'])
            ->update(['value' => '#0E7A5F', 'updated_at' => $now]);

        DB::table('settings')
            ->where('key', 'brand_accent_color')
            ->whereIn('value', ['#101B2D', '#101b2d'])
            ->update(['value' => '#0F1F1A', 'updated_at' => $now]);
    }

    public function down(): void
    {
        if (! Schema::hasTable('settings')) {
            return;
        }

        $now = now();

        DB::table('settings')
            ->where('key', 'brand_primary_color')
            ->where('value', '#0E7A5F')
            ->update(['value' => '#12A594', 'updated_at' => $now]);

        DB::table('settings')
            ->where('key', 'brand_accent_color')
            ->where('value', '#0F1F1A')
            ->update(['value' => '#101B2D', 'updated_at' => $now]);
    }
};
