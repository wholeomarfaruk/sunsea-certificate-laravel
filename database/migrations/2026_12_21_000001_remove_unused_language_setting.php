<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * The free-text `general.language` setting was replaced by the Localization
 * module (languages table) and is no longer read anywhere.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('settings')->where('group', 'general')->where('key', 'language')->delete();

        Cache::forget('setting:general:language');
        Cache::forget('settings:group:general');
    }

    public function down(): void
    {
        // Nothing to restore: the setting had no effect.
    }
};
