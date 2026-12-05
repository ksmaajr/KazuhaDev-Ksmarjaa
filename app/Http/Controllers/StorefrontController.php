<?php

namespace App\Http\Controllers;

use App\Models\FeatureGroup;
use App\Models\Game;
use App\Models\LicenseKey;
use App\Models\LicenseProduct;
use App\Models\PurchaseOrder;
use App\Models\Screenshot;
use App\Models\Setting;
use App\Models\Video;
use App\Services\PaypalService;
use App\Services\PurchaseService;
use App\Services\SumoPodService;
use App\Support\ListFilters;
use App\Support\LoaderStatus;
use App\Support\PaymentSettings;
use App\Support\PaypalSettings;
use App\Support\StorefrontPricing;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\View\View;

class StorefrontController extends Controller
{
    public function landing(Request $request): View
    {
        if (! $request->session()->has('checkout_secret')) {
            $request->session()->put('checkout_secret', Str::random(64));
        }
        $filters = ListFilters::read($request, ['game' => ['nullable', 'integer', 'exists:games,id']]);
        $query = LicenseProduct::where('is_active', true);
        ListFilters::search($query, $filters, ['name', 'description']);
        if ($filters['game'] ?? null) {
            $query->where(fn ($q) => $q->whereJsonContains('game_ids', (int) $filters['game'])->orWhereJsonContains('game_ids', (string) $filters['game']));
        }
        $query->ordered();
        $games = Game::all()->keyBy('id');
        $featureGame = $games->firstWhere('code', 'rules-of-survival') ?? $games->first();

        $galleryLayout = Setting::valueFor('landing_gallery_layout', 'masonry');
        if (! in_array($galleryLayout, ['masonry', 'banner', 'uniform'], true)) {
            $galleryLayout = 'masonry';
        }

        $logoUrl = Setting::valueFor('site_logo') ? route('settings.logo') : asset('images/brand/IMG_3671.PNG');

        $videos = collect();
        try {
            if (Schema::hasTable('videos')) {
                $videos = Video::active()->ordered()->get();
            }
        } catch (\Throwable) {
            $videos = collect();
        }

        $stats = $this->landingStats();

        $features = collect();
        $featuresEnabled = true;
        try {
            if (Schema::hasTable('feature_groups')) {
                $featuresEnabled = (bool) filter_var(Setting::valueFor('features_enabled', '1'), FILTER_VALIDATE_BOOLEAN);
                $features = FeatureGroup::active()->ordered()->with('highlights')->get();
            }
        } catch (\Throwable) {
            $features = collect();
        }

        return view('landing', ['products' => $query->paginate($filters['per_page'] ?? 8)->withQueryString(), 'games' => $games, 'featureGame' => $featureGame, 'whatsapp' => Setting::valueFor('whatsapp_number'), 'screenshots' => Screenshot::active()->ordered()->get(), 'galleryLayout' => $galleryLayout, 'logoUrl' => $logoUrl, 'videos' => $videos, 'stats' => $stats, 'usdRate' => StorefrontPricing::usdRate($request), 'pendingInvoices' => $this->pendingInvoices($request, 'purchase'), 'features' => $features, 'featuresEnabled' => $featuresEnabled, 'featuresEyebrow' => Setting::valueFor('features_eyebrow', 'Feature Overview'), 'featuresTitle' => Setting::valueFor('features_title', 'Explore ROS Features'), 'featuresIntro' => Setting::valueFor('features_intro', 'Explore player visuals, aim controls, weapon options, and a customizable in-game interface.')]);
    }

    public function terms(): View
    {
        $logoUrl = Setting::valueFor('site_logo') ? route('settings.logo') : asset('images/brand/IMG_3671.PNG');

        return view('terms', [
            'whatsapp' => Setting::valueFor('whatsapp_number'),
            'logoUrl' => $logoUrl,
        ]);
    }

    public function statusPage(Request $request): View
    {
        $logoUrl = Setting::valueFor('site_logo') ? route('settings.logo') : asset('images/brand/IMG_3671.PNG');

        return view('status', [
            'whatsapp' => Setting::valueFor('whatsapp_number'),
            'logoUrl' => $logoUrl,
            'status' => (new LoaderStatus)->summary(),
        ]);
    }

    public function refreshStatus(Request $request): RedirectResponse
    {
        (new LoaderStatus)->forget();

        return redirect()->route('status')->with('success', __('Status has been refreshed.'));
    }

