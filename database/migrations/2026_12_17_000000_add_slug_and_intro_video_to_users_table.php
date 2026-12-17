<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('slug')->nullable()->after('last_name');
            $table->string('intro_video')->nullable()->after('avatar_img');
        });

        DB::table('users')->orderBy('id')->each(function (object $user) {
            DB::table('users')
                ->where('id', $user->id)
                ->update(['slug' => Str::slug("{$user->first_name} {$user->last_name}")]);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->string('slug')->nullable(false)->unique()->change();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['slug']);
            $table->dropColumn(['slug', 'intro_video']);
        });
    }
};
