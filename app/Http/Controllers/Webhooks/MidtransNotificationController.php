<?php

namespace App\Http\Controllers\Webhooks;

use App\Actions\Payments\HandleMidtransNotification;
use App\Exceptions\InvalidMidtransNotification;
use App\Exceptions\InvalidMidtransSignature;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MidtransNotificationController extends Controller
{
    public function __invoke(Request $request, HandleMidtransNotification $handler): JsonResponse
    {
        try {
            $payment = $handler->handle($request->all());
        } catch (InvalidMidtransSignature) {
            return response()->json(['message' => 'Invalid signature.'], 401);
        } catch (InvalidMidtransNotification $exception) {
            return response()->json(['message' => $exception->getMessage()], 422);
        }

        return response()->json([
            'status' => 'ok',
            'gateway_order_id' => $payment->gateway_order_id,
            'payment_status' => (string) $payment->getRawOriginal('status'),
        ]);
    }
}
