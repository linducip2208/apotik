<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Api\V1\Concerns\ShopApi;
use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Scopes\OutletScope;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PharmacyMedicineController extends Controller
{
    use ShopApi;

    public function index(Request $request): JsonResponse
    {
        if ($deny = $this->denyGroup($request, 'farmasi')) {
            return $deny;
        }
        $request->validate([
            'search' => 'nullable|string|max:100',
            'prescription_class' => 'nullable|string|max:40',
            'requires_prescription' => 'nullable|boolean',
            'batch_tracked' => 'nullable|boolean',
            'outlet_id' => 'nullable|integer|exists:outlets,id',
            'per_page' => 'nullable|integer|min:1|max:100',
        ]);

        $query = Product::with(['category', 'unit', 'sellingUnit', 'purchaseUnit'])
            ->where('active', true);

        if ($request->filled('outlet_id')) {
            $oid = (int) $request->outlet_id;
            if (! in_array($oid, $this->outletIds($request), true)) {
                return response()->json(['message' => 'Akses ditolak untuk outlet ini.'], 403);
            }
            $query->where('outlet_id', $oid);
        }
        if ($request->filled('search')) {
            $s = substr((string) $request->search, 0, 100);
            $query->where(function ($q) use ($s) {
                $q->where('name', 'like', "%{$s}%")
                    ->orWhere('generic_name', 'like', "%{$s}%")
                    ->orWhere('active_ingredients', 'like', "%{$s}%")
                    ->orWhere('sku', 'like', "%{$s}%")
                    ->orWhere('barcode', $s);
            });
        }
        foreach (['prescription_class', 'requires_prescription', 'batch_tracked'] as $field) {
            if ($request->filled($field)) {
                $query->where($field, $request->input($field));
            }
        }

        return $this->envelope($query->orderBy('name')->paginate($this->perPage($request)));
    }

    public function show(Request $request, Product $product): JsonResponse
    {
        if ($deny = $this->denyGroup($request, 'farmasi')) {
            return $deny;
        }
        if (! $this->canAccessProduct($request, $product)) {
            return response()->json(['message' => 'Akses ditolak untuk produk outlet ini.'], 403);
        }
        $product->load(['category', 'unit', 'sellingUnit', 'purchaseUnit', 'batches' => function ($q) {
            $q->sellable()->orderBy('expiry_date');
        }]);

        return response()->json(['data' => $product]);
    }

    public function store(Request $request): JsonResponse
    {
        if ($deny = $this->denyGroup($request, 'farmasi', 'create')) {
            return $deny;
        }
        $data = $request->validate($this->rules());
        if (isset($data['outlet_id']) && $data['outlet_id'] !== null
            && ! in_array((int) $data['outlet_id'], $this->outletIds($request), true)) {
            return response()->json(['message' => 'Anda tidak memiliki akses ke outlet ini.'], 403);
        }
        $data = $this->normalizePharmacyFields($data);
        $product = Product::create($data + ['active' => $data['active'] ?? true]);
        $product->load(['category', 'unit', 'sellingUnit', 'purchaseUnit']);

        return response()->json(['data' => $product], 201);
    }

    public function update(Request $request, Product $product): JsonResponse
    {
        if ($deny = $this->denyGroup($request, 'farmasi', 'edit')) {
            return $deny;
        }
        if (! $this->canAccessProduct($request, $product)) {
            return response()->json(['message' => 'Akses ditolak untuk produk outlet ini.'], 403);
        }
        $data = $request->validate($this->rules($product->id));
        if (isset($data['outlet_id']) && $data['outlet_id'] !== null
            && ! in_array((int) $data['outlet_id'], $this->outletIds($request), true)) {
            return response()->json(['message' => 'Anda tidak memiliki akses ke outlet ini.'], 403);
        }
        $data = $this->normalizePharmacyFields($data, $product);
        $product->update($data);
        $product->load(['category', 'unit', 'sellingUnit', 'purchaseUnit']);

        return response()->json(['data' => $product->fresh()]);
    }

    private function canAccessProduct(Request $request, Product $product): bool
    {
        if ($product->outlet_id === null) {
            return true;
        }
        if ($request->user()->hasPermission('*')) {
            return true;
        }

        return in_array((int) $product->outlet_id, $this->outletIds($request), true);
    }

    private function normalizePharmacyFields(array $data, ?Product $existing = null): array
    {
        $class = $data['prescription_class'] ?? $existing?->prescription_class ?? 'bebas';
        $data['prescription_class'] = $class;
        $autoRx = in_array($class, Product::PRESCRIPTION_REQUIRED_CLASSES, true);
        $data['requires_prescription'] = $autoRx || (bool) ($data['requires_prescription'] ?? $existing?->requires_prescription ?? false);
        if (! array_key_exists('batch_tracked', $data)) {
            $data['batch_tracked'] = $existing?->batch_tracked ?? true;
        }

        return $data;
    }

    private function rules(?int $ignoreId = null): array
    {
        $classes = array_keys(Product::PRESCRIPTION_CLASSES);

        return [
            'name' => 'required|string|max:255',
            'slug' => ['nullable', 'string', 'max:255', Rule::unique('products', 'slug')->ignore($ignoreId)],
            'description' => 'nullable|string',
            'category_id' => 'nullable|integer|exists:categories,id',
            'brand_id' => 'nullable|integer|exists:brands,id',
            'unit_id' => 'nullable|integer|exists:units,id',
            'purchase_unit_id' => 'nullable|integer|exists:units,id',
            'selling_unit_id' => 'nullable|integer|exists:units,id',
            'outlet_id' => 'nullable|integer|exists:outlets,id',
            'sku' => ['nullable', 'string', 'max:100', Rule::unique('products', 'sku')->ignore($ignoreId)],
            'barcode' => ['nullable', 'string', 'max:100', Rule::unique('products', 'barcode')->ignore($ignoreId)],
            'generic_name' => 'nullable|string|max:255',
            'active_ingredients' => 'nullable|string',
            'strength' => 'nullable|string|max:100',
            'dosage_form' => 'nullable|string|max:100',
            'manufacturer' => 'nullable|string|max:255',
            'registration_number' => 'nullable|string|max:100',
            'storage_instructions' => 'nullable|string',
            'prescription_class' => ['nullable', 'string', Rule::in($classes)],
            'requires_prescription' => 'nullable|boolean',
            'batch_tracked' => 'nullable|boolean',
            'cost_price' => 'nullable|numeric|min:0|max:100000000000',
            'selling_price' => 'nullable|numeric|min:0|max:100000000000',
            'tax_rate' => 'nullable|numeric|min:0|max:100',
            'taxable' => 'nullable|boolean',
            'min_stock' => 'nullable|integer|min:0',
            'max_stock' => 'nullable|integer|min:0',
            'current_stock' => 'nullable|integer|min:0',
            'active' => 'nullable|boolean',
        ];
    }
}
