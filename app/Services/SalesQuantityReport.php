<?php

namespace App\Services;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Support\BusinessTime;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class SalesQuantityReport
{
    /** Quantities only. Each order contributes once to a product's timing average. */
    public function generate(array $filters): array
    {
        $catalog = $this->catalog();
        $products = [];
        $totals = $this->emptyStats();

        foreach ($this->items($filters)->orderBy('order_items.order_id')->orderBy('order_items.id')->cursor() as $item) {
            $minutes = $this->completionMinutes($item);
            $area = $this->areaLabel($item);

            foreach ($this->portions($item, $catalog) as $portion) {
                $key = $portion['key'];
                $products[$key] ??= array_replace($portion, $this->emptyStats(), ['areas' => []]);
                $products[$key]['areas'][$area] ??= ['name' => $area] + $this->emptyStats();
                $this->add($totals, $item, $portion['units'], $minutes);
                $this->add($products[$key], $item, $portion['units'], $minutes);
                $this->add($products[$key]['areas'][$area], $item, $portion['units'], $minutes);
            }
        }

        $products = collect($products)->map(function (array $product): array {
            $product['areas'] = collect($product['areas'])->map(fn (array $area) => $this->finish($area))
                ->sortByDesc('units')->values()->all();

            return $this->finish($product);
        })->sort(fn (array $a, array $b) => ($b['units'] <=> $a['units']) ?: strnatcasecmp($a['name'], $b['name']));

        $categories = $products->groupBy('category')->map(fn (Collection $rows, string $name) => [
            'name' => $name,
            'units' => (int) $rows->sum('units'),
            'products' => $rows->values()->all(),
        ])->sortKeys(SORT_NATURAL | SORT_FLAG_CASE)->values()->all();

        return [
            'summary' => $this->finish($totals) + ['products' => $products->count(), 'categories' => count($categories)],
            'categories' => $categories,
            'products' => $products->all(),
        ];
    }

    /** Load customizations only when a product is opened, in bounded batches. */
    public function specifications(array $filters, array $product): array
    {
        $catalog = $this->catalog();
        $specifications = [];
        $this->items($filters)
            ->where(function (Builder $query) use ($product): void {
                $query->where(function (Builder $line) use ($product): void {
                    $line->where('order_items.product_id', $product['product_id'])
                        ->where('order_items.product_name', $product['snapshot_name']);
                })->orWhereNotNull('order_items.promotion_selections');
            })
            ->with(['addons:id,order_item_id,addon_name,quantity', 'ingredients:id,order_item_id,ingredient_name,quantity'])
            ->chunkById(500, function (Collection $items) use (&$specifications, $catalog, $product): void {
                foreach ($items as $item) {
                    foreach ($this->portions($item, $catalog) as $portion) {
                        if ($portion['key'] !== $product['key']) {
                            continue;
                        }

                        $labels = [];
                        foreach ($item->ingredients as $ingredient) {
                            $labels[] = 'Ingrediente: '.$ingredient->ingredient_name.$this->quantitySuffix($ingredient->quantity);
                        }
                        foreach ($item->addons as $addon) {
                            $labels[] = 'Extra: '.$addon->addon_name.$this->quantitySuffix($addon->quantity);
                        }
                        if ($portion['promotion'] !== null) {
                            $labels[] = 'Promoción: '.$portion['promotion'];
                        }
                        if (trim((string) $item->notes) !== '') {
                            $labels[] = 'Nota: '.trim($item->notes);
                        }
                        sort($labels, SORT_NATURAL | SORT_FLAG_CASE);
                        $key = json_encode($labels, JSON_UNESCAPED_UNICODE);
                        $specifications[$key] ??= ['labels' => $labels ?: ['Sin especificaciones adicionales'], 'units' => 0];
                        $specifications[$key]['units'] += $portion['units'];
                    }
                }
            }, 'order_items.id', 'id');

        return collect($specifications)->sortByDesc('units')->values()->all();
    }

