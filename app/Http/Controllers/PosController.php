<?php

namespace App\Http\Controllers;

use App\Http\Requests\CheckoutRequest;
use App\Http\Requests\ExchangeSaleItemRequest;
use App\Models\Category;
use App\Models\InventoryMovement;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Sale;
use App\Models\SaleExchange;
use App\Models\SaleItem;
use App\Models\Subcategory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class PosController extends Controller
{
    public function index(): Response
    {
        $receiptId = request()->integer('receipt');

        return Inertia::render('Pos/Index', [
            'products' => Product::query()
                ->where('is_active', true)
                ->with([
                    'category:id,name',
                    'subcategory:id,name,category_id',
                    'variants:id,product_id,color_id,size_id,sku,barcode,retail_price,wholesale_price,stock_quantity,reorder_level',
                    'variants.color:id,name,hex_code',
                    'variants.size:id,eu_size,sort_order',
                ])
                ->orderBy('name')
                ->get(),
            'categories' => Category::query()->where('is_active', true)->orderBy('name')->get(['id', 'name']),
            'subcategories' => Subcategory::query()->where('is_active', true)->orderBy('name')->get(['id', 'category_id', 'name']),
            'receipt' => $receiptId > 0
                ? Sale::query()->with(['items.exchanges', 'payments', 'user:id,name'])->find($receiptId)
                : null,
        ]);
    }

    public function checkout(CheckoutRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $saleId = DB::transaction(function () use ($validated, $request): int {
            $items = $validated['items'];
            $variantIds = collect($items)->pluck('variant_id')->map(fn ($id): int => (int) $id)->all();
            $variants = ProductVariant::query()
                ->with(['product', 'color', 'size'])
                ->whereIn('id', $variantIds)
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');
            $subtotalCents = 0;
            $lines = [];

            foreach ($items as $index => $item) {
                $variant = $variants->get((int) $item['variant_id']);
                $quantity = (int) $item['quantity'];

                if (! $variant->product->is_active) {
                    throw ValidationException::withMessages([
                        "items.{$index}.variant_id" => 'This shoe style is no longer available for sale.',
                    ]);
                }

                if ($variant->stock_quantity < $quantity) {
                    throw ValidationException::withMessages([
                        "items.{$index}.quantity" => "Only {$variant->stock_quantity} pair(s) are currently available.",
                    ]);
                }

                $priceField = $item['price_mode'] === 'wholesale' ? 'wholesale_price' : 'retail_price';
                $minimumUnitPriceCents = (int) round((float) $variant->{$priceField} * 100);
                $unitPriceCents = (int) round((float) $item['unit_price'] * 100);

                if ($unitPriceCents < $minimumUnitPriceCents) {
                    throw ValidationException::withMessages([
                        "items.{$index}.unit_price" => "The selling price cannot be below the configured {$item['price_mode']} price.",
                    ]);
                }

                $lineTotalCents = $unitPriceCents * $quantity;
                $subtotalCents += $lineTotalCents;
                $lines[] = [
                    'variant' => $variant,
                    'quantity' => $quantity,
                    'price_mode' => $item['price_mode'],
                    'unit_price_cents' => $unitPriceCents,
                    'line_total_cents' => $lineTotalCents,
                    'minimum_line_total_cents' => $minimumUnitPriceCents * $quantity,
                ];
            }

            $discountCents = (int) round((float) $validated['discount'] * 100);

            if ($discountCents >= $subtotalCents) {
                throw ValidationException::withMessages([
                    'discount' => 'The discount must be less than the subtotal.',
                ]);
            }

            $allocatedDiscountCents = 0;

            foreach ($lines as $index => $line) {
                $lineDiscountCents = $index === count($lines) - 1 || $subtotalCents === 0
                    ? $discountCents - $allocatedDiscountCents
                    : intdiv($discountCents * $line['line_total_cents'], $subtotalCents);

                if ($line['line_total_cents'] - $lineDiscountCents < $line['minimum_line_total_cents']) {
                    throw ValidationException::withMessages([
                        'discount' => 'The discount cannot reduce the sale below the configured price tiers.',
                    ]);
                }

                $allocatedDiscountCents += $lineDiscountCents;
            }

            $taxableCents = $subtotalCents - $discountCents;
            $taxCents = intdiv($taxableCents * 16 + 50, 100);
            $totalCents = $taxableCents + $taxCents;
            $paymentCents = array_sum(array_map(
                fn (array $payment): int => (int) round((float) $payment['amount'] * 100),
                $validated['payments'],
            ));

            if ($paymentCents !== $totalCents) {
                throw ValidationException::withMessages([
                    'payments' => 'Payment amounts must equal the sale total.',
                ]);
            }

            $sale = Sale::query()->create([
                'receipt_number' => 'LS-'.now()->format('ymd').'-'.Str::upper(Str::random(8)),
                'user_id' => $request->user()->id,
                'subtotal' => $this->money($subtotalCents),
                'discount' => $this->money($discountCents),
                'discount_reason' => $validated['discount_reason'] ?? null,
                'tax' => $this->money($taxCents),
                'total' => $this->money($totalCents),
                'status' => 'completed',
            ]);

            foreach ($lines as $line) {
                /** @var ProductVariant $variant */
                $variant = $line['variant'];
                $quantity = $line['quantity'];
                $saleItem = $sale->items()->create([
                    'product_variant_id' => $variant->id,
                    'product_name' => $variant->product->name,
                    'sku' => $variant->sku,
                    'color_name' => $variant->color->name,
                    'eu_size' => $variant->size->eu_size,
                    'price_mode' => $line['price_mode'],
                    'quantity' => $quantity,
                    'unit_price' => $this->money($line['unit_price_cents']),
                    'unit_cost' => $variant->cost_price,
                    'line_total' => $this->money($line['line_total_cents']),
                ]);

                $variant->decrement('stock_quantity', $quantity);

                InventoryMovement::query()->create([
                    'product_variant_id' => $variant->id,
                    'user_id' => $request->user()->id,
                    'sale_id' => $sale->id,
                    'sale_item_id' => $saleItem->id,
                    'movement_type' => 'sale',
                    'quantity_change' => -$quantity,
                    'notes' => 'Sale '.$sale->receipt_number,
                ]);
            }

            foreach ($validated['payments'] as $payment) {
                $sale->payments()->create([
                    'method' => $payment['method'],
                    'amount' => number_format((float) $payment['amount'], 2, '.', ''),
                    'reference_code' => $payment['method'] === 'mpesa'
                        ? ($validated['mpesa_reference'] ?? null)
                        : null,
                ]);
            }

            return $sale->id;
        }, attempts: 3);

        return redirect()
            ->route('pos.index', ['receipt' => $saleId])
            ->with('success', 'Sale completed.');
    }

    public function exchange(
        ExchangeSaleItemRequest $request,
        SaleItem $saleItem,
    ): RedirectResponse {
        $validated = $request->validated();

        DB::transaction(function () use ($request, $saleItem, $validated): void {
            $lockedSaleItem = SaleItem::query()->lockForUpdate()->findOrFail($saleItem->id);
            if ($lockedSaleItem->sale->status !== 'completed') {
                throw ValidationException::withMessages([
                    'to_variant_id' => 'Only completed sales can be exchanged.',
                ]);
            }

            $fromVariantId = $lockedSaleItem->product_variant_id;
            $toVariantId = (int) $validated['to_variant_id'];

            if ($fromVariantId === $toVariantId) {
                throw ValidationException::withMessages([
                    'to_variant_id' => 'Choose a different size to exchange this item.',
                ]);
            }

            $variants = ProductVariant::query()
                ->with(['product', 'color', 'size'])
                ->whereIn('id', [$fromVariantId, $toVariantId])
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');
            $fromVariant = $variants->get($fromVariantId);
            $toVariant = $variants->get($toVariantId);

            if (
                $fromVariant->product_id !== $toVariant->product_id
                || $fromVariant->color_id !== $toVariant->color_id
            ) {
                throw ValidationException::withMessages([
                    'to_variant_id' => 'Choose another size of the same shoe and color.',
                ]);
            }

            $quantity = $lockedSaleItem->quantity;

            if ($toVariant->stock_quantity < $quantity) {
                throw ValidationException::withMessages([
                    'to_variant_id' => "Only {$toVariant->stock_quantity} pair(s) of the selected size are available.",
                ]);
            }

            $fromVariant->increment('stock_quantity', $quantity);
            $toVariant->decrement('stock_quantity', $quantity);
            $lockedSaleItem->update([
                'product_variant_id' => $toVariant->id,
                'sku' => $toVariant->sku,
                'color_name' => $toVariant->color->name,
                'eu_size' => $toVariant->size->eu_size,
            ]);

            SaleExchange::query()->create([
                'sale_item_id' => $lockedSaleItem->id,
                'from_variant_id' => $fromVariant->id,
                'to_variant_id' => $toVariant->id,
                'user_id' => $request->user()->id,
                'quantity' => $quantity,
                'price_adjustment' => $validated['price_adjustment'] ?? 0,
                'notes' => $validated['notes'] ?? null,
            ]);

            foreach ([[$fromVariant, $quantity, 'exchange_return'], [$toVariant, -$quantity, 'exchange_out']] as [$variant, $change, $type]) {
                InventoryMovement::query()->create([
                    'product_variant_id' => $variant->id,
                    'user_id' => $request->user()->id,
                    'sale_id' => $lockedSaleItem->sale_id,
                    'sale_item_id' => $lockedSaleItem->id,
                    'movement_type' => $type,
                    'quantity_change' => $change,
                    'notes' => 'Size exchange for '.$lockedSaleItem->sale->receipt_number,
                ]);
            }
        }, attempts: 3);

        return redirect()
            ->route('pos.index', ['receipt' => $saleItem->sale_id])
            ->with('success', 'Size exchange completed.');
    }

    private function money(int $cents): string
    {
        return number_format($cents / 100, 2, '.', '');
    }
}