    /**
     * Statistik landing: total member (key lisensi, abaikan revoked/soft-deleted)
     * dan total lisensi aktif (tidak revoked dan tidak expired).
     */
    private function landingStats(): array
    {
        $members = 0;
        $activeLicenses = 0;

        try {
            if (! Schema::hasTable('license_keys')) {
                return ['members' => 0, 'active_licenses' => 0];
            }

            $members = LicenseKey::whereNull('revoked_at')->count();

            $activeLicenses = LicenseKey::whereNull('revoked_at')
                ->where(fn ($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now()))
                ->count();
        } catch (\Throwable) {
            $members = 0;
            $activeLicenses = 0;
        }

        return ['members' => $members, 'active_licenses' => $activeLicenses];
    }

    public function index(Request $request): View
    {
        if (! $request->session()->has('checkout_secret')) {
            $request->session()->put('checkout_secret', Str::random(64));
        }
        $filters = ListFilters::read($request, ['game' => ['nullable', 'integer', 'exists:games,id']]);
        $query = LicenseProduct::where('is_active', true);
        if ($request->integer('product') > 0) {
            $query->whereKey($request->integer('product'));
        }
        ListFilters::search($query, $filters, ['name', 'description']);
        if ($filters['game'] ?? null) {
            $query->where(fn ($q) => $q->whereJsonContains('game_ids', (int) $filters['game'])->orWhereJsonContains('game_ids', (string) $filters['game']));
        }
        ListFilters::sort($query, $filters, 'name', 'price');

        return view('storefront', ['usdRate' => StorefrontPricing::usdRate($request), 'products' => $query->paginate($filters['per_page'] ?? 8)->withQueryString(), 'games' => Game::all()->keyBy('id'), 'renewal' => false, 'license' => null, 'pendingInvoices' => $this->pendingInvoices($request, 'purchase'), 'gatewayReady' => PaymentSettings::ready() || PaypalSettings::ready(), 'sumopodReady' => PaymentSettings::ready(), 'paypalReady' => PaypalSettings::ready(), 'gatewayMode' => PaymentSettings::mode()]);
    }

    public function renew(Request $request): View
    {
        $license = $request->attributes->get('member_license');
        $items = LicenseProduct::where('is_active', true)->orderBy('price')->get();
        $page = Paginator::resolveCurrentPage();
        $products = new LengthAwarePaginator($items->forPage($page, 8)->values(), $items->count(), 8, $page, ['path' => $request->url()]);

        return view('storefront', ['products' => $products, 'games' => Game::all()->keyBy('id'), 'renewal' => true, 'license' => $license, 'pendingInvoices' => $this->pendingInvoices($request, 'renewal'), 'gatewayReady' => PaymentSettings::ready() || PaypalSettings::ready(), 'sumopodReady' => PaymentSettings::ready(), 'paypalReady' => PaypalSettings::ready(), 'gatewayMode' => PaymentSettings::mode()]);
    }

    public function checkout(Request $request, PurchaseService $service): RedirectResponse
    {
        $productId = $request->validate(['product_id' => ['required', 'integer']])['product_id'];
        if ($pending = $this->pendingInvoices($request, 'purchase')->firstWhere('license_product_id', (int) $productId)) {
            return redirect()->route('checkout.receipt', ['order' => $pending->number]);
        }
        $data = $request->validate(['product_id' => ['required', 'integer', 'exists:license_products,id'], 'idempotency_key' => ['required', 'uuid'], 'member_name' => ['required', 'string', 'max:100'], 'customer_contact' => ['required', 'string', 'max:100'], 'customer_email' => ['nullable', 'email', 'max:255']]);
        if (! $request->session()->has('checkout_secret')) {
            $request->session()->put('checkout_secret', Str::random(64));
        }
        $usdRate = StorefrontPricing::usdRate($request);
        $member = LicenseKey::find($request->session()->get('member_license_id'));
        if ($member && ! $member->revoked_at) {
            $order = $service->order($member, (int) $data['product_id'], $data['idempotency_key'], $request->ip(), usdRate: $usdRate);
            if ($order->wasRecentlyCreated) {
                $order->update(['member_name' => $data['member_name'], 'customer_contact' => $data['customer_contact'], 'customer_email' => $data['customer_email'] ?? null]);
            }
        } else {
            $order = $service->guestOrder($data, (int) $data['product_id'], $data['idempotency_key'], hash('sha256', $request->session()->get('checkout_secret')), $request->ip(), $usdRate);
        }

        return redirect()->route('checkout.receipt', ['order' => $order->number]);
    }

