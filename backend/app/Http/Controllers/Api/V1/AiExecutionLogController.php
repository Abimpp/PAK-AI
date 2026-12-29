<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Resources\Api\V1\AgentExecutionLogResource;
use App\Models\AgentExecutionLog;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AiExecutionLogController extends ApiController
{
    public function index(Request $request): JsonResponse
    {
        $restaurant = $this->resolveRestaurant($request);
        $perPage = $this->resolvePerPage($request);
        $workflowType = trim((string) $request->query('workflow_type', ''));
        $status = trim((string) $request->query('status', ''));

        $logs = AgentExecutionLog::forRestaurant($restaurant)
            ->when($workflowType !== '' && $workflowType !== 'all', fn (Builder $q) => $q->where('workflow_type', $workflowType))
            ->when($status !== '' && $status !== 'all', fn (Builder $q) => $q->where('status', $status))
            ->latest('created_at')
            ->paginate($perPage)
            ->withQueryString();

        return $this->paginated(
            $logs,
            AgentExecutionLogResource::class,
            'Jejak eksekusi agen AI berhasil dimuat.',
        );
    }
}
