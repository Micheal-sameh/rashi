<?php

namespace App\Http\Controllers;

use App\Rules\CheckCanDeleteOrderRule;
use App\Services\OrderService;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    public function __construct(protected OrderService $orderService) {}

    public function index(Request $request)
    {
        $orders = $this->orderService->index($request->user_id, $request->status, $request->membership_code);
        $pendingOrdersCount = $this->orderService->getPendingOrdersCount();

        return view('orders.index', compact('orders', 'pendingOrdersCount'));
    }

    public function received($id)
    {
        if ($failed = $this->failedRuleResponse($id, new CheckCanDeleteOrderRule)) {
            return $failed;
        }
        $order = $this->orderService->received($id);

        if (request()->expectsJson()) {
            return response()->json([
                'success' => true,
                'status' => \App\Enums\OrderStatus::getStringValue($order->status),
                'servant_name' => $order->servant?->name ?? '',
                'message' => 'Order received successfully',
            ]);
        }

        return redirect()->back()->with('success', __('messages.flash_order_received'));
    }

    public function cancel($id)
    {
        if ($failed = $this->failedRuleResponse($id, new CheckCanDeleteOrderRule)) {
            return $failed;
        }

        try {
            $order = $this->orderService->cancel($id);

            if (request()->expectsJson()) {
                return response()->json([
                    'success' => true,
                    'status' => \App\Enums\OrderStatus::getStringValue($order->status),
                    'message' => __('messages.order_cancelled_successfully'),
                ]);
            }

            return redirect()->back()->with('success', __('messages.order_cancelled_successfully'));
        } catch (\Exception $e) {
            report($e);

            if (request()->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => __('messages.error_cancelling_order'),
                ], 500);
            }

            return redirect()->back()->with('error', __('messages.error_cancelling_order'));
        }
    }
}
