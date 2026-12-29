<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Restaurant;
use App\Support\ActiveRestaurantContext;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Pagination\LengthAwarePaginator;

abstract class ApiController extends Controller
{
    /**
     * @param  array<string, mixed>  $meta
     */
    protected function ok(mixed $data, string $message = 'OK', array $meta = [], int $status = 200): JsonResponse
    {
        $resolved = $data instanceof JsonResource
            ? $data->resolve(request())
            : $data;

        $payload = [
            'message' => $message,
            'data' => $resolved,
        ];

        if ($meta !== []) {
            $payload['meta'] = $meta;
        }

        return response()->json($payload, $status);
    }

    /**
     * @param  array<string, mixed>  $meta
     */
    protected function created(mixed $data, string $message = 'Data berhasil disimpan.', array $meta = []): JsonResponse
    {
        return $this->ok($data, $message, $meta, 201);
    }

    /**
     * @param  class-string<JsonResource>  $resourceClass
     * @param  array<string, mixed>  $extraMeta
     */
    protected function paginated(
        LengthAwarePaginator $paginator,
        string $resourceClass,
        string $message = 'OK',
        array $extraMeta = [],
    ): JsonResponse {
        return response()->json([
            'message' => $message,
            'data' => $resourceClass::collection($paginator->getCollection())->resolve(request()),
            'meta' => array_merge([
                'current_page' => $paginator->currentPage(),
                'from' => $paginator->firstItem(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'to' => $paginator->lastItem(),
                'total' => $paginator->total(),
            ], $extraMeta),
            'links' => [
                'first' => $paginator->url(1),
                'last' => $paginator->url($paginator->lastPage()),
                'prev' => $paginator->previousPageUrl(),
                'next' => $paginator->nextPageUrl(),
            ],
        ]);
    }

    protected function resolveRestaurant(Request $request): Restaurant
    {
        return app(ActiveRestaurantContext::class)->resolveOrFail($request->user());
    }

    protected function ensureRestaurantOwns(Model $model, Restaurant $restaurant): void
    {
        abort_unless(
            $model->getAttribute('restaurant_id') === $restaurant->id,
            403,
            'Anda tidak memiliki akses ke data restoran lain.',
        );
    }

    protected function resolvePerPage(Request $request, int $default = 15, int $max = 100): int
    {
        $raw = (int) $request->query('per_page', $default);

        return max(1, min($max, $raw > 0 ? $raw : $default));
    }

    public static function absoluteUrl(?string $path): ?string
    {
        if ($path === null || trim($path) === '') {
            return null;
        }

        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            return $path;
        }

        return url($path);
    }
}
