<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\TicketVerificationService;
use App\Support\AdminAccess;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TicketVerificationController extends Controller
{
    public function __invoke(Request $request, TicketVerificationService $verification): JsonResponse
    {
        abort_unless(AdminAccess::allows($request->user(), 'tickets'), 403);

        $validated = $request->validate([
            'ticket_code' => ['required', 'string', 'max:2048'],
        ]);

        $result = $verification->verify($validated['ticket_code'], $request->user());

        return response()->json(
            $result,
            $result['status'] === 'invalid' ? 422 : 200,
        );
    }
}