    public function renewOrder(Request $request, PurchaseService $service): RedirectResponse
    {
        $productId = $request->validate(['product_id' => ['required', 'integer']])['product_id'];
        if ($pending = $this->pendingInvoices($request, 'renewal')->firstWhere('license_product_id', (int) $productId)) {
            return redirect()->route('checkout.receipt', ['order' => $pending->number]);
        }
        $data = $request->validate(['product_id' => ['required', 'integer', 'exists:license_products,id'], 'idempotency_key' => ['required', 'uuid']]);
        $order = $service->order($request->attributes->get('member_license'), (int) $data['product_id'], $data['idempotency_key'], $request->ip(), true);

        return redirect()->route('checkout.receipt', ['order' => $order->number]);
    }

    private function pendingInvoices(Request $request, string $purpose): Collection
    {
        $guest = $request->session()->get('checkout_secret');
        $member = LicenseKey::find($request->session()->get('member_license_id'));
        $member = $member && ! $member->revoked_at ? $member : null;
        if (! $guest && ! $member) {
            return collect();
        }

        return PurchaseOrder::where('status', 'pending')->where('purpose', $purpose)
            ->where(function ($query) use ($guest, $member, $purpose): void {
                if ($guest && $purpose === 'purchase') {
                    $query->where('guest_token_hash', hash('sha256', $guest));
                }
                if ($member) {
                    $query->orWhere('owner_license_id', $member->id);
                }
                if (! $member && $purpose !== 'purchase') {
                    $query->whereRaw('1 = 0');
                }
            })->orderByDesc('id')->get();
    }

    private function canAccessOrder(Request $request, PurchaseOrder $order): bool
    {
        $guest = $request->session()->get('checkout_secret');
        $ownGuest = $guest && $order->guest_token_hash && hash_equals($order->guest_token_hash, hash('sha256', $guest));
        $member = LicenseKey::find($request->session()->get('member_license_id'));
        $ownMember = $member && ! $member->revoked_at && $order->owner_license_id === $member->id;

        return $ownGuest || $ownMember || ($request->user() && $request->user()->role === 'admin');
    }

    private function authorizeOrder(Request $request, PurchaseOrder $order): void
    {
        abort_unless($this->canAccessOrder($request, $order), 404);
    }

    public function paymentReturn(Request $request): RedirectResponse
    {
        $number = $request->session()->get('payment_return_order');
        $order = is_string($number) ? PurchaseOrder::where('number', $number)->first() : null;
        if (! $order || ! $order->gateway_payment_id || ! $this->canAccessOrder($request, $order)) {
            $request->session()->forget('payment_return_order');

            return redirect()->route('home')->with('error', 'Detail pembayaran tidak tersedia di sesi ini. Buka kembali invoice asli atau hubungi admin.')->header('Cache-Control', 'private, no-store');
        }

        return redirect()->route('checkout.receipt', ['order' => $order->number])->header('Cache-Control', 'private, no-store');
    }

    public function receipt(Request $request, PurchaseOrder $order, PurchaseService $purchases): View
    {
        $this->authorizeOrder($request, $order);
        $purchases->expireUnpaid($order);
        $order = $order->fresh();

        $country = StorefrontPricing::country($request);
        $sumopodAllowed = StorefrontPricing::gatewayAllowed('sumopod', $country);
        $paypalAllowed = StorefrontPricing::gatewayAllowed('paypal', $country);
        $sumopodReady = $sumopodAllowed && $order->checkout_usd_rate === null && PaymentSettings::ready();
        $paypalReady = $paypalAllowed && PaypalSettings::ready();

        return view('checkout', [
            'order' => $order->load('issuedLicense'),
            'gatewayReady' => $sumopodReady || $paypalReady,
            'sumopodReady' => $sumopodReady,
            'paypalReady' => $paypalReady,
            'gatewayMode' => PaymentSettings::mode(),
            'gatewayLinkAllowed' => match (strtolower((string) $order->payment_provider)) {
                'paypal' => $paypalAllowed,
                'sumopod' => $sumopodAllowed,
                default => false,
            },
        ]);
    }

