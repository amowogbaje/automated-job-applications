<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('opportunities', function (Blueprint $t) {
            $t->string('stage', 20)->default('new');
            $t->date('follow_up_on')->nullable();
            $t->text('message')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('opportunities', fn (Blueprint $t) => $t->dropColumn(['stage', 'follow_up_on', 'message']));
    }
};
