<?php

namespace App\Services\Pharmacy;

use App\Models\Product;
use App\Models\Unit;
use App\Models\UnitConversion;
use Illuminate\Validation\ValidationException;

/**
 * Konversi satuan farmasi (mis. Box -> Strip -> Tablet, Botol -> mL).
 * Mendukung konversi langsung, terbalik, dan rantai beberapa langkah;
 * konversi spesifik produk diprioritaskan atas konversi global.
 */
class PharmacyUnitConverter
{
    /**
     * @return array{quantity: string, base_unit_id: int|null, path: array<int, int>}
     */
    public function toBase(Product $product, mixed $quantity, ?int $fromUnitId = null): array
    {
        $qty = Decimal::qty($quantity);
        if (Decimal::cmp($qty, 0) <= 0) {
            throw ValidationException::withMessages(['quantity' => 'Kuantitas harus lebih dari 0.']);
        }

        $baseUnitId = $product->unit_id ? (int) $product->unit_id : null;
        if ($fromUnitId === null || $baseUnitId === null || (int) $fromUnitId === $baseUnitId) {
            return ['quantity' => $qty, 'base_unit_id' => $baseUnitId, 'path' => []];
        }

        $conversions = UnitConversion::query()
            ->where(function ($q) use ($product) {
                $q->whereNull('product_id')->orWhere('product_id', $product->id);
            })
            ->get();

        $graph = [];
        foreach ($conversions as $conv) {
            $rate = Decimal::norm($conv->conversion_rate, 8);
            if (Decimal::cmp($rate, 0) <= 0) {
                continue;
            }
            $from = (int) $conv->from_unit_id;
            $to = (int) $conv->to_unit_id;
            $productSpecific = $conv->product_id !== null;
            $edgeForward = ['to' => $to, 'rate' => $rate, 'specific' => $productSpecific];
            $edgeReverse = ['to' => $from, 'rate' => Decimal::div(1, $rate, 8), 'specific' => $productSpecific];

            // Konversi spesifik produk menimpa konversi global untuk pasangan yang sama.
            $this->addEdge($graph, $from, $edgeForward);
            $this->addEdge($graph, $to, $edgeReverse);
        }

        // BFS mencari jalur terpendek; utamakan edge spesifik produk.
        $queue = [[(int) $fromUnitId, Decimal::norm(1, 8), []]];
        $visited = [(int) $fromUnitId => true];
        while ($queue) {
            [$node, $factor, $path] = array_shift($queue);
            foreach ($graph[$node] ?? [] as $edge) {
                $next = $edge['to'];
                if (isset($visited[$next])) {
                    continue;
                }
                $nextFactor = Decimal::mul($factor, $edge['rate'], 8);
                $nextPath = [...$path, $next];
                if ($next === $baseUnitId) {
                    $baseQty = Decimal::qty(Decimal::mul($qty, $nextFactor, 8));

                    return ['quantity' => $baseQty, 'base_unit_id' => $baseUnitId, 'path' => $nextPath];
                }
                $visited[$next] = true;
                $queue[] = [$next, $nextFactor, $nextPath];
            }
        }

        throw ValidationException::withMessages([
            'unit_id' => 'Faktor konversi satuan ke satuan dasar produk tidak ditemukan.',
        ]);
    }

    public function convert(Product $product, mixed $quantity, int $fromUnitId, int $toUnitId): string
    {
        $from = $this->toBase($product, $quantity, $fromUnitId);
        // Cari faktor dari base ke to melalui konversi yang sama (reverse path).
        $to = $this->toBase($product, 1, $toUnitId);
        if ($to['base_unit_id'] === null) {
            return Decimal::qty($from['quantity']);
        }
        // toBase(1 toUnit) = faktor unit -> base. Maka base -> to = 1 / faktor.
        return Decimal::qty(Decimal::div($from['quantity'], $to['quantity'], 6));
    }

    private function addEdge(array &$graph, int $from, array $edge): void
    {
        $existingKey = null;
        foreach ($graph[$from] ?? [] as $i => $existing) {
            if ($existing['to'] === $edge['to']) {
                $existingKey = $i;
                break;
            }
        }
        if ($existingKey === null) {
            $graph[$from][] = $edge;

            return;
        }
        if (! $graph[$from][$existingKey]['specific'] || $edge['specific']) {
            $graph[$from][$existingKey] = $edge;
        }
    }
}
