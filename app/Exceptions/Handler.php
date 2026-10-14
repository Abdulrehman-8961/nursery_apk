<?php

namespace App\Exceptions;

use App\Support\Api\ApiResponse;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Exceptions\Handler as ExceptionHandler;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

class Handler extends ExceptionHandler
{
    /**
     * A list of exception types with their corresponding custom log levels.
     *
     * @var array<class-string<\Throwable>, \Psr\Log\LogLevel::*>
     */
    protected $levels = [
        //
    ];

    /**
     * A list of the exception types that are not reported.
     *
     * @var array<int, class-string<\Throwable>>
     */
    protected $dontReport = [
        //
    ];

    /**
     * A list of the inputs that are never flashed to the session on validation exceptions.
     *
     * @var array<int, string>
     */
    protected $dontFlash = [
        'current_password',
        'password',
        'password_confirmation',
    ];

    /**
     * Register the exception handling callbacks for the application.
     *
     * @return void
     */
    public function register()
    {
        $this->reportable(function (Throwable $e) {
            //
        });

        // Mobile API v1 always answers with the JSON envelope; web and /api/mobile are untouched.
        $this->renderable(function (Throwable $e, $request) {
            if ($request->is('api/v1', 'api/v1/*')) {
                return $this->renderApiV1Exception($e);
            }
        });
    }

    private function renderApiV1Exception(Throwable $e)
    {
        if ($e instanceof ValidationException) {
            return ApiResponse::error($e->getMessage() ?: 'The given data was invalid.', $e->status, $e->errors());
        }

        if ($e instanceof AuthenticationException) {
            return ApiResponse::error('Unauthenticated.', 401);
        }

        if ($e instanceof HttpExceptionInterface) {
            $status = $e->getStatusCode();
            $message = $e->getMessage();

            if ($e->getPrevious() instanceof ModelNotFoundException || ($status === 404 && $message === '')) {
                $message = 'Resource not found.';
            }

            return ApiResponse::error($message !== '' ? $message : (Response::$statusTexts[$status] ?? 'Error'), $status)
                ->withHeaders($e->getHeaders());
        }

        return ApiResponse::error(
            'Server error.',
            500,
            config('app.debug') ? ['exception' => [get_class($e) . ': ' . $e->getMessage()]] : null
        );
    }
}