    private function items(array $filters): Builder
    {
        $orders = Order::query()->finalizedForAccounting()->select('orders.id');
        if ($filters['register_id'] !== '') {
            $orders->where('cash_register_id', (int) $filters['register_id']);
        }
        if ($filters['mode'] === 'daily' && $filters['register_id'] === '') {
            [$start, $end] = BusinessTime::dateRange($filters['date'], $filters['date']);
            // Sale date is the accounting event, including orders opened the previous day.
            $orders->whereRaw('COALESCE(paid_at, accounted_at, created_at) BETWEEN ? AND ?', [$start, $end]);
        }

        return OrderItem::query()
            ->whereIn('order_items.order_id', $orders)
            ->where('order_items.is_cancelled', false)
            ->where('order_items.quantity', '>', 0)
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->select([
                'order_items.id', 'order_items.order_id', 'order_items.product_id', 'order_items.product_name',
                'order_items.quantity', 'order_items.notes', 'order_items.promotion_selections',
                'orders.type as order_type', 'orders.source as order_source',
                'orders.created_at as order_created_at', 'orders.paid_at as order_paid_at',
                'orders.accounted_at as order_accounted_at',
            ]);
    }

    private function catalog(): Collection
    {
        return Product::withTrashed()->leftJoin('categories', 'categories.id', '=', 'products.category_id')
            ->get(['products.id', 'categories.name as category_name'])->keyBy('id');
    }

    private function portions(OrderItem $item, Collection $catalog): array
    {
        $selected = collect($item->promotion_selections ?? [])->flatMap(fn (array $group) => $group['items'] ?? []);
        if ($selected->isNotEmpty()) {
            return $selected->filter(fn (array $selection) => (int) ($selection['quantity'] ?? 0) > 0)
                ->map(fn (array $selection) => $this->portion(
                    isset($selection['product_id']) ? (int) $selection['product_id'] : null,
                    (string) ($selection['product_name'] ?? ''),
                    (int) $item->quantity * (int) $selection['quantity'],
                    $catalog,
                    $selection['category_name'] ?? null,
                    $item->product_name,
                ))->all();
        }

        return [$this->portion($item->product_id, (string) $item->product_name, (int) $item->quantity, $catalog)];
    }

    private function portion(?int $id, string $name, int $units, Collection $catalog, ?string $category = null, ?string $promotion = null): array
    {
        return [
            'key' => sha1(json_encode([$id, $name])),
            'product_id' => $id,
            'snapshot_name' => $name,
            'name' => trim($name) !== '' ? $name : 'Producto sin nombre',
            'category' => $catalog->get($id)?->category_name ?? $category ?? 'Sin categoría',
            'units' => $units,
            'promotion' => $promotion,
        ];
    }

    private function areaLabel(OrderItem $item): string
    {
        return match (true) {
            $item->order_source === 'kiosk' => 'Kiosco',
            $item->order_type === 'mesa' => 'Mesas',
            $item->order_type === 'delivery' => 'Delivery',
            $item->order_type === 'pick_up' => 'Pick-up',
            $item->order_source === 'online' => 'En línea',
            $item->order_type === 'ventanilla' => 'Ventanilla',
            default => 'Otras áreas',
        };
    }

    private function completionMinutes(OrderItem $item): ?float
    {
        $end = $item->order_paid_at ?? $item->order_accounted_at;
        if (! $item->order_created_at || ! $end) {
            return null;
        }
        $minutes = Carbon::parse($item->order_created_at)->diffInMinutes(Carbon::parse($end), false);

        return $minutes >= 0 ? $minutes : null;
    }

    private function emptyStats(): array
    {
        return ['units' => 0, 'orders' => 0, 'timed_orders' => 0, 'total_minutes' => 0.0, 'last_order_id' => null];
    }

    private function add(array &$stats, OrderItem $item, int $units, ?float $minutes): void
    {
        $stats['units'] += $units;
        // Items are ordered by order_id, so repeated lines and combo components do not duplicate orders.
        if ($stats['last_order_id'] !== (int) $item->order_id) {
            $stats['orders']++;
            $stats['last_order_id'] = (int) $item->order_id;
            if ($minutes !== null) {
                $stats['timed_orders']++;
                $stats['total_minutes'] += $minutes;
            }
        }
    }

    private function finish(array $stats): array
    {
        $stats['average_minutes'] = $stats['timed_orders'] > 0 ? round($stats['total_minutes'] / $stats['timed_orders'], 1) : null;
        unset($stats['last_order_id'], $stats['total_minutes'], $stats['promotion']);

        return $stats;
    }

    private function quantitySuffix(mixed $quantity): string
    {
        return (int) $quantity > 1 ? ' ×'.(int) $quantity : '';
    }
}
