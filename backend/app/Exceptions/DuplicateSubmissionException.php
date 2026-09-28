<?php

namespace App\Exceptions;

use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class DuplicateSubmissionException extends Exception
{
    public function __construct(
        string $message,
        public readonly string $existingReference,
        public readonly string $type = 'complaint',
        public readonly ?string $status = null,
        public readonly ?string $submittedAt = null
    ) {
        parent::__construct($message);
    }

    public function render(Request $request): JsonResponse|RedirectResponse
    {
        if ($request->expectsJson() || $request->is('api/*')) {
            $refKey = $this->type === 'tip' ? 'existing_tip_number' : 'existing_ticket';

            return response()->json([
                'success' => false,
                'error_code' => 'DUPLICATE_SUBMISSION',
                'message' => $this->getMessage(),
                $refKey => $this->existingReference,
                'errors' => [
                    'duplicate' => [$this->getMessage()],
                ],
                'data' => [
                    'reference_number' => $this->existingReference,
                    'type' => $this->type,
                    'status' => $this->status,
                    'submitted_at' => $this->submittedAt,
                ],
            ], 409);
        }

        $sessionKey = $this->type === 'tip' ? 'duplicate_tip' : 'duplicate_ticket';

        return redirect()->back()
            ->withInput()
            ->withErrors(['duplicate' => $this->getMessage()])
            ->with($sessionKey, $this->existingReference);
    }
}
