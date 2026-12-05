<?php

use App\Http\Controllers\AdminUserController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DiscordAccountController;
use App\Http\Controllers\DiscordJoinController;
use App\Http\Controllers\DiscordPublicationController;
use App\Http\Controllers\DiscordSettingsController;
use App\Http\Controllers\DiscordSupportController;
use App\Http\Controllers\FinanceController;
use App\Http\Controllers\GameController;
use App\Http\Controllers\LicenseController;
use App\Http\Controllers\MemberController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PaymentSettingsController;
use App\Http\Controllers\PurchaseController;
use App\Http\Controllers\RecordDetailsController;
use App\Http\Controllers\ScreenshotController;
use App\Http\Controllers\SettingController;
use App\Http\Controllers\ShortlinkAdminController;
use App\Http\Controllers\ShortlinkController;
use App\Http\Controllers\StorefrontController;
use App\Http\Controllers\ToolUpdateController;
use App\Http\Controllers\VideoController;
use App\Http\Controllers\FeatureGroupController;
use App\Http\Middleware\AuthenticateMember;
use App\Http\Middleware\EnsureAdmin;
use Illuminate\Support\Facades\Route;

Route::get('/lang/{lang}', function (string $lang) {
    $lang = in_array($lang, ['id', 'en'], true) ? $lang : 'en';
    session()->put('locale', $lang);
    app()->setLocale($lang);

    $home = route('home');
    $candidate = (string) request()->input('return', request()->headers->get('referer', ''));

    if ($candidate === '') {
        return redirect($home);
    }

    $parsed = parse_url($candidate);
    if ($parsed === false) {
        return redirect($home);
    }

    if (isset($parsed['scheme']) || isset($parsed['host'])) {
        if ((isset($parsed['host']) && $parsed['host'] !== request()->getHost())) {
            return redirect($home);
        }
    }

    $path = $parsed['path'] ?? '';
    $query = isset($parsed['query']) ? '?'.$parsed['query'] : '';

    if ($path === '') {
        return redirect($home);
    }

    if (preg_match('#\.(?:png|jpe?g|webp|gif|svg|ico|css|js|woff2?|ttf|mp4|webm|pdf|zip)$#i', $path)
        || preg_match('#^/screenshots/[^/]+/image$#i', $path)
        || preg_match('#^/game-artwork/#i', $path)
        || preg_match('#^/(?:free-access|shortlink)/download#i', $path)
        || preg_match('#^/lang/(?:id|en)(?:/|\?|$)#i', $path)) {
        return redirect($home);
    }

    return redirect($path.$query);
})->whereIn('lang', ['id', 'en'])->name('lang.switch');

