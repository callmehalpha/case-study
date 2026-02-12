<?php

namespace App\Traits;

use Illuminate\Auth\AuthenticationException;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\QueryException;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Throwable;

trait ResponseTrait
{
    /**
     * Return a success JSON response.
     */
    public function successResponse(string $message, mixed $data = [], int $status = 200): \Illuminate\Http\JsonResponse
    {
        return response()->json([
            "success" => true,
            "message" => $message,
            "data" => $data,
        ], $status);
    }

    /**
     * Return a resource created JSON response.
     */
    public function resourceCreated(string $message = "Resource created", int $status = 201): \Illuminate\Http\JsonResponse
    {
        return response()->json([
            "success" => true,
            "message" => $message,
        ], $status);
    }

    /**
     * Return an error JSON response.
     */
    public function errorResponse(mixed $errors, string $message = "Something went wrong", int $status = 500): \Illuminate\Http\JsonResponse
    {
        return response()->json([
            "success" => false,
            "message" => $message,
            "errors" => $errors,
        ], $status);
    }

    /**
     * Handle various exceptions and return a standardized JSON response.
     */
    public function handleException(Throwable $exception): \Illuminate\Http\JsonResponse
    {
        // Validation Exceptions
        if ($exception instanceof ValidationException) {
             return $this->errorResponse(
                $exception->errors(),
                "Validation failed",
                422
            );
        }

        // Not Found Exceptions (Model or HTTP)
        if ($exception instanceof ModelNotFoundException || $exception instanceof NotFoundHttpException) {
            return $this->errorResponse(
                null,
                "Resource not found",
                404
            );
        }

        // Authentication Exceptions (Unauthenticated)
        if ($exception instanceof AuthenticationException) {
            return $this->errorResponse(
                null,
                "Unauthenticated",
                401
            );
        }

        // Authorization Exceptions (Forbidden)
        if ($exception instanceof AuthorizationException || $exception instanceof AccessDeniedHttpException) {
            return $this->errorResponse(
                null,
                "Unauthorized access",
                403
            );
        }

        // Database Query Exceptions
        if ($exception instanceof QueryException) {
            return $this->handleQueryException($exception);
        }

        // Generic HTTP Exceptions
        if ($exception instanceof HttpException) {
            return $this->errorResponse(
                null,
                $exception->getMessage(),
                $exception->getStatusCode()
            );
        }

        // General Server Errors
        // Hide sensitive details in production
        $message = app()->environment('production') 
            ? "An unexpected error occurred" 
            : $exception->getMessage();
            
        $debugData = app()->environment('production') 
            ? null 
            : ['trace' => $exception->getTraceAsString()];

        return $this->errorResponse(
            $debugData,
            $message,
            500
        );
    }

    /**
     * Specific handling for Database Query Exceptions.
     */
    protected function handleQueryException(QueryException $exception): \Illuminate\Http\JsonResponse
    {
        // Check for Unique Violation (SQLSTATE 23505) - Compatible with Postgres & MySQL
        // verify both code and errorInfo for robust detection
        $errorCode = $exception->getCode();
        $sqlState = $exception->errorInfo[0] ?? null;

        if ($errorCode === '23505' || $sqlState === '23505') {
            return $this->errorResponse(
                null,
                "Duplicate entry detected. This record already exists.",
                409
            );
        }

        // Default DB Error
        $message = app()->environment('production') 
            ? "Database error" 
            : $exception->getMessage();
            
        $debugData = app()->environment('production')
            ? null
            : ['sql' => $exception->getSql()];

        return $this->errorResponse(
            $debugData,
            $message,
            500
        );
    }
}
