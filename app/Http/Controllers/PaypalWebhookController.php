<?php

namespace App\Http\Controllers;

use App\Services\PaypalService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PaypalWebhookController extends Controller
{
    public function __invoke(Request $request, string $mode, PaypalService $paypal): JsonResponse
    {
        abort_unless(in_array($mode, ['sandbox', 'production'], true), 404);
        $paypal->handleWebhook($request, $mode);
        return response()->json(['received' => true]);
    }
}