Route::get('/game-artwork/{game}/{kind}', [GameController::class, 'artwork'])->where('kind', 'banner|logo')->name('games.artwork');
Route::get('/screenshots/{screenshot}/image', [ScreenshotController::class, 'image'])->name('screenshots.image');
Route::get('/videos/{video}/file', [VideoController::class, 'file'])->name('videos.file');
Route::prefix('free-access')->name('shortlink.')->group(function (): void {
    Route::get('/', [ShortlinkController::class, 'show'])->name('free');
    Route::post('/start', [ShortlinkController::class, 'start'])->middleware('throttle:12,1,shortlink-start')->block(15, 10)->name('start');
    Route::get('/callback', [ShortlinkController::class, 'callback'])->middleware('throttle:30,1,shortlink-checkpoint')->name('callback');
    Route::post('/discord', [ShortlinkController::class, 'authorizeDiscord'])->middleware('throttle:8,1,shortlink-discord-authorize')->block(40, 10)->name('discord.authorize');
    Route::get('/discord/callback', [ShortlinkController::class, 'discordCallback'])->middleware('throttle:12,1,shortlink-discord-callback')->block(40, 10)->name('discord.callback');
    Route::post('/download', [ShortlinkController::class, 'download'])->middleware('throttle:12,1,shortlink-download')->name('download');
});
Route::get('/', [StorefrontController::class, 'landing'])->name('home');
Route::get('/terms', [StorefrontController::class, 'terms'])->name('terms');
Route::get('/status', [StorefrontController::class, 'statusPage'])->name('status');
Route::post('/status/refresh', [StorefrontController::class, 'refreshStatus'])->middleware('throttle:6,1')->name('status.refresh');
Route::get('/shop', [StorefrontController::class, 'index'])->name('shop');
Route::post('/checkout', [StorefrontController::class, 'checkout'])->middleware('throttle:10,1')->name('checkout.store');
Route::get('/payment/success', [StorefrontController::class, 'paymentReturn'])->middleware('throttle:60,1')->name('payment.success');
Route::get('/payment/cancel', [StorefrontController::class, 'paymentReturn'])->middleware('throttle:60,1')->name('payment.cancel');
Route::get('/payments/paypal/return/{order:number}', [StorefrontController::class, 'paypalReturn'])->middleware('throttle:30,1')->name('payments.paypal.return');
Route::get('/payments/paypal/cancel/{order:number}', [StorefrontController::class, 'paypalCancel'])->middleware('throttle:30,1')->name('payments.paypal.cancel');
Route::get('/checkout/{order:number}', [StorefrontController::class, 'receipt'])->name('checkout.receipt');
Route::get('/checkout/{order:number}/status', [StorefrontController::class, 'status'])->middleware('throttle:60,1')->name('checkout.status');
Route::post('/checkout/{order:number}/payment', [StorefrontController::class, 'payment'])->middleware('throttle:10,1')->name('checkout.payment');
Route::post('/checkout/{order:number}/discord', [StorefrontController::class, 'linkDiscord'])->middleware('throttle:10,1')->name('checkout.discord');
Route::post('/checkout/{order:number}/cancel', [StorefrontController::class, 'cancel'])->middleware('throttle:10,1')->name('checkout.cancel');
Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthController::class, 'create'])->name('login');
    Route::post('/login', [AuthController::class, 'store'])->middleware('throttle:admin-login')->name('login.store');
});
Route::middleware(['auth', EnsureAdmin::class])->group(function (): void {
    Route::prefix('shortlink')->name('shortlink.')->group(function (): void {
        Route::get('/', [ShortlinkAdminController::class, 'overview'])->name('overview');
        Route::get('/keys', [ShortlinkAdminController::class, 'keys'])->name('keys');
        Route::get('/keys/{ticket}', [ShortlinkAdminController::class, 'detail'])->name('ticket');
        Route::post('/keys/{ticket}/revoke', [ShortlinkAdminController::class, 'revoke'])->name('revoke');
        Route::patch('/keys/{ticket}/expiry', [ShortlinkAdminController::class, 'expiry'])->name('expiry');
        Route::get('/settings', [ShortlinkAdminController::class, 'settings'])->name('settings');
        Route::patch('/settings', [ShortlinkAdminController::class, 'save'])->name('save');
        Route::get('/packages', [\App\Http\Controllers\ShortlinkPackageAdminController::class, 'index'])->name('packages');
        Route::post('/packages', [\App\Http\Controllers\ShortlinkPackageAdminController::class, 'store'])->name('packages.store');
        Route::put('/packages/{package}', [\App\Http\Controllers\ShortlinkPackageAdminController::class, 'update'])->name('packages.update');
        Route::post('/packages/{package}/toggle', [\App\Http\Controllers\ShortlinkPackageAdminController::class, 'toggle'])->name('packages.toggle');
        Route::delete('/packages/{package}', [\App\Http\Controllers\ShortlinkPackageAdminController::class, 'destroy'])->name('packages.destroy');
    });
    Route::get('/discord/account', [DiscordAccountController::class, 'show'])->name('discord.account.admin');
    Route::post('/discord/account', [DiscordAccountController::class, 'authorizeLink'])->middleware('throttle:8,1')->name('discord.account.admin.authorize');
    Route::get('/discord/account/callback', [DiscordAccountController::class, 'callback'])->middleware('throttle:12,1')->name('discord.account.admin.callback');
    Route::delete('/discord/account', [DiscordAccountController::class, 'unlink'])->name('discord.account.admin.unlink');
    Route::get('/discord-join-applications', [DiscordJoinController::class, 'index'])->name('discord.join.index');
    Route::put('/discord-join-applications/{application}', [DiscordJoinController::class, 'update'])->whereNumber('application')->name('discord.join.update');
    Route::get('/discord-publications', [DiscordPublicationController::class, 'create'])->name('discord.publications.create');
    Route::post('/discord-publications', [DiscordPublicationController::class, 'store'])->middleware('throttle:4,1')->name('discord.publications.store');
    Route::get('/discord-settings', [DiscordSettingsController::class, 'edit'])->name('discord.settings');
    Route::put('/discord-settings', [DiscordSettingsController::class, 'update'])->name('discord.settings.update');
    Route::post('/discord-settings/test', [DiscordSettingsController::class, 'test'])->middleware('throttle:4,1')->name('discord.settings.test');
    Route::post('/discord-settings/commands', [DiscordSettingsController::class, 'commands'])->middleware('throttle:4,1')->name('discord.settings.commands');
    Route::get('/payment-settings', [PaymentSettingsController::class, 'edit'])->name('payments.settings');
    Route::put('/payment-settings', [PaymentSettingsController::class, 'update'])->defaults('gateway', 'sumopod')->name('payments.settings.update');
    Route::put('/payment-settings/environment', [PaymentSettingsController::class, 'updateMode'])->name('payments.settings.mode');
    Route::get('/payment-settings/{gateway}', [PaymentSettingsController::class, 'configure'])->where('gateway', '[a-z0-9_-]+')->name('payments.gateway.configure');
    Route::put('/payment-settings/{gateway}', [PaymentSettingsController::class, 'update'])->where('gateway', '[a-z0-9_-]+')->name('payments.gateway.update');
    Route::post('/payment-settings/paypal/test', [PaymentSettingsController::class, 'testPaypal'])->middleware('throttle:6,1')->name('payments.paypal.test');
    Route::get('/finance', [FinanceController::class, 'index'])->name('finance.index');
    Route::get('/finance/export', [FinanceController::class, 'export'])->middleware('throttle:10,1')->name('finance.export');
    Route::post('/finance', [FinanceController::class, 'store'])->name('finance.store');
    Route::post('/finance/{transaction}/void', [FinanceController::class, 'void'])->name('finance.void');
    Route::get('/products', [PurchaseController::class, 'products'])->name('products.index');
    Route::get('/records/{kind}/{id}', [RecordDetailsController::class, 'admin'])->whereNumber('id')->name('records.show');
    Route::get('/orders', [PurchaseController::class, 'index'])->name('orders.index');
    Route::post('/products', [PurchaseController::class, 'product'])->name('products.store');
    Route::put('/products/{product}', [PurchaseController::class, 'updateProduct'])->name('products.update');
    Route::post('/products/{product}/toggle', [PurchaseController::class, 'toggle'])->name('products.toggle');
    Route::get('/screenshots', [ScreenshotController::class, 'index'])->name('screenshots.index');
    Route::post('/screenshots', [ScreenshotController::class, 'store'])->middleware('throttle:12,1')->name('screenshots.store');
    Route::put('/screenshots/layout', [ScreenshotController::class, 'saveLayout'])->middleware('throttle:30,1')->name('screenshots.layout');
    Route::put('/screenshots/{screenshot}', [ScreenshotController::class, 'update'])->name('screenshots.update');
    Route::post('/screenshots/{screenshot}/toggle', [ScreenshotController::class, 'toggle'])->name('screenshots.toggle');
    Route::delete('/screenshots/{screenshot}', [ScreenshotController::class, 'destroy'])->name('screenshots.destroy');
    Route::get('/videos', [VideoController::class, 'index'])->name('videos.index');
    Route::post('/videos', [VideoController::class, 'store'])->middleware('throttle:12,1')->name('videos.store');
    Route::put('/videos/{video}', [VideoController::class, 'update'])->name('videos.update');
    Route::post('/videos/{video}/toggle', [VideoController::class, 'toggle'])->name('videos.toggle');
    Route::delete('/videos/{video}', [VideoController::class, 'destroy'])->name('videos.destroy');
    Route::get('/features', [FeatureGroupController::class, 'index'])->name('features.index');
    Route::post('/features/settings', [FeatureGroupController::class, 'updateSettings'])->name('features.settings');
    Route::post('/features', [FeatureGroupController::class, 'store'])->name('features.store');
    Route::put('/features/{group}', [FeatureGroupController::class, 'update'])->name('features.update');
    Route::post('/features/{group}/toggle', [FeatureGroupController::class, 'toggle'])->name('features.toggle');
    Route::post('/features/{group}/move', [FeatureGroupController::class, 'move'])->name('features.move');
    Route::delete('/features/{group}', [FeatureGroupController::class, 'destroy'])->name('features.destroy');
    Route::post('/orders/{order}/settle', [PurchaseController::class, 'settle'])->middleware('throttle:30,1')->name('orders.settle');
    Route::post('/orders/{order}/cancel', [PurchaseController::class, 'cancel'])->name('orders.cancel');
    Route::delete('/orders/{order}', [PurchaseController::class, 'destroy'])->name('orders.destroy');
    Route::get('/notifications', [NotificationController::class, 'admin'])->name('notifications.admin');
    Route::get('/games', [GameController::class, 'index'])->name('games.index');
    Route::get('/tool-updates', [ToolUpdateController::class, 'index'])->name('tools.updates.index');
    Route::post('/tool-updates', [ToolUpdateController::class, 'store'])->middleware('throttle:8,1')->name('tools.updates.store');
    Route::get('/discord-support', [DiscordSupportController::class, 'index'])->name('discord.support.index');
    Route::post('/games', [GameController::class, 'store'])->middleware('throttle:20,1')->name('games.store');
    Route::put('/games/{game}', [GameController::class, 'update'])->middleware('throttle:20,1')->name('games.update');
    Route::get('/games/{game}/downloads/{kind}', [GameController::class, 'download'])->where('kind', 'injector|dll')->name('games.download');
    Route::get('/admins', [AdminUserController::class, 'index'])->name('admins.index');
    Route::post('/admins', [AdminUserController::class, 'store'])->middleware('throttle:10,1')->name('admins.store');
    Route::post('/logout', [AuthController::class, 'destroy'])->name('logout');
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/licenses', [DashboardController::class, 'index'])->name('licenses');
    Route::post('/licenses', [LicenseController::class, 'store'])->name('licenses.store');
    Route::post('/licenses/{license}/reset-hwid', [LicenseController::class, 'reset'])->name('licenses.reset');
    Route::put('/licenses/{license}', [LicenseController::class, 'update'])->name('licenses.update');
    Route::delete('/licenses/{license}', [LicenseController::class, 'destroy'])->name('licenses.destroy');
    Route::post('/licenses/{license}/extend', [LicenseController::class, 'extend'])->name('licenses.extend');
    Route::post('/licenses/{license}/revoke', [LicenseController::class, 'revoke'])->name('licenses.revoke');
    Route::get('/activity', [DashboardController::class, 'activity'])->name('activity');
    Route::get('/api-console', [DashboardController::class, 'api'])->name('api.console');
    Route::get('/settings', [SettingController::class, 'edit'])->name('settings');
    Route::put('/settings', [SettingController::class, 'update'])->name('settings.update');
    Route::get('/logo', [SettingController::class, 'logoEdit'])->name('settings.logo-edit');
    Route::post('/logo', [SettingController::class, 'updateLogo'])->name('settings.update-logo');
});

