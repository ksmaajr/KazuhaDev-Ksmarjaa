<?php

namespace App\Http\Controllers;

use App\Models\Coupon;
use App\Models\LicenseProduct;
use App\Services\PricingService;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CouponController extends Controller
{
    public function index(Request $request): View
    {
        $query = Coupon::query();
        if ($request->filled('q')) {
            $query->where(fn ($q) => $q->where('code', 'like', '%'.trim($request->input('q')).'%'));
        }
        $coupons = $query->orderByDesc('id')->paginate($request->integer('per_page', 10))->withQueryString();

        return view('coupons', ['coupons' => $coupons, 'products' => LicenseProduct::orderBy('name')->get()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request, null);
        $coupon = Coupon::create($data);

        return redirect()->route('coupons.index')->with('success', 'Kupon '.$coupon->code.' dibuat.');
    }

    public function update(Request $request, Coupon $coupon): RedirectResponse
    {
        $data = $this->validated($request, $coupon);
        $coupon->update($data);

        return redirect()->route('coupons.index')->with('success', 'Kupon '.$coupon->code.' diperbarui.');
    }

    public function toggle(Coupon $coupon): RedirectResponse
    {
        $coupon->forceFill(['is_active' => ! $coupon->is_active])->save();

        return redirect()->route('coupons.index')->with('success', 'Status kupon '.$coupon->code.' diubah.');
    }

    /**
     * Archive a coupon. Referenced coupons are never hard-deleted.
     */
    public function destroy(Coupon $coupon): RedirectResponse
    {
        $used = $coupon->redemptions()->where('status', '!=', 'released')->exists();
        if (! $used) {
            $coupon->delete();
            $message = 'Kupon '.$coupon->code.' dihapus.';
        } else {
            $coupon->forceFill(['is_active' => false])->save();
            $message = 'Kupon '.$coupon->code.' telah dipakai; dinonaktifkan alih-alih dihapus.';
        }

        return redirect()->route('coupons.index')->with('success', $message);
    }

    public function generate(PricingService $pricing): \Illuminate\Http\JsonResponse
    {
        do {
            $code = $pricing->generateCode(10);
        } while (Coupon::where('code', $code)->exists());

        return response()->json(['code' => $code]);
    }

    private function validated(Request $request, ?Coupon $current): array
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:40', Rule::unique('coupons', 'code')->ignore($current?->id)],
            'type' => ['required', 'in:percent,fixed'],
            'value_percent' => ['required_if:type,percent', 'nullable', 'integer', 'between:1,99'],
            'value_idr' => ['required_if:type,fixed', 'nullable', 'integer', 'min:1'],
            'value_usd' => ['nullable', 'integer', 'min:1'],
            'applies_to' => ['required', 'in:all,product'],
            'product_ids' => ['required_if:applies_to,product', 'nullable', 'array'],
            'product_ids.*' => ['required', 'integer', 'distinct', 'exists:license_products,id'],
            'available_for' => ['required', 'in:purchase,renewal,both'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date'],
            'max_uses_total' => ['nullable', 'integer', 'min:1'],
            'min_purchase_idr' => ['nullable', 'integer', 'min:0'],
            'min_purchase_usd' => ['nullable', 'integer', 'min:0'],
            'max_discount_idr' => ['nullable', 'integer', 'min:0'],
            'max_discount_usd' => ['nullable', 'integer', 'min:0'],
            'stackable_with_product_discount' => ['nullable', 'boolean'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        if ($data['type'] === 'fixed' && empty($data['value_idr']) && empty($data['value_usd'])) {
            \Illuminate\Validation\ValidationException::withMessages(['value_idr' => 'Salah satu nilai kupon (IDR/USD) wajib diisi.']);
        }

        $tz = 'Asia/Jakarta';
        foreach (['starts_at', 'ends_at'] as $key) {
            if (! empty($data[$key])) {
                $data[$key] = CarbonImmutable::parse($data[$key], $tz)->utc()->format('Y-m-d H:i:s');
            }
        }
        $data['stackable_with_product_discount'] = ! empty($data['stackable_with_product_discount']);
        $data['is_active'] = ! array_key_exists('is_active', $data) || (bool) $data['is_active'];
        $data['code'] = app(PricingService::class)->normalizeCode($data['code']);

        return $data;
    }
}
