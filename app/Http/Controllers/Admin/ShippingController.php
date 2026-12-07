<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Shipment;
use App\Models\ShippingMethod;
use App\Models\ShippingZone;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ShippingController extends Controller
{
    public function index()
    {
        $zones = ShippingZone::with('methods')->orderBy('name')->get();
        $methods = ShippingMethod::with('zone')->orderBy('cost')->get();
        $shipments = Shipment::with('order.customer')->latest()->paginate(15);

        return view('admin.shipping.index', compact('zones', 'methods', 'shipments'));
    }

    public function storeZone(Request $request)
    {
        $validated = $this->validateZone($request);
        ShippingZone::create($validated);

        return back()->with('success', "Shipping zone '{$validated['name']}' created.");
    }

    public function updateZone(Request $request, ShippingZone $zone)
    {
        $validated = $this->validateZone($request, $zone);
        $zone->update($validated);

        return back()->with('success', "Shipping zone '{$zone->name}' updated.");
    }

    public function destroyZone(ShippingZone $zone)
    {
        if ($zone->methods()->exists()) {
            $zone->update(['is_active' => false]);
            return back()->with('warning', "Shipping zone '{$zone->name}' has assigned shipping methods and was deactivated instead of deleted.");
        }

        $name = $zone->name;
        $zone->delete();

        return back()->with('success', "Shipping zone '{$name}' deleted.");
    }

    protected function validateZone(Request $request, ?ShippingZone $zone = null): array
    {
        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:100',
                $zone ? Rule::unique('shipping_zones', 'name')->ignore($zone->id) : Rule::unique('shipping_zones', 'name'),
            ],
            'countries_input' => 'nullable|string|max:500',
            'states_input' => 'nullable|string|max:500',
            'is_active' => 'nullable|boolean',
        ]);

        $countries = ShippingZone::normalizeRegionList($validated['countries_input'] ?? '');
        $states = ShippingZone::normalizeRegionList($validated['states_input'] ?? '');
        $isActive = $request->has('is_active') ? $request->boolean('is_active') : ($zone ? false : true);

        if ($isActive) {
            $conflicting = ShippingZone::where('is_active', true)
                ->when($zone !== null, fn ($q) => $q->where('id', '!=', $zone->id))
                ->get()
                ->first(function (ShippingZone $existing) use ($countries, $states) {
                    return ShippingZone::normalizeRegionList($existing->countries ?? []) === $countries
                        && ShippingZone::normalizeRegionList($existing->states ?? []) === $states;
                });

            if ($conflicting) {
                throw ValidationException::withMessages([
                    'countries_input' => ["An active shipping zone ('{$conflicting->name}') already defines the exact same country/state rule."],
                ]);
            }
        }

        return [
            'name' => trim($validated['name']),
            'countries' => $countries,
            'states' => $states,
            'is_active' => $isActive,
        ];
    }

    public function storeMethod(Request $request)
    {
        $request->merge([
            'code' => strtolower(trim((string) $request->input('code', ''))),
        ]);

        $validated = $request->validate([
            'zone_id' => 'nullable|exists:shipping_zones,id',
            'code' => 'required|string|max:50|alpha_dash|unique:shipping_methods,code',
            'name' => 'required|string|max:100',
            'description' => 'nullable|string|max:255',
            'cost' => 'required|numeric|min:0',
            'min_order_free' => 'nullable|numeric|min:0',
            'estimated_days_min' => 'required|integer|min:1',
            'estimated_days_max' => 'required|integer|min:1|gte:estimated_days_min',
            'is_active' => 'nullable|boolean',
        ], [
            'estimated_days_max.gte' => 'Maximum estimated days must be greater than or equal to minimum estimated days.',
        ]);

        $validated['is_active'] = $request->has('is_active') ? $request->boolean('is_active') : true;
        ShippingMethod::create($validated);

        return back()->with('success', "Shipping method '{$validated['name']}' created.");
    }

    public function updateMethod(Request $request, ShippingMethod $method)
    {
        $validated = $request->validate([
            'zone_id' => 'nullable|exists:shipping_zones,id',
            'name' => 'sometimes|required|string|max:100',
            'description' => 'nullable|string|max:255',
            'cost' => 'required|numeric|min:0',
            'min_order_free' => 'nullable|numeric|min:0',
            'estimated_days_min' => 'required|integer|min:1',
            'estimated_days_max' => 'required|integer|min:1|gte:estimated_days_min',
            'is_active' => 'nullable|boolean',
        ], [
            'estimated_days_max.gte' => 'Maximum estimated days must be greater than or equal to minimum estimated days.',
        ]);

        $validated['is_active'] = $request->boolean('is_active');
        $method->update($validated);

        return back()->with('success', "Shipping method '{$method->name}' updated.");
    }

    public function destroyMethod(ShippingMethod $method)
    {
        $hasOrders = Order::where('shipping_method', $method->code)
            ->orWhere('shipping_method', $method->name)
            ->exists();

        if ($hasOrders) {
            $method->update(['is_active' => false]);
            return back()->with('warning', "Shipping method '{$method->name}' is referenced by existing orders and was deactivated instead of deleted to preserve order history.");
        }

        $name = $method->name;
        $method->delete();

        return back()->with('success', "Shipping method '{$name}' deleted.");
    }
}