Route::get('/settings/logo', [SettingController::class, 'logo'])->name('settings.logo');

Route::get('/member/login', [MemberController::class, 'login'])->name('member.login');
Route::post('/member/login', [MemberController::class, 'authenticate'])->middleware('throttle:member-login')->name('member.authenticate');
Route::middleware(AuthenticateMember::class)->group(function (): void {
    Route::get('/member/discord', [DiscordAccountController::class, 'show'])->name('discord.account.member');
    Route::post('/member/discord', [DiscordAccountController::class, 'authorizeLink'])->middleware('throttle:8,1')->name('discord.account.member.authorize');
    Route::get('/member/discord/callback', [DiscordAccountController::class, 'callback'])->middleware('throttle:12,1')->name('discord.account.member.callback');
    Route::delete('/member/discord', [DiscordAccountController::class, 'unlink'])->name('discord.account.member.unlink');
    Route::get('/member/records/{kind}/{id}', [RecordDetailsController::class, 'member'])->whereNumber('id')->name('member.records.show');
    Route::get('/member/renew', [StorefrontController::class, 'renew'])->name('member.renew');
    Route::post('/member/renew', [StorefrontController::class, 'renewOrder'])->middleware('throttle:10,1')->name('member.renew.store');
    Route::get('/member/shop', [PurchaseController::class, 'shop'])->name('member.shop');
    Route::post('/member/orders', [PurchaseController::class, 'order'])->middleware('throttle:10,1')->name('member.orders.store');
    Route::post('/member/orders/{order}/cancel', [PurchaseController::class, 'memberCancel'])->middleware('throttle:10,1')->name('member.orders.cancel');
    Route::get('/member/notifications', [NotificationController::class, 'member'])->name('notifications.member');
    Route::get('/member/games/{game}/downloads/{kind}', [GameController::class, 'download'])->where('kind', 'injector')->middleware('throttle:30,1')->name('member.games.download');
    Route::get('/member', [MemberController::class, 'dashboard'])->name('member.dashboard');
    Route::get('/member/status', [MemberController::class, 'status'])->name('member.status');
    Route::post('/member/logout', [MemberController::class, 'logout'])->name('member.logout');
    Route::post('/member/reset-hwid', [MemberController::class, 'reset'])->middleware('throttle:member-reset')->name('member.reset');
});
