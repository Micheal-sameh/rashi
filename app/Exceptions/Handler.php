<?php

namespace App\Exceptions;

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\DetectsLostConnections;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Exceptions\Handler as ExceptionHandler;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use PDOException;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Throwable;

class Handler extends ExceptionHandler
{
    use DetectsLostConnections;

    /**
     * The list of the inputs that are never flashed to the session on validation exceptions.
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
     */
    public function register(): void
    {
        $this->reportable(function (Throwable $e) {
            //
        });
    }

    /**
     * Render an exception into an HTTP response.
     */
    public function render($request, Throwable $e)
    {
        if ($this->isDatabaseConnectionFailure($e) && $request instanceof Request && ! $request->expectsJson()) {
            return response()->view('errors.database', [], Response::HTTP_INTERNAL_SERVER_ERROR);
        }

        if ($request instanceof Request && ($request->is('api/*') || $request->expectsJson())) {
            if ($e instanceof AuthenticationException) {
                return $this->errorJson(__('messages.unauthorized'), Response::HTTP_UNAUTHORIZED);
            }

            if ($e instanceof AuthorizationException) {
                // Policies can deny with denyAsNotFound() to hide that a record exists.
                if ($e->status() === Response::HTTP_NOT_FOUND) {
                    return $this->errorJson($this->translateOr('messages.not_found', 'Not Found'), Response::HTTP_NOT_FOUND);
                }

                return $this->errorJson(__('messages.unauthorized'), Response::HTTP_FORBIDDEN);
            }

            if ($e instanceof ModelNotFoundException || $e instanceof NotFoundHttpException) {
                return $this->errorJson($this->translateOr('messages.not_found', 'Not Found'), Response::HTTP_NOT_FOUND);
            }

            if (! config('app.debug') && ! $this->isRenderedByFramework($e)) {
                return $this->errorJson($this->translateOr('messages.internal_server_error', 'Server Error'), Response::HTTP_INTERNAL_SERVER_ERROR);
            }
        }

        return parent::render($request, $e);
    }

    /**
     * Determine if the framework already renders this exception safely.
     */
    protected function isRenderedByFramework(Throwable $e): bool
    {
        return $e instanceof HttpExceptionInterface
            || $e instanceof ValidationException
            || $e instanceof AuthorizationException
            || $e instanceof HttpResponseException;
    }

    protected function errorJson(string $message, int $status)
    {
        return response()->json([
            'status_code' => $status,
            'message' => $message,
        ], $status);
    }

    protected function translateOr(string $key, string $fallback): string
    {
        $translated = __($key);

        return $translated === $key ? $fallback : $translated;
    }

    /**
     * Determine if the given exception represents a database connectivity failure.
     */
    protected function isDatabaseConnectionFailure(Throwable $e): bool
    {
        // QueryException extends PDOException and its message always contains
        // "(Connection: <name>, ...)", so inspect the underlying driver error instead.
        if (! $e instanceof PDOException) {
            return false;
        }

        $driverError = $e instanceof QueryException ? ($e->getPrevious() ?? $e) : $e;

        return $this->causedByLostConnection($driverError)
            || preg_match('/SQLSTATE\[HY000\] \[(1045|1049|2002|2003|2005|2006)\]/', $driverError->getMessage()) === 1;
    }
}