    public function payment(Request $request, PurchaseOrder $order, SumoPodService $service, PaypalService $paypal): RedirectResponse
    {
        $this->authorizeOrder($request, $order);
        app(PurchaseService::class)->expireUnpaid($order);
        $order = $order->fresh();
        abort_unless($order->status === 'pending', 410, 'This invoice has expired or is no longer active.');
        $data = $request->validate(['method' => ['required', 'in:QRIS,QRIS_INSTANT,paypal'], 'accept_terms' => ['accepted']], ['accept_terms.accepted' => 'Anda wajib menyetujui Syarat & Ketentuan sebelum melanjutkan pembayaran.']);
        $provider = $data['method'] === 'paypal' ? 'paypal' : 'sumopod';
        abort_unless(StorefrontPricing::gatewayAllowed($provider, StorefrontPricing::country($request)), 422, 'This payment method is unavailable in your region.');
        abort_if($order->checkout_usd_rate !== null && $data['method'] !== 'paypal', 422, 'USD invoices are payable with PayPal.');
        if ($data['method'] === 'paypal') {
            $invoice = $paypal->createOrder($order);
            if ($invoice->gateway_payment_url) {
                $request->session()->put('payment_return_order', $invoice->number);

                return redirect()->away($invoice->gateway_payment_url);
            }

            return redirect()->route('checkout.receipt', ['order' => $order->number]);
        }
        abort_unless(PaymentSettings::ready(), 422, PaymentSettings::unavailableReason());
        $invoice = $service->createLink($order, $data['method']);
        if ($invoice->gateway_payment_id) {
            $request->session()->put('payment_return_order', $invoice->number);
        }

        return redirect()->route('checkout.receipt', ['order' => $order->number]);
    }

    public function paypalReturn(Request $request, PurchaseOrder $order, PaypalService $paypal): RedirectResponse
    {
        $this->authorizeOrder($request, $order);
        $paypalOrderId = $request->query('token');
        abort_unless(is_string($paypalOrderId) && $paypalOrderId !== '', 400, 'Missing PayPal order token.');
        $order = $paypal->captureApproved($order, $paypalOrderId, $request->ip())->fresh();
        $request->session()->put('payment_return_order', $order->number);
        $redirect = redirect()->route('checkout.receipt', ['order' => $order->number]);
        if ($order->status !== 'paid' && $order->gateway_status === 'pending_review') {
            $redirect->with('info', 'PayPal sedang meninjau pembayaran. Invoice tetap belum dibayar sampai PayPal mengonfirmasi capture. Halaman akan diperbarui setelah konfirmasi.');
        }

        return $redirect->header('Cache-Control', 'private, no-store');
    }

    public function paypalCancel(Request $request, PurchaseOrder $order): RedirectResponse
    {
        $this->authorizeOrder($request, $order);

        return redirect()->route('checkout.receipt', ['order' => $order->number])->with('info', 'PayPal checkout was closed. Your invoice remains unpaid until it expires or is cancelled.');
    }

    public function linkDiscord(Request $request, PurchaseOrder $order): RedirectResponse
    {
        $this->authorizeOrder($request, $order);
        $checkout = $request->session()->get('checkout_secret');
        $issued = $order->issuedLicense;
        abort_unless(is_string($checkout) && $order->guest_token_hash
            && hash_equals($order->guest_token_hash, hash('sha256', $checkout))
            && $order->purpose === 'purchase' && $order->status === 'paid' && $issued && ! $issued->revoked_at, 404);

        $request->session()->regenerate(true);
        $request->session()->put('member_license_id', $issued->id);

        return redirect()->route('discord.account.member')->header('Cache-Control', 'private, no-store');
    }

    public function cancel(Request $request, PurchaseOrder $order, PurchaseService $service): RedirectResponse
    {
        $this->authorizeOrder($request, $order);
        $service->cancel($order, null, $request->ip());

        return redirect()->route('checkout.receipt', ['order' => $order->number]);
    }

    public function status(Request $request, PurchaseOrder $order): JsonResponse
    {
        $this->authorizeOrder($request, $order);
        app(PurchaseService::class)->expireUnpaid($order);
        $order = $order->fresh();

        if ($order->status === 'pending' && $order->gateway_status === 'pending_review' && $order->payment_provider === 'PayPal') {
            rescue(fn () => app(PaypalService::class)->refreshPendingReview($order, $request->ip()));
            $order->refresh();
        }

        return response()->json(['status' => $order->status, 'gateway_status' => $order->gateway_status, 'updated' => $order->updated_at->toIso8601String()])->header('Cache-Control', 'private, no-store');
    }
}
