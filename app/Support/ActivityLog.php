<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ActivityLog
{
    /** Enregistre une action dans l'historique (ne plante jamais l'application). */
    public static function record(string $action, string $description): void
    {
        try {
            if (! Schema::hasTable('activity_logs')) return;

            DB::table('activity_logs')->insert([
                'user_id'     => auth()->id(),
                'action'      => $action,
                'description' => $description,
                'ip'          => request()->ip(),
                'created_at'  => now(),
                'updated_at'  => now(),
            ]);
        } catch (\Throwable $e) {
            // on ignore : le journal ne doit jamais bloquer l'admin
        }
    }
}
