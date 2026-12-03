<?php

namespace App\Support;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Throwable;

class CreditUsageLogger
{
    /**
     * @param  array<string, mixed>  $meta
     */
    public static function record(
        int $billingUserId,
        string $type,
        float $amount,
        ?float $balanceBefore = null,
        ?float $balanceAfter = null,
        array $meta = []
    ): void {
        if (! Schema::hasTable('credit_usage_logs')) {
            return;
        }

        try {
            $hqUser = Auth::guard('hq')->user();
            if ($hqUser) {
                $meta = array_merge([
                    'hq_user_id' => $hqUser->id,
                    'hq_user_email' => $hqUser->email ?? null,
                ], $meta);
            }

            DB::table('credit_usage_logs')->insert([
                'billing_user_id' => $billingUserId,
                'actor_user_id' => null,
                'type' => $type,
                'amount' => round($amount, 6),
                'balance_before' => $balanceBefore !== null ? round($balanceBefore, 6) : null,
                'balance_after' => $balanceAfter !== null ? round($balanceAfter, 6) : null,
                'source' => 'hq',
                'meta' => $meta !== [] ? json_encode($meta, JSON_UNESCAPED_UNICODE) : null,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        } catch (Throwable $e) {
            Log::warning('HQ credit usage log persist failed', [
                'billing_user_id' => $billingUserId,
                'type' => $type,
                'error' => $e->getMessage(),
            ]);
        }
    }
}
