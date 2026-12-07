<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;

class PaymentController extends Controller
{
    /**
     * Display a listing of payments
     */
    public function index(Request $request)
    {
        $user = $request->user();
        $user?->loadMissing('role');
        $query = Payment::with(['order.user']);

        if ($user?->role?->name === 'customer') {
            $query->whereHas('order', fn ($q) => $q->where('user_id', $user->id));
        } elseif ($user?->role?->name === 'driver') {
            $query->whereHas('order', fn ($q) => $q->where('agent_user_id', $user->id));
        }

        // Filtrar por status se fornecido
        if ($request->has('status')) {
            $query->where('status', $request->status);
        }

        // Filtrar por método de pagamento se fornecido
        if ($request->has('payment_method')) {
            $query->where('payment_method', $request->payment_method);
        }

        // Filtrar por data
        if ($request->has('date_from')) {
            $query->whereDate('created_at', '>=', $request->date_from);
        }

        if ($request->has('date_to')) {
            $query->whereDate('created_at', '<=', $request->date_to);
        }

        if ($request->filled('search')) {
            $search = $request->string('search')->toString();
            $query->whereHas('order', function ($q) use ($search) {
                $q->where('code', 'like', '%'.$search.'%')
                    ->orWhereHas('user', fn ($user) => $user->where('name', 'like', '%'.$search.'%'));
            });
        }

        $payments = $query->orderBy('created_at', 'desc')->paginate(
            min(max($request->integer('per_page', 15), 1), 50)
        );

        return response()->json([
            'status' => 'success',
            'data' => $payments
        ]);
    }

    /**
     * Store a newly created payment
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'order_id' => 'required|exists:orders,id',
            'amount' => 'required|numeric|min:0',
            'payment_method' => 'required|string|in:'.implode(',', Payment::METHODS),
            'transaction_id' => 'nullable|string|max:255',
            'description' => 'nullable|string|max:500',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        $order = Order::findOrFail($request->order_id);
        $user = $request->user();
        $user?->loadMissing('role');

        if ($order->user_id !== $user?->id && ! in_array($user?->role?->name, ['admin', 'manager'], true)) {
            return response()->json([
                'status' => 'error',
                'message' => 'Unauthorized',
            ], 403);
        }

        // Verificar se o valor não excede o total do pedido
        $totalPaid = Payment::where('order_id', $order->id)
            ->where('status', 'completed')
            ->sum('amount');

        if (($totalPaid + $request->amount) > $order->total_price) {
            return response()->json([
                'status' => 'error',
                'message' => 'Payment amount exceeds order total'
            ], 422);
        }

        $payment = Payment::create([
            'order_id' => $request->order_id,
            'amount' => $request->amount,
            'payment_method' => $request->payment_method,
            'transaction_id' => $request->transaction_id,
            'description' => $request->description,
            'status' => 'pending',
        ]);

        return response()->json([
            'status' => 'success',
            'message' => 'Payment created successfully',
            'data' => $payment->load('order')
        ], 201);
    }

    /**
     * Display the specified payment
     */
    public function show(string $id)
    {
        $payment = Payment::with(['order.user'])->findOrFail($id);

        return response()->json([
            'status' => 'success',
            'data' => $payment
        ]);
    }

    /**
     * Update the specified payment
     */
    public function update(Request $request, string $id)
    {
        $payment = Payment::findOrFail($id);

        $validator = Validator::make($request->all(), [
            'status' => 'sometimes|required|string|in:pending,completed,failed,refunded',
            'transaction_id' => 'nullable|string|max:255',
            'description' => 'nullable|string|max:500',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        // Se status está sendo alterado para completed, definir paid_at
        if ($request->status === 'completed' && $payment->status !== 'completed') {
            $payment->paid_at = now();
        }

        $payment->update($request->only(['status', 'transaction_id', 'description']));

        return response()->json([
            'status' => 'success',
            'message' => 'Payment updated successfully',
            'data' => $payment->load('order')
        ]);
    }

    /**
     * Remove the specified payment
     */
    public function destroy(string $id)
    {
        $payment = Payment::findOrFail($id);

        if ($payment->status === 'completed') {
            return response()->json([
                'status' => 'error',
                'message' => 'Cannot delete completed payment'
            ], 422);
        }

        $payment->delete();

        return response()->json([
            'status' => 'success',
            'message' => 'Payment deleted successfully'
        ]);
    }

    /**
     * Confirm payment
     */
    public function confirm(Request $request, string $id)
    {
        $payment = Payment::with('order')->findOrFail($id);

        if ($payment->status !== 'pending') {
            return response()->json([
                'status' => 'error',
                'message' => 'Payment is not pending'
            ], 422);
        }

        $user = $request->user();
        $user?->loadMissing('role');
        $order = $payment->order;
        $role = $user?->role?->name;
        $isAdmin = in_array($role, ['admin', 'manager'], true);
        $isDriver = $order?->agent_user_id === $user?->id;

        // Dinheiro: motorista (na entrega) ou admin. Digital: só admin/manager (nunca o cliente).
        if ($payment->payment_method === 'cash') {
            if (! $isAdmin && ! $isDriver) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Cash payments are confirmed on delivery',
                ], 403);
            }
        } elseif (! $isAdmin) {
            return response()->json([
                'status' => 'error',
                'message' => 'Unauthorized',
            ], 403);
        }

        $validator = Validator::make($request->all(), [
            'transaction_id' => 'nullable|string|max:255',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        $payment->update([
            'status' => 'completed',
            'paid_at' => now(),
            'transaction_id' => $request->transaction_id,
        ]);

        if ($order && $payment->payment_method !== 'cash' && $order->isShopDelivery()) {
            app(\App\Services\DispatchService::class)->notifyShopOfNewOrder(
                $order->fresh(['user', 'shop.owner', 'orderItems.product', 'orderStatus', 'orderType'])
            );
        }

        return response()->json([
            'status' => 'success',
            'message' => 'Payment confirmed successfully',
            'data' => $payment->load('order')
        ]);
    }

    /**
     * Refund payment
     */
    public function refund(Request $request, string $id)
    {
        $payment = Payment::findOrFail($id);

        if ($payment->status !== 'completed') {
            return response()->json([
                'status' => 'error',
                'message' => 'Only completed payments can be refunded'
            ], 422);
        }

        $validator = Validator::make($request->all(), [
            'reason' => 'required|string|max:500',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        $payment->update([
            'status' => 'refunded',
            'description' => ($payment->description ? $payment->description . ' | ' : '') . 'Refund: ' . $request->reason,
        ]);

        return response()->json([
            'status' => 'success',
            'message' => 'Payment refunded successfully',
            'data' => $payment->load('order')
        ]);
    }

    /**
     * Get payments for an order
     */
    public function getByOrder(Request $request, string $orderId)
    {
        $order = Order::findOrFail($orderId);
        $user = $request->user();
        $user?->loadMissing('role');
        $role = $user?->role?->name;
        $allowed = in_array($role, ['admin', 'manager'], true)
            || $order->user_id === $user?->id
            || $order->agent_user_id === $user?->id;

        if (! $allowed) {
            return response()->json([
                'status' => 'error',
                'message' => 'Unauthorized',
            ], 403);
        }

        $payments = Payment::where('order_id', $orderId)
            ->orderBy('created_at', 'desc')
            ->get();

        return response()->json([
            'status' => 'success',
            'data' => $payments
        ]);
    }
}
