<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('contact_messages', function (Blueprint $table): void {
            $table->string('subject', 180)->nullable()->after('name');
        });

        DB::table('contact_messages')
            ->whereNull('subject')
            ->update(['subject' => 'Contato pelo site']);

        Schema::table('contact_messages', function (Blueprint $table): void {
            $table->string('subject', 180)->nullable(false)->change();
        });
    }

    public function down(): void
    {
        Schema::table('contact_messages', function (Blueprint $table): void {
            $table->dropColumn('subject');
        });
    }
};
