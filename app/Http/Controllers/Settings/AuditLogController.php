<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\User;
use App\Services\AuditLogService;
use App\Support\CostSanitizer;
use App\Support\Formatter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AuditLogController extends Controller
{
    public function __construct(
        private readonly AuditLogService $auditLogService,
    ) {}

    public function index(Request $request): Response
    {
        /** @var User $actor */
        $actor = $request->user();

        $filters = $this->extractFilters($request);
        $perPage = (int) $request->query('per_page', 25);
        if (! in_array($perPage, [10, 25, 50, 100], true)) {
            $perPage = 25;
        }

        $paginator = $this->buildQuery($filters)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();

        $rows = $paginator->getCollection()->map(function (AuditLog $log) use ($actor): array {
            return [
                'id' => $log->id,
                'action' => $log->action,
                'auditable_type' => class_basename($log->auditable_type),
                'auditable_id' => $log->auditable_id,
                'summary' => $log->summary,
                'old_values' => $log->old_values !== null
                    ? CostSanitizer::sanitizeArray($log->old_values, $actor)
                    : null,
                'new_values' => $log->new_values !== null
                    ? CostSanitizer::sanitizeArray($log->new_values, $actor)
                    : null,
                'ip_address' => $log->ip_address,
                'created_at' => $log->created_at?->toIso8601String(),
                'user' => $log->user ? [
                    'id' => $log->user->id,
                    'username' => $log->user->username,
                    'name' => $log->user->name,
                ] : null,
            ];
        })->values()->all();

        $users = User::query()
            ->orderBy('name')
            ->get(['id', 'username', 'name'])
            ->map(fn (User $u) => [
                'id' => $u->id,
                'username' => $u->username,
                'name' => $u->name,
            ])->values()->all();

        $actions = AuditLog::query()
            ->select('action')
            ->distinct()
            ->orderBy('action')
            ->pluck('action')
            ->values()
            ->all();

        return Inertia::render('settings/audit-logs/index', [
            'logs' => $rows,
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
                'from' => $paginator->firstItem(),
                'to' => $paginator->lastItem(),
            ],
            'filters' => $filters,
            'users' => $users,
            'actions' => $actions,
        ]);
    }

    public function export(Request $request): StreamedResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        $filters = $this->extractFilters($request);

        $logs = $this->buildQuery($filters)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit(5000)
            ->get();

        $this->auditLogService->record(
            action: 'audit_log.export',
            auditable: AuditLog::class,
            summary: 'Mengekspor data log aktivitas ('.$logs->count().' baris)',
            actor: $actor,
        );

        $filename = 'audit-logs-'.now('Asia/Jakarta')->format('Ymd-His').'.csv';

        return response()->streamDownload(function () use ($logs, $actor): void {
            $handle = fopen('php://output', 'w');
            if ($handle === false) {
                return;
            }

            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, ['Waktu (WIB)', 'Pengguna', 'Aksi', 'Objek', 'Ringkasan', 'IP Address', 'Data Lama', 'Data Baru']);

            foreach ($logs as $log) {
                $old = $log->old_values !== null ? CostSanitizer::sanitizeArray($log->old_values, $actor) : null;
                $new = $log->new_values !== null ? CostSanitizer::sanitizeArray($log->new_values, $actor) : null;

                fputcsv($handle, [
                    Formatter::dateTime($log->created_at),
                    $log->user ? "{$log->user->username} ({$log->user->name})" : 'Sistem',
                    $log->action,
                    class_basename($log->auditable_type).($log->auditable_id ? " #{$log->auditable_id}" : ''),
                    $log->summary,
                    $log->ip_address ?? '—',
                    $old !== null ? json_encode($old, JSON_UNESCAPED_UNICODE) : '',
                    $new !== null ? json_encode($new, JSON_UNESCAPED_UNICODE) : '',
                ]);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * @return array{search: string, action: string, user_id: string, date_from: string, date_to: string}
     */
    private function extractFilters(Request $request): array
    {
        return [
            'search' => trim((string) $request->query('search', '')),
            'action' => trim((string) $request->query('action', '')),
            'user_id' => trim((string) $request->query('user_id', '')),
            'date_from' => trim((string) $request->query('date_from', '')),
            'date_to' => trim((string) $request->query('date_to', '')),
        ];
    }

    /**
     * @param  array{search: string, action: string, user_id: string, date_from: string, date_to: string}  $filters
     */
    private function buildQuery(array $filters): Builder
    {
        $query = AuditLog::query()->with('user:id,username,name');

        if ($filters['search'] !== '') {
            $search = $filters['search'];
            $query->where(function ($sub) use ($search): void {
                $sub->where('summary', 'like', "%{$search}%")
                    ->orWhere('action', 'like', "%{$search}%")
                    ->orWhere('auditable_type', 'like', "%{$search}%");
            });
        }

        if ($filters['action'] !== '') {
            $query->where('action', $filters['action']);
        }

        if ($filters['user_id'] !== '') {
            $query->where('user_id', (int) $filters['user_id']);
        }

        if ($filters['date_from'] !== '') {
            $query->whereDate('created_at', '>=', $filters['date_from']);
        }

        if ($filters['date_to'] !== '') {
            $query->whereDate('created_at', '<=', $filters['date_to']);
        }

        return $query;
    }
}
