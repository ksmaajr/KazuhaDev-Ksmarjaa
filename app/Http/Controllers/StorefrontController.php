<?php

namespace App\Http\Controllers;

use App\Models\Game;
use App\Models\LicenseKey;
use App\Models\LicenseProduct;
use App\Models\PurchaseOrder;
use App\Models\Screenshot;
use App\Models\Setting;
use App\Models\Video;
use App\Services\PurchaseService;
use App\Services\SumoPodService;
use App\Support\ListFilters;
use App\Support\PaymentSettings;
use App\Support\PaypalSettings;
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
        ListFilters::sort($query, $filters, 'name', 'price');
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

        return view('landing', ['products' => $query->paginate($filters['per_page'] ?? 8)->withQueryString(), 'games' => $games, 'featureGame' => $featureGame, 'whatsapp' => Setting::valueFor('whatsapp_number'), 'screenshots' => Screenshot::active()->ordered()->get(), 'galleryLayout' => $galleryLayout, 'logoUrl' => $logoUrl, 'videos' => $videos, 'pendingInvoices' => $this->pendingInvoices($request, 'purchase')]);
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

        return view('storefront', ['products' => $query->paginate($filters['per_page'] ?? 8)->withQueryString(), 'games' => Game::all()->keyBy('id'), 'renewal' => false, 'license' => null, 'pendingInvoices' => $this->pendingInvoices($request, 'purchase'), 'gatewayReady' => PaymentSettings::ready() || PaypalSettings::ready(), 'sumopodReady' => PaymentSettings::ready(), 'paypalReady' => PaypalSettings::ready(), 'gatewayMode' => PaymentSettings::mode()]);
    }

    public function renew(Request $request): View
    {
        $license = $request->attributes->get('member_license');
        $items = LicenseProduct::where('is_active', true)->orderBy('price')->get();
        $page = Paginator::resolveCurrentPage();
        $products = new LengthAwarePaginator($items->forPage($page, 8)->values(), $items->count(), 8, $page, ['path' => $request->url()]);

        return view('storefront', ['product