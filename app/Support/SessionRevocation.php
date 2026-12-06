<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

class SessionRevocation
{
    /**
     * Revoke all database sessions belonging to a user.
     */
    public static function forUser(int $userId, ?string $exceptSessionId = null): void
    {
        $query = DB::table('sessions')->where('user_id', $userId);

        if ($exceptSessionId !== null) {
            $query->where('id', '!=', $exceptSessionId);
        }

        $query->delete();
    }
}
