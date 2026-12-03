<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class CreditUsageLogsController extends Controller
{
    public function index(Request $request): View
    {
        abort_unless((bool) config('features.credit_usage_log', false), 404);

        $filters = $this->filters($request);

        if (! Schema::hasTable('credit_usage_logs')) {
            return view('admin.credit-usage-logs', [
                'title' => 'Credit Usage',
                'error' => 'The credit_usage_logs table is not available. Run CRM migrations first.',
                'logs' => null,
                'filters' => $filters,
                'types' => $this->types(),
            ]);
        }

        try {
            $query = DB::table('credit_usage_logs as l')
                ->leftJoin('users as billing', 'billing.id', '=', 'l.billing_user_id')
                ->leftJoin('users as actor', 'actor.id', '=', 'l.actor_user_id')
                ->select([
                    'l.id',
                    'l.billing_user_id',
                    'l.actor_user_id',
                    'l.type',
                    'l.amount',
                    'l.balance_before',
                    'l.balance_after',
                    'l.source',
                    'l.meta',
                    'l.created_at',
                    'billing.email as billing_email',
                    'billing.name as billing_name',
                    'actor.email as actor_email',
                    'actor.name as actor_name',
                ])
                ->orderByDesc('l.created_at')
                ->orderByDesc('l.id');

            if (! empty($filters['type'])) {
                $query->where('l.type', $filters['type']);
            }

            if (! empty($filters['source'])) {
                $query->where('l.source', $filters['source']);
            }

            if (! empty($filters['billing_user_id'])) {
                $query->where('l.billing_user_id', (int) $filters['billing_user_id']);
            }

            if (! empty($filters['email'])) {
                $email = (string) $filters['email'];
                $query->where('billing.email', 'like', '%'.$email.'%');
            }

            if (! empty($filters['from'])) {
                $query->where('l.created_at', '>=', Carbon::parse($filters['from'])->startOfDay());
            }

            if (! empty($filters['to'])) {
                $query->where('l.created_at', '<=', Carbon::parse($filters['to'])->endOfDay());
            }

            $logs = $query->paginate((int) $filters['per_page'])
                ->withQueryString()
                ->through(function ($row) {
                    $meta = $row->meta;
                    if (is_string($meta)) {
                        $decoded = json_decode($meta, true);
                        $meta = is_array($decoded) ? $decoded : null;
                    }

                    $amount = (float) $row->amount;

                    return [
                        'id' => $row->id,
                        'billing_user_id' => $row->billing_user_id,
                        'billing_email' => $row->billing_email,
                        'billing_name' => $row->billing_name,
                        'actor_user_id' => $row->actor_user_id,
                        'actor_email' => $row->actor_email,
                        'actor_name' => $row->actor_name,
                        'type' => $row->type,
                        'amount' => $amount,
                        'amount_label' => ($amount >= 0 ? '+' : '').number_format($amount, 4, '.', ''),
                        'amount_class' => $amount < 0 ? 'text-danger' : 'text-success',
                        'balance_before' => $row->balance_before !== null
                            ? number_format((float) $row->balance_before, 4, '.', '')
                            : null,
                        'balance_after' => $row->balance_after !== null
                            ? number_format((float) $row->balance_after, 4, '.', '')
                            : null,
                        'source' => $row->source,
                        'meta_summary' => $this->metaSummary(is_array($meta) ? $meta : null),
                        'created_at' => $row->created_at
                            ? Carbon::parse($row->created_at)->format('M j, Y g:i:s A')
                            : '',
                    ];
                });
        } catch (\Throwable $e) {
            report($e);

            return view('admin.credit-usage-logs', [
                'title' => 'Credit Usage',
                'error' => 'Failed to load credit usage logs.',
                'logs' => null,
                'filters' => $filters,
                'types' => $this->types(),
            ]);
        }

        return view('admin.credit-usage-logs', [
            'title' => 'Credit Usage',
            'error' => null,
            'logs' => $logs,
            'filters' => $filters,
            'types' => $this->types(),
        ]);
    }

    /** @return array<string, mixed> */
    private function filters(Request $request): array
    {
        $perPage = (int) $request->query('per_page', 50);
        if ($perPage <= 0) {
            $perPage = 50;
        }
        if ($perPage > 200) {
            $perPage = 200;
        }

        return array_filter([
            'type' => $request->query('type'),
            'source' => $request->query('source'),
            'billing_user_id' => $request->query('billing_user_id'),
            'email' => $request->query('email'),
            'from' => $request->query('from'),
            'to' => $request->query('to'),
            'per_page' => $perPage,
        ], fn ($v) => $v !== null && $v !== '');
    }

    /** @return list<string> */
    private function types(): array
    {
        return ['sms', 'openai', 'whatsapp', 'manual_set', 'manual_topup'];
    }

    /** @param array<string, mixed>|null $meta */
    private function metaSummary(?array $meta): ?string
    {
        if ($meta === null || $meta === []) {
            return null;
        }

        $parts = [];
        foreach (['reason', 'hq_user_id', 'hq_user_email', 'batch_id', 'note'] as $key) {
            if (! empty($meta[$key])) {
                $parts[] = $key.': '.$meta[$key];
            }
        }

        if ($parts !== []) {
            return implode(' · ', $parts);
        }

        $encoded = json_encode($meta, JSON_UNESCAPED_UNICODE);

        return is_string($encoded) ? $encoded : null;
    }
}
