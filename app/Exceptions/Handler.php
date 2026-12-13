<?php

namespace App\Exceptions;

use Illuminate\Foundation\Exceptions\Handler as ExceptionHandler;
use Throwable;

class Handler extends ExceptionHandler
{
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
        $this->renderable(function (\Symfony\Component\HttpKernel\Exception\HttpException $exception, $request) {
            if ($exception->getStatusCode() === 409 && $request->routeIs('mpp.*') && !$request->expectsJson()) {
                return response()->view('mpp.conflict', ['message' => $exception->getMessage()], 409);
            }
        });

        $this->reportable(function (Throwable $e) {
            //
        });
    }
}
