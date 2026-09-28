<?php

namespace App\Exceptions;

use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class UnallowedActionException extends Exception
{
    public function __construct(
        string $message,
        public readonly string $reasonCode = 'UNALLOWED_ACTION',
        public readonly array $details = []
    ) {
        parent::__construct($message);
    }

    public function render(Request $request): JsonResponse|RedirectResponse
    {
        if ($request->expectsJson() || $request->is('api/*')) {
            return response()->json([
                'success' => false,
                'error_code' => $this->reasonCode,
                'message' => $this->getMessage(),
                'errors' => [
                    'unallowed' => [$this->getMessage()],
                ],
                'data' => $this->details,
            ], 422);
        }

        return redirect()->back()
            ->withInput()
            ->withErrors(['unallowed' => $this->getMessage()]);
    }
}
