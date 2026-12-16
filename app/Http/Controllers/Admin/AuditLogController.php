<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AuditLogController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'user_id' => ['nullable', 'integer', 'exists:users,id'],
            'action' => ['nullable', 'string', 'max:60'],
            'search' => ['nullable', 'string', 'max:100'],
            'desde' => ['nullable', 'date_format:Y-m-d'],
            'hasta' => ['nullable', 'date_format:Y-m-d'],
            'per_page' => ['nullable', 'integer', 'min:10', 'max:100'],
        ]);

        $query = AuditLog::query()->latest('id');

        if (! empty($validated['user_id'])) {
            $query->where('user_id', (int) $validated['user_id']);
        }

        if (! empty($validated['action'])) {
            $action = trim((string) $validated['action']);

            if (str_ends_with($action, '.')) {
                $query->where('action', 'like', $action.'%');
            } else {
                $query->where('action', $action);
            }
        }

        if (! empty($validated['desde'])) {
            $query->where('created_at', '>=', Carbon::parse($validated['desde'])->startOfDay());
        }

        if (! empty($validated['hasta'])) {
            $query->where('created_at', '<=', Carbon::parse($validated['hasta'])->endOfDay());
        }

        if (! empty($validated['search'])) {
            $search = mb_strtolower(trim((string) $validated['search']), 'UTF-8');
            $like = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $search).'%';

            $query->where(function ($subQuery) use ($like): void {
                $subQuery->whereRaw('LOWER(COALESCE(user_name, \'\')) LIKE ?', [$like])
                    ->orWhereRaw('LOWER(COALESCE(user_email, \'\')) LIKE ?', [$like])
                    ->orWhereRaw('LOWER(COALESCE(target_id, \'\')) LIKE ?', [$like])
                    ->orWhereRaw('LOWER(COALESCE(description, \'\')) LIKE ?', [$like]);
            });
        }

        $perPage = (int) ($validated['per_page'] ?? 25);
        $paginated = $query->paginate($perPage)->withQueryString();

        $users = User::query()
            ->orderBy('name')
            ->get(['id', 'name', 'email']);

        return response()->json([
            'logs' => [
                'data' => collect($paginated->items())->map(fn (AuditLog $log): array => [
                    'id' => $log->id,
                    'user_id' => $log->user_id,
                    'user_name' => $log->user_name,
                    'user_email' => $log->user_email,
                    'action' => $log->action,
                    'target_type' => $log->target_type,
                    'target_id' => $log->target_id,
                    'description' => $log->description,
                    'metadata' => $log->metadata,
                    'ip_address' => $log->ip_address,
                    'created_at' => $log->created_at?->format('Y-m-d H:i:s'),
                ])->values(),
                'current_page' => $paginated->currentPage(),
                'last_page' => $paginated->lastPage(),
                'per_page' => $paginated->perPage(),
                'total' => $paginated->total(),
            ],
            'users' => $users,
        ]);
    }
}
