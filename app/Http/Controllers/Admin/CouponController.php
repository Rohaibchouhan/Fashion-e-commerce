<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Coupon;
use App\Models\Product;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CouponController extends Controller
{
    public function index()
    {
        $coupons = Coupon::withCount('usages')
            ->with(['products:id,name', 'categories:id,name'])
            ->latest()
            ->paginate(15);
        $products = Product::orderBy('name')->get(['id', 'name', 'sku']);
        $categories = Category::orderBy('name')->get(['id', 'name']);

        return view('admin.coupons.index', compact('coupons', 'products', 'categories'));
    }

    public function store(Request $request)
    {
        $validated = $this->validateCoupon($request);
        $validated['is_active'] = $request->has('is_active') ? $request->boolean('is_active') : true;

        $productIds = $validated['product_ids'] ?? [];
        $categoryIds = $validated['category_ids'] ?? [];
        unset($validated['product_ids'], $validated['category_ids']);

        $coupon = Coupon::create($validated);
        $coupon->products()->sync($productIds);
        $coupon->categories()->sync($categoryIds);

        return back()->with('success', "Coupon '{$validated['code']}' created successfully.");
    }

    public function edit(Coupon $coupon)
    {
        $coupon->loadCount('usages')->load(['products:id,name', 'categories:id,name']);
        $products = Product::orderBy('name')->get(['id', 'name', 'sku']);
        $categories = Category::orderBy('name')->get(['id', 'name']);

        return view('admin.coupons.edit', compact('coupon', 'products', 'categories'));
    }

    public function update(Request $request, Coupon $coupon)
    {
        $validated = $this->validateCoupon($request, $coupon);
        $validated['is_active'] = $request->boolean('is_active');

        $productIds = $validated['product_ids'] ?? [];
        $categoryIds = $validated['category_ids'] ?? [];
        unset($validated['product_ids'], $validated['category_ids'], $validated['used_count']);

        $coupon->update($validated);
        $coupon->products()->sync($productIds);
        $coupon->categories()->sync($categoryIds);

        return redirect()
            ->route('admin.coupons')
            ->with('success', "Coupon '{$coupon->code}' updated successfully.");
    }

    public function toggle(Coupon $coupon)
    {
        $coupon->update(['is_active' => !$coupon->is_active]);
        return back()->with('success', "Coupon status toggled.");
    }

    public function destroy(Coupon $coupon)
    {
        $coupon->delete();
        return back()->with('success', "Coupon removed.");
    }

    protected function validateCoupon(Request $request, ?Coupon $coupon = null): array
    {
        $request->merge([
            'code' => strtoupper(trim((string) $request->input('code', ''))),
        ]);

        $rules = [
            'code' => [
                'required',
                'string',
                'max:50',
                $coupon ? Rule::unique('coupons', 'code')->ignore($coupon->id) : Rule::unique('coupons', 'code'),
            ],
            'description' => 'required|string|max:255',
            'type' => 'required|in:percentage,fixed',
            'value' => [
                'required',
                'numeric',
                'min:0.01',
                ...($request->input('type') === 'percentage' ? ['max:100'] : []),
            ],
            'min_spend' => 'nullable|numeric|min:0',
            'max_discount' => 'nullable|numeric|min:0',
            'usage_limit_total' => 'nullable|integer|min:1',
            'usage_limit_per_customer' => 'required|integer|min:1',
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
            'is_active' => 'nullable|boolean',
            'product_ids' => 'nullable|array',
            'product_ids.*' => 'integer|exists:products,id',
            'category_ids' => 'nullable|array',
            'category_ids.*' => 'integer|exists:categories,id',
        ];

        $validated = $request->validate($rules, [
            'end_date.after_or_equal' => 'The expiry date must be on or after the start date.',
        ]);

        $tz = config('app.timezone', 'UTC');
        $validated['start_date'] = ! empty($validated['start_date'])
            ? Carbon::parse($validated['start_date'], $tz)->utc()
            : null;
        $validated['end_date'] = ! empty($validated['end_date'])
            ? Carbon::parse($validated['end_date'], $tz)->utc()
            : null;

        return $validated;
    }
}

