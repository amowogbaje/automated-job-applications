<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $map = ['contacted' => ['contacted', 'not_responding'], 'replied' => ['replied'], 'won' => ['won'], 'lost' => ['lost', 'rejected', 'archived']];
        foreach ($map as $stage => $statuses) {
            DB::table('opportunities')->where('source', 'uploaded')->where('stage', 'new')->whereIn('status', $statuses)
                ->update(['stage' => $stage, 'follow_up_on' => in_array($stage, ['contacted', 'replied']) ? today() : null]);
        }
    }

    public function down(): void {}
};
