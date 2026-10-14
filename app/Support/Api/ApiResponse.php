<?php

namespace App\Support\Api;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Builds the standard v1 envelope: { success, message, data, errors }.
 */
class ApiResponse
{
    public static function success(mixed $data = null, string $message = 'OK', int $status = 200): JsonResponse
    {
        return response()->json([
            'success' => true,
            'message' => $message,
            'data' => self::resolve($data),
            'errors' => null,
        ], $status);
    }

    public static function created(mixed $data = null, string $message = 'Created.'): JsonResponse
    {
        return self::success($data, $message, 201);
    }

    public static function error(string $message, int $status = 400, ?array $errors = null, mixed $data = null): JsonResponse
    {
        return response()->json([
            'success' => false,
            'message' => $message,
            'data' => self::resolve($data),
            'errors' => $errors ?: null,
        ], $status);
    }

    /**
     * Lists are always returned as data.items (+ data.pagination when paginated).
     *
     * @param  iterable|LengthAwarePaginator  $items
     * @param  class-string<JsonResource>|null  $resource
     */
    public static function list(iterable $items, ?string $resource = null, string $message = 'OK', array $extra = []): JsonResponse
    {
        $pagination = null;
        if ($items instanceof LengthAwarePaginator) {
            $pagination = [
                'current_page' => $items->currentPage(),
                'last_page' => $items->lastPage(),
                'per_page' => $items->perPage(),
                'total' => $items->total(),
            ];
            $items = $items->items();
        }

        $rows = collect($items);
        if ($resource) {
            $rows = $resource::collection($rows)->resolve();
        }

        return self::success(array_merge($extra, array_filter([
            'items' => array_values(is_array($rows) ? $rows : $rows->all()),
            'pagination' => $pagination,
        ], fn ($value) => $value !== null)), $message);
    }

    private static function resolve(mixed $data): mixed
    {
        if ($data instanceof JsonResource) {
            return $data->resolve(request());
        }

        return $data;
    }
}
