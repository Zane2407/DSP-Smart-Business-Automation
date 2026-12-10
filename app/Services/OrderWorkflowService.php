<?php

namespace App\Services;

use App\Events\OrderDecisionRecorded;
use App\Events\OrderSubmitted;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class OrderWorkflowService
{
    public function __construct(private readonly AuditLogger $auditLogger) {}

    public function submit(User $user, array $validated): Order
    {
        if (! $user->hasPermissionTo('orders.submit')) {
            abort(403);
        }

        $customer = Customer::query()->findOrFail($validated['customer_id']);
        if ($user->hasRole('Sales') && $customer->salesperson_id !== $user->id) {
            abort(403);
        }

        $order = DB::transaction(function () use ($validated, $user, $customer) {
            $products = Product::query()->whereIn('id', collect($validated['items'])->pluck('product_id'))
                ->where('is_active', true)->get()->keyBy('id');
            $subtotalCents = 0;
            $calculatedItems = [];

            foreach ($validated['items'] as $item) {
                $product = $products->get((int) $item['product_id']);
                if (! $product) {
                    throw ValidationException::withMessages(['items' => 'A selected product is no longer available.']);
                }

                $quantityMilli = $this->decimalToScaledInteger((string) $item['quantity'], 3);
                $unitCents = $this->decimalToScaledInteger((string) $product->unit_price, 2);
                $lineCents = intdiv(($quantityMilli * $unitCents) + 500, 1000);
                $subtotalCents += $lineCents;
                $calculatedItems[] = [
                    'product_id' => $product->id,
                    'product_name' => $product->name,
                    'product_sku' => $product->sku,
                    'quantity' => $this->scaledIntegerToDecimal($quantityMilli, 3),
                    'unit_price' => $this->scaledIntegerToDecimal($unitCents, 2),
                    'line_total' => $this->scaledIntegerToDecimal($lineCents, 2),
                ];
            }

            $order = Order::create([
                'code' => 'ORD-'.now()->format('ymd').'-'.Str::upper(Str::random(6)),
                'customer_id' => $customer->id,
                'salesperson_id' => $user->id,
                'status' => 'submitted',
                'accounting_status' => 'pending',
                'subtotal' => $this->scaledIntegerToDecimal($subtotalCents, 2),
                'tax_amount' => '0.00',
                'total' => $this->scaledIntegerToDecimal($subtotalCents, 2),
                'notes' => $validated['notes'] ?? null,
                'ordered_at' => $validated['ordered_at'],
            ]);
            $order->items()->createMany($calculatedItems);
            $order->approvalHistory()->create(['user_id' => $user->id, 'action' => 'submitted']);
            $this->auditLogger->record('order.submitted', $order, ['total' => $order->total]);

            return $order;
        });

        event(new OrderSubmitted($order));

        return $order;
    }

    public function decide(User $user, Order $order, string $decision, ?string $comment): Order
    {
        if (! in_array($decision, ['approved', 'rejected', 'returned'], true)) {
            throw ValidationException::withMessages(['decision' => 'The selected decision is invalid.']);
        }

        $order = DB::transaction(function () use ($user, $order, $decision, $comment) {
            $lockedOrder = Order::query()->whereKey($order->id)->lockForUpdate()->firstOrFail();
            if (! $user->can('approve', $lockedOrder)) {
                abort(403);
            }
            if ($lockedOrder->status !== 'submitted') {
                throw ValidationException::withMessages(['order' => 'This order has already been reviewed.']);
            }

            $lockedOrder->update(['status' => $decision]);
            $lockedOrder->approvalHistory()->create([
                'user_id' => $user->id,
                'action' => $decision,
                'comment' => $comment,
            ]);
            $this->auditLogger->record('order.'.$decision, $lockedOrder, ['comment' => $comment]);

            return $lockedOrder->load('salesperson');
        });

        event(new OrderDecisionRecorded($order, $decision));

        return $order;
    }

    private function decimalToScaledInteger(string $value, int $scale): int
    {
        if (! preg_match('/\A(\d+)(?:\.(\d+))?\z/', $value, $matches)) {
            throw ValidationException::withMessages(['items' => 'A monetary or quantity value is invalid.']);
        }

        $fraction = substr(str_pad($matches[2] ?? '', $scale, '0'), 0, $scale);

        return ((int) $matches[1] * (10 ** $scale)) + (int) $fraction;
    }

    private function scaledIntegerToDecimal(int $value, int $scale): string
    {
        $factor = 10 ** $scale;

        return intdiv($value, $factor).'.'.str_pad((string) ($value % $factor), $scale, '0', STR_PAD_LEFT);
    }
}
