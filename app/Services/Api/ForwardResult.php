<?php

namespace App\Services\Api;

use App\Support\Api\ApiResponse;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

class ForwardResult
{
    public function __construct(
        public readonly int $status,
        public readonly array $data,
        public readonly ?string $message,
        public readonly ?Response $response,
    ) {
    }

    public function ok(): bool
    {
        return $this->status < 400 && ($this->data['success'] ?? true) !== false;
    }

    public function id(): ?int
    {
        return isset($this->data['id']) ? (int) $this->data['id'] : null;
    }

    public function errorResponse(): JsonResponse
    {
        $status = $this->status >= 400 ? $this->status : 422;
        $errors = $this->data['errors'] ?? null;

        return ApiResponse::error($this->message ?: ($this->data['error'] ?? 'The request could not be completed.'), $status, is_array($errors) ? $errors : null);
    }
}
