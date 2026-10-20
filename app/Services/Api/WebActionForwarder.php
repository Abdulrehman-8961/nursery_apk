<?php

namespace App\Services\Api;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Facade;
use Illuminate\Support\ViewErrorBag;
use Illuminate\Validation\ValidationException;
use ReflectionMethod;
use ReflectionNamedType;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

/**
 * Runs an existing web controller action for an API v1 request so the mobile API reuses
 * the web's validation, uploads, notifications and staff action logging instead of
 * re-implementing them.
 *
 * The web actions answer in one of three ways and all are normalised here:
 *  - JSON (most daily-log endpoints)            -> ForwardResult with decoded data
 *  - redirect + flashed "errors" (Blade forms)  -> ValidationException (422)
 *  - redirect + flashed "status"                -> successful ForwardResult
 *  - file / PDF / CSV download                  -> ForwardResult::$response passthrough
 *
 * Auth::user() inside the web action resolves to the token user because auth:sanctum
 * switches the default guard to sanctum for the request.
 */
class WebActionForwarder
{
    /**
     * @param  class-string  $controller
     * @param  array<int, Model>  $models  route-model arguments, matched to the action's typed parameters
     * @param  array<string, string>  $errorKeys  web field name => API field name, applied to validation errors
     */
    public function call(
        string $controller,
        string $method,
        array $input = [],
        array $files = [],
        array $models = [],
        array $errorKeys = [],
        string $httpMethod = 'POST'
    ): ForwardResult {
        return $this->interpret(
            $this->invoke($controller, $method, $input, $files, $models, $errorKeys, $httpMethod),
            app('session.store'),
            $errorKeys
        );
    }

    /**
     * The data a website page hands to its Blade view (rows, stats, ...), so read-only API
     * pages show exactly what the website computes. Null when the action does not render a view
     * (for example it redirects because the nursery is missing).
     *
     * @param  class-string  $controller
     * @param  array<int, Model>  $models
     */
    public function viewData(string $controller, string $method, array $query = [], array $models = []): ?array
    {
        $response = $this->invoke($controller, $method, $query, [], $models, [], 'GET');
        if ($response instanceof \Illuminate\Http\Response) {
            $response = $response->getOriginalContent();
        }

        return $response instanceof \Illuminate\Contracts\View\View ? $response->getData() : null;
    }

    private function invoke(
        string $controller,
        string $method,
        array $input,
        array $files,
        array $models,
        array $errorKeys,
        string $httpMethod
    ): mixed {
        $app = app();
        $original = $app->make('request');
        $session = $app->make('session.store');
        $session->forget(['errors', 'status', 'success', '_old_input']);

        // Input is passed as form parameters; drop the original body headers so Laravel does not
        // try to read a JSON body from the forwarded request.
        $server = array_diff_key($original->server->all(), array_flip(['CONTENT_TYPE', 'HTTP_CONTENT_TYPE', 'CONTENT_LENGTH', 'HTTP_CONTENT_LENGTH']));

        $forward = Request::create(
            $original->getPathInfo(),
            $httpMethod,
            $input,
            $original->cookies->all(),
            $files,
            $server
        );
        $forward->headers->set('Accept', 'application/json');
        $forward->headers->set('X-Requested-With', 'XMLHttpRequest');
        $forward->setUserResolver($original->getUserResolver());
        $forward->setRouteResolver($original->getRouteResolver());
        $forward->setLaravelSession($session);

        $app->instance('request', $forward);
        Facade::clearResolvedInstance('request');

        try {
            $instance = $app->make($controller);
            // String keys are plain route parameters (e.g. ['number' => 2]); the rest are models.
            $arguments = $this->modelArguments($controller, $method, array_filter($models, 'is_int', ARRAY_FILTER_USE_KEY))
                + array_filter($models, 'is_string', ARRAY_FILTER_USE_KEY);
            $response = $app->call([$instance, $method], $arguments);
        } catch (ValidationException $e) {
            throw ValidationException::withMessages($this->remapErrors($e->errors(), $errorKeys));
        } finally {
            $app->instance('request', $original);
            Facade::clearResolvedInstance('request');
        }

        return $response;
    }

    private function interpret(mixed $response, $session, array $errorKeys): ForwardResult
    {
        if ($response instanceof JsonResponse) {
            $data = $response->getData(true);
            $data = is_array($data) ? $data : ['value' => $data];

            return new ForwardResult($response->getStatusCode(), $data, $data['message'] ?? null, $response);
        }

        if ($response instanceof RedirectResponse) {
            $errors = $session->get('errors');
            if ($errors instanceof ViewErrorBag && $errors->any()) {
                throw ValidationException::withMessages(
                    $this->remapErrors($errors->getBag('default')->toArray(), $errorKeys)
                );
            }

            $message = $session->get('status') ?? $session->get('success');

            return new ForwardResult(200, [], is_string($message) ? $message : null, $response);
        }

        if ($response instanceof SymfonyResponse) {
            return new ForwardResult($response->getStatusCode(), [], null, $response);
        }

        return new ForwardResult(200, [], null, null);
    }

    /**
     * @return array<string, Model>
     */
    private function modelArguments(string $controller, string $method, array $models): array
    {
        $arguments = [];
        foreach ((new ReflectionMethod($controller, $method))->getParameters() as $parameter) {
            $type = $parameter->getType();
            foreach ($models as $model) {
                $matchesType = $type instanceof ReflectionNamedType && is_a($model, $type->getName());
                // Untyped route parameters (e.g. destroy($medicineReminder)) are matched by name.
                $matchesName = !$type && $parameter->getName() === lcfirst(class_basename($model));
                if ($matchesType || $matchesName) {
                    $arguments[$parameter->getName()] = $model;
                    break;
                }
            }
        }

        return $arguments;
    }

    private function remapErrors(array $errors, array $errorKeys): array
    {
        if (empty($errorKeys)) {
            return $errors;
        }

        $remapped = [];
        foreach ($errors as $key => $messages) {
            $root = explode('.', $key, 2);
            $apiRoot = $errorKeys[$root[0]] ?? $root[0];
            $apiKey = isset($root[1]) ? $apiRoot . '.' . $root[1] : $apiRoot;
            $remapped[$apiKey] = array_map(
                fn ($message) => str_replace(str_replace('_', ' ', $root[0]), str_replace('_', ' ', $apiRoot), $message),
                (array) $messages
            );
        }

        return $remapped;
    }
}
