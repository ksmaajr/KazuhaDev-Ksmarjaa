<?php

namespace Tests\Feature;

use App\Http\Controllers\DiscordPublicationController;
use App\Models\LicenseEvent;
use App\Models\LicenseKey;
use App\Models\LicenseProduct;
use App\Models\PurchaseOrder;
use App\Models\Setting;
use App\Models\User;
use App\Services\DiscordChannelPanels;
use App\Services\DiscordCustomerRoleSync;
use App\Services\DiscordJoinService;
use App\Services\DiscordMemberDashboard;
use App\Services\DiscordOperationsDelivery;
use App\Services\DiscordPaymentDelivery;
use App\Services\DiscordPublicOrderDelivery;
use App\Services\DiscordTicketService;
use App\Services\SumoPodService;
use App\Support\DiscordSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class DiscordIntegrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_member_navigation_edits_only_the_ephemeral_card(): void
    {
        $keys = sodium_crypto_sign_keypair();
        config(['discord.public_key' => bin2hex(sodium_crypto_sign_publickey($keys))]);
        $secret = sodium_crypto_sign_secretkey($keys);
        $interaction = ['type' => 3, 'guild_id' => config('discord.guild_id'), 'application_id' => config('discord.application_id'),
            'member' => ['user' => ['id' => '1577230000000000200']], 'data' => ['custom_id' => 'kz:member:license']];
        $public = $this->signed($interaction + ['message' => ['flags' => 0]], $secret)->assertOk()
            ->assertJsonPath('type', 4)->assertJsonPath('data.flags', 64);
        $private = $this->signed($interaction + ['message' => ['flags' => 64]], $secret)->assertOk()
            ->assertJsonPath('type', 7)->assertJsonMissingPath('data.flags');
        $this->assertSame($public->json('data.components'), $private->json('data.components'));
        $buttons = collect($private->json('data.components'))->pluck('components')->collapse();
        $this->assertSame(1, $buttons->where('label', 'Verify Key and Link Discord')->count());
    }

    public function test_guide_uses_components_v2_and_private_ticket_navigation_preserves_ownership(): void
    {
        $keys = sodium_crypto_sign_keypair();
        config(['discord.public_key' => bin2hex(sodium_crypto_sign_publickey($keys))]);
        $secret = sodium_crypto_sign_secretkey($keys);
        $owner = '1577230000000000200';
        $other = '1577230000000000201';
        $case = '1577230000000000202';
        DB::table('discord_support_tickets')->insert([
            'interaction_id' => '1577230000000000203', 'owner_id' => $owner, 'active_owner' => $owner,
            'category' => 'technical', 'status' => 'open', 'channel_id' => $case, 'created_at' => now(), 'updated_at' => now(),
        ]);
        $interaction = ['type' => 3, 'guild_id' => config('discord.guild_id'), 'application_id' => config('discord.application_id'),
            'member' => ['user' => ['id' => $owner]]];
        $this->signed($interaction + ['data' => ['custom_id' => 'kz:guide']], $secret)->assertOk()
            ->assertJsonPath('data.flags', 32832)->assertJsonPath('data.components.0.type', 17)
            ->assertJsonMissingPath('data.embeds')->assertJsonMissingPath('data.content');

        $mine = $interaction + ['data' => ['custom_id' => 'kz:ticket:mine'], 'message' => ['flags' => 64]];
        $this->signed($mine, $secret)->assertJsonPath('type', 7)->assertSee($case);
        $this->signed(array_replace($mine, ['member' => ['user' => ['id' => $other]]]), $secret)
            ->assertJsonPath('type', 7)->assertDontSee($case)->assertSee('No tickets yet');
    }

    public function test_member_can_see_only_masked_linked_and_paid_owned_licenses(): void
    {
        $keys = sodium_crypto_sign_keypair();
        config(['discord.public_key' => bin2hex(sodium_crypto_sign_publickey($keys))]);
        $secret = sodium_crypto_sign_secretkey($keys);
        $owner = LicenseKey::factory()->create(['key_value' => 'TEST-LINKED-KEY', 'key_hint' => 'MASKED-OWNER']);
        $issued = LicenseKey::factory()->create(['key_value' => 'TEST-NEW-PURCHASE-KEY', 'key_hint' => 'MASKED-PURCHASE']);
        $invoice = PurchaseOrder::factory()->create(['owner_license_id' => $owner->id, 'issued_license_id' => $issued->id, 'purpose' => 'purchase']);
        $user = '1577230000000000200';
        DB::table('discord_account_links')->insert(['scope' => 'member', 'account_id' => $owner->id, 'discord_user_id' => $user]);
        $interaction = ['type' => 3, 'guild_id' => config('discord.guild_id'), 'application_id' => config('discord.application_id'),
            'member' => ['user' => ['id' => $user]]];

        $this->signed($interaction + ['data' => ['custom_id' => 'kz:member:license']], $secret)
            ->assertSee('kz:member:reveal-key')->assertDontSee('TEST-LINKED-KEY');
        $this->signed($interaction + ['data' => ['custom_id' => 'kz:member:reveal-key']], $secret)
            ->assertJsonPath('data.flags', 64)->assertSee('MASKED-OWNER')->assertDontSee('TEST-LINKED-KEY');
        $showIssued = $interaction + ['data' => ['custom_id' => 'kz:member:issued-key:'.$invoice->id]];
        $this->signed($showIssued, $secret)->assertDontSee('MASKED-PURCHASE');
        $invoice->update(['status' => 'paid']);
        $this->signed($showIssued + ['message' => ['flags' => 64]], $secret)
            ->assertJsonPath('type', 7)->assertSee('MASKED-PURCHASE')->assertDontSee('TEST-NEW-PURCHASE-KEY');
        $this->signed(array_replace($showIssued, ['member' => ['user' => ['id' => '1577230000000000201']]]), $secret)
            ->assertDontSee('MASKED-PURCHASE');
    }

    public function test_auto_approval_grants_community_role_only_after_screening(): void
    {
        config(['discord.token' => 'TEST-placeholder-token', 'discord.auto_approve_members' => true]);
        $guild = config('discord.guild_id');
        $app = config('discord.application_id');
        $role = config('discord.community_role_id');
        $botRole = '1577230000000000101';
        $ready = '1577230000000000102';
        $pending = '1577230000000000103';
        $base = 'https://discord.com/api/v10';
        Http::preventStrayRequests();
        Http::fake([
            $base.'/oauth2/applications/@me' => Http::response(['id' => $app]),
            $base.'/guilds/'.$guild.'/roles' => Http::response([
                ['id' => $role, 'name' => 'Community Member', 'managed' => false, 'permissions' => '0', 'mentionable' => false, 'position' => 1],
                ['id' => $botRole, 'position' => 2],
            ]),
            $base.'/guilds/'.$guild.'/members/'.$app => Http::response(['roles' => [$botRole]]),
            $base.'/guilds/'.$guild.'/members?*' => Http::response([
                ['user' => ['id' => $ready], 'pending' => false, 'roles' => []],
                ['user' => ['id' => $pending], 'pending' => true, 'roles' => []],
                ['user' => ['id' => $app, 'bot' => true], 'roles' => [$botRole]],
            ]),
            $base.'/guilds/'.$guild.'/members/'.$ready.'/roles/'.$role => Http::response([], 204),
        ]);

        $this->artisan('discord:auto-approve-members')->expectsOutput('Community roles granted: 1')->assertSuccessful();
        Http::assertSentCount(5);
        $this->assertSame(4, app(DiscordJoinService::class)->modal($ready)['type']);
    }

    public function test_public_orders_publish_anonymous_production_and_labeled_sandbox_activity_once(): void
    {
        $channel = '1577230000000000271';
        $guild = config('discord.guild_id');
        $base = 'https://discord.com/api/v10';
        config(['discord.token' => 'TEST-placeholder-token', 'discord.public_orders.channel_id' => $channel,
            'discord.public_orders.since' => now()->subMinute()->format('Y-m-d H:i:s')]);
        Http::preventStrayRequests();
        Http::fake([
            $base.'/oauth2/applications/@me' => Http::response(['id' => config('discord.application_id')]),
            $base.'/channels/'.$channel => Http::response(['type' => 0, 'name' => 'order-activity', 'guild_id' => $guild,
                'permission_overwrites' => [['type' => 0, 'id' => $guild, 'allow' => '1024', 'deny' => '0']]]),
            $base.'/channels/'.$channel.'/messages' => Http::response(['id' => '1577230000000000272']),
        ]);

        $license = LicenseKey::factory()->create();
        foreach (['production', 'sandbox'] as $mode) {
            $order = PurchaseOrder::factory()->create([
                'purpose' => 'purchase', 'status' => 'paid', 'gateway_mode' => $mode, 'gateway_status' => 'completed',
                'verified_at' => now(), 'paid_at' => now(), 'issued_license_id' => $license->id, 'member_name' => 'PRIVATE-BUYER',
            ]);
            LicenseEvent::create(['action' => $mode === 'production' ? 'order_paid' : 'payment_test_completed', 'metadata' => ['order_number' => $order->number]]);
            $open = PurchaseOrder::factory()->create([
                'purpose' => 'purchase', 'status' => 'pending', 'gateway_mode' => null, 'gateway_status' => null,
                'member_name' => 'PRIVATE-BUYER',
            ]);
            LicenseEvent::create(['action' => 'order_created', 'metadata' => ['order_number' => $open->number, 'mode' => $mode]]);
        }

        $delivery = app(DiscordPublicOrderDelivery::class);
        $this->assertSame(4, $delivery->run());
        $this->assertSame(0, $delivery->run());
        $this->assertDatabaseCount('discord_public_order_deliveries', 4);
        $this->assertDatabaseCount('discord_deliveries', 0);
        Http::assertSent(fn (Request $request): bool => $request->method() === 'POST'
            && $request['allowed_mentions'] === ['parse' => []] && ! str_contains($request->body(), 'PRIVATE-BUYER')
            && ! preg_match('/KZ-[0-9]{6}-[A-Z0-9]{8}/', $request->body()));
        Http::assertSent(fn (Request $request): bool => $request->method() === 'POST' && $request['embeds'][0]['title'] === 'Awaiting Payment');
        Http::assertSent(fn (Request $request): bool => $request->method() === 'POST' && $request['embeds'][0]['title'] === 'Payment Verified');
        Http::assertSent(fn (Request $request): bool => $request->method() === 'POST' && $request['embeds'][0]['title'] === 'SANDBOX · Awaiting Payment');
        Http::assertSent(fn (Request $request): bool => $request->method() === 'POST' && $request['embeds'][0]['title'] === 'SANDBOX · Simulation Complete');
        $this->artisan('discord:deliver-public-orders', ['--diagnose' => true])
            ->expectsOutput('Public order feed configuration: enabled')->expectsOutput('order_created: 2')->assertSuccessful();
    }

    public function test_admin_can_save_an_encrypted_oauth_secret_without_exposing_it(): void
    {
        $this->withoutVite();
        $secret = 'TEST-oauth-client-secret';
        $this->actingAs(User::factory()->create())->put('/discord-settings', ['discord_oauth_client_secret' => $secret])
            ->assertRedirect('/discord-settings')->assertSessionHasNoErrors();
        $this->assertNotSame($secret, Setting::valueFor('discord_oauth_client_secret'));
        $this->assertSame($secret, DiscordSettings::oauthSecret());
        $this->get('/discord-settings')->assertOk()->assertDontSee($secret);
        $this->from('/discord-settings')->put('/discord-settings', ['discord_oauth_client_secret' => 'invalid secret'])
            ->assertSessionHasErrors('discord_oauth_client_secret')->assertSessionMissing('_old_input.discord_oauth_client_secret');
    }

    public function test_every_published_channel_button_has_a_signed_interaction_handler(): void
    {
        $keys = sodium_crypto_sign_keypair();
        config(['discord.public_key' => bin2hex(sodium_crypto_sign_publickey($keys))]);
        $secret = sodium_crypto_sign_secretkey($keys);
        $definitions = app(DiscordChannelPanels::class)->definitions();
        $this->assertCount(41, $definitions);
        Setting::create(['name' => 'discord_join_enabled', 'value' => '1']);
        Setting::create(['name' => 'discord_tickets_enabled', 'value' => '1']);
        foreach ($definitions as $panel) {
            $this->assertNotEmpty($panel['buttons']);
            $this->assertCount(count($panel['buttons']), array_unique(array_column($panel['buttons'], 'id')));
        }
        $ids = array_unique(array_merge(...array_map(fn (array $panel): array => array_column($panel['buttons'], 'id'), array_values($definitions))));
        foreach (array_values($ids) as $index => $id) {
            $this->signed(['type' => 3, 'id' => (string) (1577230000000000100 + $index), 'guild_id' => config('discord.guild_id'),
                'application_id' => config('discord.application_id'), 'member' => ['user' => ['id' => '1577230000000000200']],
                'data' => ['custom_id' => $id]], $secret)->assertOk()->assertDontSee('Service unavailable');
        }
        $this->signed(['type' => 3, 'guild_id' => config('discord.guild_id'), 'application_id' => config('discord.application_id'),
            'member' => ['user' => ['id' => '1577230000000000200']],
            'data' => ['custom_id' => 'kz:faq:topic', 'values' => ['payment']]], $secret)
            ->assertOk()->assertJsonPath('data.flags', 64)->assertSee('gateway verification');
    }

    public function test_panel_publisher_updates_only_existing_bot_message_and_is_idempotent(): void
    {
        Http::preventStrayRequests();
        config(['discord.token' => 'TEST-placeholder-token', 'discord.public_key' => str_repeat('a', 64)]);
        $panels = app(DiscordChannelPanels::class);
        $definition = $panels->definitions()['member-dashboard'];
        $components = $panels->components($definition['buttons']);
        $app = config('discord.application_id');
        $base = 'https://discord.com/api/v10';
        $path = $base.'/channels/'.$definition['channel'];
        $message = $path.'/messages/'.$definition['message'];
        $updated = false;
        Http::fake(function (Request $request) use ($base, $path, $message, $definition, $components, $app, &$updated) {
            if ($request->url() === $base.'/applications/@me') {
                return Http::response(['id' => $app, 'verify_key' => config('discord.public_key'), 'interactions_endpoint_url' => route('discord.interactions')]);
            }
            if ($request->url() === $path) {
                return Http::response(['guild_id' => config('discord.guild_id'), 'type' => 0, 'name' => '👤・member-dashboard']);
            }
            if ($request->url() === $message && $request->method() === 'GET') {
                return Http::response(['channel_id' => $definition['channel'], 'author' => ['id' => $app], 'components' => $updated ? $components : []]);
            }
            if ($request->url() === $message && $request->method() === 'PATCH') {
                $this->assertEquals(['components' => $components, 'allowed_mentions' => ['parse' => []]], $request->data());
                $updated = true;

                return Http::response(['id' => $definition['message']]);
            }
        });

        $this->assertSame(['member-dashboard'], $panels->publish('member-dashboard'));
        $this->assertSame([], $panels->publish('member-dashboard'));
        $this->assertCount(1, Http::recorded(fn (Request $request): bool => $request->method() === 'PATCH'));
    }

    public function test_operations_delivery_retries_rate_limit_and_excludes_sandbox_and_sensitive_metadata(): void
    {
        Http::preventStrayRequests();
        config(['discord.token' => 'TEST-placeholder-token', 'discord.operations_since' => now()->subMinute()->toDateTimeString()]);
        $guild = config('discord.guild_id');
        $app = config('discord.application_id');
        $channel = config('discord.operations_channels.product-events.0');
        $base = 'https://discord.com/api/v10';
        $path = $base.'/channels/'.$channel;
        Http::fake([
            $base.'/oauth2/applications/@me' => Http::response(['id' => $app]),
            $base.'/guilds/'.$guild.'/roles' => Http::response([]),
            $path => Http::response(['type' => 0, 'guild_id' => $guild, 'name' => '📦・product-events',
                'permission_overwrites' => [['type' => 0, 'id' => $guild, 'allow' => '0', 'deny' => '1024']]]),
            $path.'/messages' => Http::sequence()->push(['retry_after' => 5], 429)->push(['id' => '1577230000000000021']),
        ]);
        $sandbox = LicenseKey::factory()->create();
        PurchaseOrder::factory()->create(['issued_license_id' => $sandbox->id, 'gateway_mode' => 'sandbox']);
        $hidden = LicenseEvent::create(['action' => 'activated', 'license_key_id' => $sandbox->id, 'metadata' => ['hwid' => 'TEST-HIDDEN']]);
        $event = LicenseEvent::create(['action' => 'product_updated', 'metadata' => ['raw' => 'TEST-SECRET']]);
        $worker = app(DiscordOperationsDelivery::class);
        $this->assertSame(0, $worker->run());
        $this->assertDatabaseHas('discord_deliveries', ['event_id' => $hidden->id, 'status' => 'skipped']);
        $this->assertDatabaseHas('discord_deliveries', ['event_id' => $event->id, 'status' => 'retry', 'attempts' => 1]);
        $this->assertSame(0, $worker->run());
        $this->travel(6)->seconds();
        $this->assertSame(1, $worker->run());
        $this->assertSame(0, $worker->run());
        $this->assertDatabaseHas('discord_deliveries', ['event_id' => $event->id, 'status' => 'sent', 'attempts' => 2]);
        Http::assertNotSent(fn (Request $request): bool => $request->method() === 'POST' && str_contains($request->body(), 'TEST-'));
    }

    public function test_customer_role_reconciliation_preserves_manual_roles_and_removes_managed_roles_after_unlink(): void
    {
        Http::preventStrayRequests();
        config(['discord.token' => 'TEST-placeholder-token', 'discord.customer_role_sync' => true]);
        $guild = config('discord.guild_id');
        $app = config('discord.application_id');
        $role = config('discord.verified_customer_role_id');
        $botRole = '1577230000000000010';
        $linked = '1577230000000000011';
        $unlinked = '1577230000000000012';
        $manual = '1577230000000000013';
        $base = 'https://discord.com/api/v10/guilds/'.$guild;
        $license = LicenseKey::factory()->create();
        DB::table('discord_account_links')->insert(['scope' => 'member', 'account_id' => $license->id, 'discord_user_id' => $linked]);
        DB::table('discord_customer_role_states')->insert([
            ['discord_user_id' => $unlinked, 'managed' => true, 'checked_at' => now()->subMinute()],
            ['discord_user_id' => $manual, 'managed' => false, 'checked_at' => now()->subMinute()],
        ]);
        Http::fake([
            'https://discord.com/api/v10/oauth2/applications/@me' => Http::response(['id' => $app]),
            $base.'/roles' => Http::response([
                ['id' => $botRole, 'position' => 15],
                ['id' => $role, 'position' => 4, 'name' => 'Verified Customer', 'managed' => false, 'permissions' => '0'],
            ]),
            $base.'/members/'.$app => Http::response(['roles' => [$botRole]]),
            $base.'/members/'.$linked => Http::response(['roles' => []]),
            $base.'/members/'.$unlinked => Http::response(['roles' => [$role]]),
            $base.'/members/'.$manual => Http::response(['roles' => [$role]]),
            $base.'/members/*/roles/'.$role => Http::response([], 204),
        ]);
        $this->assertSame(2, app(DiscordCustomerRoleSync::class)->run());
        Http::assertSent(fn (Request $request): bool => $request->method() === 'PUT' && $request->url() === $base.'/members/'.$linked.'/roles/'.$role);
        Http::assertSent(fn (Request $request): bool => $request->method() === 'DELETE' && $request->url() === $base.'/members/'.$unlinked.'/roles/'.$role);
        Http::assertNotSent(fn (Request $request): bool => $request->method() === 'DELETE' && str_contains($request->url(), $manual));
        $this->assertDatabaseHas('discord_customer_role_states', ['discord_user_id' => $linked, 'managed' => true]);
    }

    public function test_member_dashboard_requires_linking_and_deduplicates_purchase_and_renewal(): void
    {
        $keys = sodium_crypto_sign_keypair();
        config(['discord.public_key' => bin2hex(sodium_crypto_sign_publickey($keys))]);
        $secret = sodium_crypto_sign_secretkey($keys);
        $license = LicenseKey::factory()->create();
        $product = LicenseProduct::factory()->create(['is_active' => true, 'name' => 'TEST Renewal']);
        $user = '1577230000000000002';
        $interaction = ['id' => '1577230000000000001', 'type' => 3, 'guild_id' => config('discord.guild_id'),
            'application_id' => config('discord.application_id'), 'member' => ['user' => ['id' => $user]]];
        $this->signed($interaction + ['data' => ['custom_id' => 'kz:member:login']], $secret)
            ->assertJsonPath('type', 4)->assertSee('Verify Key and Link Discord');
        $legacy = array_replace($interaction, ['type' => 5, 'data' => ['custom_id' => 'kz:member:login:v1']]);
        $this->signed($legacy, $secret)->assertJsonPath('type', 4)->assertSee('Verify Key and Link Discord');
        $confirm = $interaction + ['data' => ['custom_id' => 'kz:member:confirm:'.$product->id]];
        $this->signed($confirm, $secret)->assertSee('Verify Key and Link Discord');
        $this->assertDatabaseCount('purchase_orders', 0);

        DB::table('discord_account_links')->insert(['scope' => 'member', 'account_id' => $license->id, 'discord_user_id' => $user]);
        $this->signed($interaction + ['data' => ['custom_id' => 'kz:member:renew']], $secret)
            ->assertJsonPath('data.components.1.components.0.options.0.value', (string) $product->id);
        $this->signed($confirm, $secret)->assertJsonPath('data.flags', 64)->assertSee('Resume QRIS');
        $this->signed($confirm, $secret)->assertSee('Resume QRIS');
        $purchase = array_replace($interaction, ['id' => '1577230000000000005', 'data' => ['custom_id' => 'kz:member:purchase:'.$product->id]]);
        $this->signed($purchase, $secret)->assertSee('Resume QRIS');
        $this->assertDatabaseCount('purchase_orders', 2);
        $this->assertDatabaseHas('purchase_orders', ['owner_license_id' => $license->id, 'purpose' => 'renewal', 'status' => 'pending']);
        $this->assertDatabaseHas('purchase_orders', ['owner_license_id' => $license->id, 'purpose' => 'purchase', 'amount' => $product->price]);
        $purchaseInvoice = PurchaseOrder::where('purpose', 'purchase')->firstOrFail();
        $renewalInvoice = PurchaseOrder::where('purpose', 'renewal')->firstOrFail();
        $this->signed($interaction + ['data' => ['custom_id' => 'kz:member:orders']], $secret)
            ->assertSee($renewalInvoice->number)->assertDontSee($purchaseInvoice->number)->assertDontSee('kz:member:buy');
        $this->signed($interaction + ['data' => ['custom_id' => 'kz:member:purchase-orders']], $secret)
            ->assertSee($purchaseInvoice->number)->assertDontSee($renewalInvoice->number);
        $purchaseInvoice->update(['gateway_payment_id' => 'pay_test', 'gateway_status' => 'pending']);
        $this->signed($interaction + ['data' => ['custom_id' => 'kz:member:cancel-confirm:'.$purchaseInvoice->id]], $secret)
            ->assertSee('This invoice cannot be canceled');
        $this->assertSame('pending', $purchaseInvoice->fresh()->status);
        $purchaseInvoice->update(['gateway_status' => 'expired']);
        foreach ([$purchaseInvoice, $renewalInvoice] as $invoice) {
            $this->signed($interaction + ['data' => ['custom_id' => 'kz:member:cancel:'.$invoice->id]], $secret)
                ->assertSee('Confirm Cancellation');
            $this->assertSame('pending', $invoice->fresh()->status);
            $this->signed($interaction + ['data' => ['custom_id' => 'kz:member:cancel-confirm:'.$invoice->id]], $secret)
                ->assertSee('cancelled');
            $this->assertSame('cancelled', $invoice->fresh()->status);
        }
    }

    public function test_member_dashboard_only_returns_private_payment_link_to_invoice_owner(): void
    {
        Http::fake(['https://discord.com/api/v10/webhooks/*' => Http::response([])]);
        $owner = LicenseKey::factory()->create();
        $other = LicenseKey::factory()->create();
        $order = PurchaseOrder::factory()->create(['owner_license_id' => $owner->id, 'purpose' => 'renewal', 'status' => 'pending']);
        $order->gateway_status = 'pending';
        $order->gateway_mode = 'sandbox';
        $order->gateway_payment_url = 'https://pay-sandbox.sumopod.com/payments/TEST';
        $this->mock(SumoPodService::class)->shouldReceive('createLink')->once()
            ->withArgs(fn (PurchaseOrder $invoice): bool => $invoice->is($order))->andReturn($order);
        DB::table('discord_account_links')->insert(['scope' => 'member', 'account_id' => $other->id, 'discord_user_id' => '1577230000000000003']);
        DB::table('discord_account_links')->insert(['scope' => 'member', 'account_id' => $owner->id, 'discord_user_id' => '1577230000000000004']);
        $panel = app(DiscordMemberDashboard::class);
        $panel->pay('kz:member:pay:'.$order->id, '1577230000000000003', 'TEST-foreign-token');
        $panel->pay('kz:member:pay:'.$order->id, '1577230000000000004', 'TEST-owner-token');
        $sent = Http::recorded()->values();
        $this->assertCount(2, $sent);
        $this->assertStringNotContainsString('pay-sandbox.sumopod.com', $sent[0][0]->body());
        $this->assertSame($order->gateway_payment_url, $sent[1][0]['components'][1]['components'][0]['url']);
    }

    public function test_settings_require_admin_and_preserve_encrypted_token(): void
    {
        $this->withoutVite();
        $this->get('/discord-settings')->assertRedirect('/login');
        $this->actingAs(User::factory()->create(['role' => 'member']))->get('/discord-settings')->assertForbidden();

        $admin = User::factory()->create();
        $token = 'TEST-private-bot-token';
        $this->actingAs($admin)->put('/discord-settings', ['discord_bot_token' => $token])->assertRedirect('/discord-settings');
        $this->assertNotSame($token, Setting::valueFor('discord_bot_token'));
        $this->assertSame($token, DiscordSettings::token());
        $this->put('/discord-settings', [])->assertRedirect('/discord-settings');
        $this->get('/discord-settings')->assertOk()->assertSee('Bot Settings')->assertSee('data-native-submit')->assertDontSee($token);
    }

    public function test_signed_ping_and_read_only_command_reject_invalid_scope(): void
    {
        $keys = sodium_crypto_sign_keypair();
        config(['discord.public_key' => bin2hex(sodium_crypto_sign_publickey($keys))]);
        $secret = sodium_crypto_sign_secretkey($keys);
        $this->signed(['type' => 1], $secret)->assertOk()->assertExactJson(['type' => 1]);
        $this->signed(['type' => 1], $secret, now()->timestamp - 601)->assertUnauthorized();
        $this->postJson('/api/discord/interactions', ['type' => 1])->assertUnauthorized();

        LicenseProduct::factory()->create(['name' => 'TEST Public Package', 'is_active' => true]);
        LicenseProduct::factory()->create(['name' => 'TEST Hidden Package', 'is_active' => false]);
        $interaction = ['type' => 2, 'guild_id' => config('discord.guild_id'), 'application_id' => config('discord.application_id'),
            'member' => ['user' => ['id' => '1577225732395106385']], 'data' => ['name' => 'packages']];
        $this->signed($interaction, $secret)->assertOk()->assertJsonPath('data.flags', 64)->assertSee('TEST Public Package')->assertDontSee('TEST Hidden Package');
        $this->signed(array_replace($interaction, ['guild_id' => '1577225732395106385']), $secret)->assertForbidden();
    }

    public function test_payment_delivery_is_deduplicated_and_sandbox_is_separate(): void
    {
        Http::preventStrayRequests();
        config(['discord.token' => 'TEST-placeholder-token']);
        Setting::create(['name' => 'discord_payment_enabled_at', 'value' => now()->subMinute()->toDateTimeString()]);
        $production = DiscordSettings::channel('production');
        $sandbox = DiscordSettings::channel('sandbox');
        $app = config('discord.application_id');
        $guild = config('discord.guild_id');
        $channel = ['type' => 0, 'guild_id' => $guild, 'permission_overwrites' => [['type' => 0, 'id' => $guild, 'allow' => '0', 'deny' => '1024']]];
        Http::fake([
            'https://discord.com/api/v10/oauth2/applications/@me' => Http::response(['id' => $app]),
            'https://discord.com/api/v10/guilds/'.$guild.'/roles' => Http::response([]),
            'https://discord.com/api/v10/channels/'.$production => Http::response($channel + ['name' => '💳・payment-events']),
            'https://discord.com/api/v10/channels/'.$sandbox => Http::response($channel + ['name' => '🧪・sandbox-payments']),
            'https://discord.com/api/v10/channels/*/messages' => Http::response(['id' => '1577234922681139273']),
        ]);

        $license = LicenseKey::factory()->create();
        foreach (['production' => 'order_paid', 'sandbox' => 'payment_test_completed'] as $mode => $action) {
            $order = PurchaseOrder::factory()->create(['gateway_mode' => $mode, 'status' => 'paid', 'verified_at' => now(),
                'paid_at' => now(), 'issued_license_id' => $license->id, 'payment_reference' => 'TEST-private-reference']);
            LicenseEvent::create(['action' => $action, 'metadata' => ['order_number' => $order->number, 'key' => 'TEST-private-key']]);
        }
        $pending = PurchaseOrder::factory()->create(['gateway_mode' => 'production', 'status' => 'pending']);
        LicenseEvent::create(['action' => 'order_paid', 'metadata' => ['order_number' => $pending->number]]);

        $delivery = app(DiscordPaymentDelivery::class);
        $this->assertSame(2, $delivery->run());
        $this->assertSame(0, $delivery->run());
        $this->assertDatabaseCount('discord_deliveries', 3);

        $messages = Http::recorded(fn (Request $request): bool => $request->method() === 'POST')->values();
        $this->assertCount(2, $messages);
        [$productionMessage] = $messages[0];
        [$sandboxMessage] = $messages[1];
        $this->assertStringEndsWith('/'.$production.'/messages', $productionMessage->url());
        $this->assertStringEndsWith('/'.$sandbox.'/messages', $sandboxMessage->url());
        $this->assertSame('SANDBOX — SIMULATION ONLY', $sandboxMessage['embeds'][0]['description']);
        $this->assertStringNotContainsString('TEST-private-', $productionMessage->body());
        $this->assertSame(['parse' => []], $productionMessage['allowed_mentions']);
    }

    public function test_join_application_is_reviewed_once_and_revises_safely(): void
    {
        config(['discord.auto_approve_members' => false]);
        $this->withoutVite();
        $keys = sodium_crypto_sign_keypair();
        config(['discord.public_key' => bin2hex(sodium_crypto_sign_publickey($keys))]);
        $secret = sodium_crypto_sign_secretkey($keys);
        Setting::create(['name' => 'discord_join_enabled', 'value' => '1']);
        $interaction = ['type' => 2, 'guild_id' => config('discord.guild_id'), 'application_id' => config('discord.application_id'),
            'member' => ['user' => ['id' => '1577225732395106385']], 'data' => ['name' => 'join']];
        $this->signed($interaction, $secret)->assertOk()->assertJsonPath('type', 9)
            ->assertJsonPath('data.components.0.type', 18);

        $answers = ['language' => 'EN', 'motivation' => 'I want to help improve the community documentation.',
            'contribution' => 'Writing bilingual help articles.', 'rules' => 'YES'];
        $form = array_replace($interaction, ['id' => '1577225732395106386', 'type' => 5, 'data' => [
            'custom_id' => 'kz:join-application:v1', 'components' => collect($answers)->map(
                fn (string $value, string $id): array => ['type' => 18, 'component' => ['type' => 4, 'custom_id' => $id, 'value' => $value]]
            )->values()->all(),
        ]]);
        $this->signed($form, $secret)->assertOk()->assertSee('Application received');
        $this->signed($form, $secret)->assertOk()->assertSee('Pending review');
        $this->assertDatabaseCount('discord_join_applications', 1);
        $case = DB::table('discord_join_applications')->first();
        $admin = User::factory()->create();
        $this->actingAs($admin)->get('/discord-join-applications')->assertOk()->assertSee('Writing bilingual help articles.');
        $this->put('/discord-join-applications/'.$case->id, ['version' => 1, 'decision' => 'revision'])->assertSessionHasNoErrors();
        $this->signed(array_replace($form, ['id' => '1577225732395106387']), $secret)->assertOk()->assertSee('Application received');
        $this->put('/discord-join-applications/'.$case->id, ['version' => 1, 'decision' => 'approved'])->assertSessionHasErrors('application');
        $this->put('/discord-join-applications/'.$case->id, ['version' => 2, 'decision' => 'approved'])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('discord_join_applications', ['id' => $case->id, 'status' => 'approved', 'role_sync' => 'pending', 'version' => 2]);
        $this->assertDatabaseCount('discord_join_reviews', 4);
    }

    public function test_oauth_state_and_discord_staff_role_are_both_required_for_admin_data(): void
    {
        Http::preventStrayRequests();
        $this->withoutVite();
        $keys = sodium_crypto_sign_keypair();
        config(['discord.public_key' => bin2hex(sodium_crypto_sign_publickey($keys)), 'discord.oauth_client_secret' => 'TEST-oauth-secret']);
        $secret = sodium_crypto_sign_secretkey($keys);
        $admin = User::factory()->create();
        $discord = '1577225732395106385';
        Http::fake([
            'https://discord.com/api/v10/oauth2/token' => Http::response(['access_token' => 'TEST-access-token']),
            'https://discord.com/api/v10/users/@me' => Http::response(['id' => $discord]),
            'https://discord.com/api/v10/webhooks/*/messages/@original' => Http::response([]),
        ]);

        $accountPage = $this->actingAs($admin)->get('/discord/account')->assertOk()->assertSee('data-native-submit');
        $this->assertStringContainsString("form-action 'self' https://discord.com", $accountPage->headers->get('Content-Security-Policy'));
        $settingsPage = $this->get('/discord-settings')->assertOk();
        $this->assertStringNotContainsString('https://discord.com', $settingsPage->headers->get('Content-Security-Policy'));
        $this->post('/discord/account')->assertRedirect();
        $state = session('discord_link.admin.state');
        $this->get('/discord/account/callback?'.http_build_query(['state' => $state, 'code' => 'test-code']))->assertRedirect('/discord/account');
        $this->get('/discord/account/callback?'.http_build_query(['state' => $state, 'code' => 'test-code']))->assertForbidden();

        $interaction = ['type' => 2, 'guild_id' => config('discord.guild_id'), 'application_id' => config('discord.application_id'),
            'member' => ['user' => ['id' => $discord], 'roles' => []], 'data' => ['name' => 'sales']];
        $this->signed($interaction, $secret)->assertOk()->assertSee('Staff access denied.');
        $interaction['member']['roles'] = [config('discord.staff_roles.finance.0')];
        $this->signed($interaction, $secret)->assertOk()->assertJsonPath('data.flags', 64)->assertSee('Gross');
        $interaction['data']['name'] = 'support-queue';
        $this->signed($interaction, $secret)->assertOk()->assertSee('Open');
        $interaction['member']['roles'] = [config('discord.staff_roles.finance.2')];
        $this->signed($interaction, $secret)->assertOk()->assertSee('You do not have access to this workspace.');
        $interaction['member']['roles'] = [config('discord.staff_roles.finance.0')];
        $interaction['data']['name'] = 'licenses';
        $this->signed($interaction, $secret)->assertOk()->assertJsonPath('data.flags', 64)->assertSee('Non-revoked licenses');
        $component = array_replace($interaction, ['type' => 3, 'token' => 'TEST-staff-callback-token',
            'data' => ['custom_id' => 'kz:staff:licenses']]);
        $this->signed($component, $secret)->assertJsonPath('type', 5)->assertJsonPath('data.flags', 64);
        Http::assertSent(fn (Request $request): bool => $request->method() === 'PATCH'
            && str_contains($request->url(), '/TEST-staff-callback-token/messages/@original')
            && str_contains($request->body(), 'Non-revoked licenses'));
        $this->delete('/discord/account')->assertRedirect();
        $this->signed($interaction, $secret)->assertOk()->assertSee('Staff access denied.');
    }

    private function signed(array $payload, string $secret, ?int $timestamp = null): TestResponse
    {
        $body = json_encode($payload, JSON_THROW_ON_ERROR);
        $timestamp = (string) ($timestamp ?? now()->timestamp);

        return $this->call('POST', '/api/discord/interactions', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_ACCEPT' => 'application/json',
            'HTTP_X_SIGNATURE_TIMESTAMP' => $timestamp,
            'HTTP_X_SIGNATURE_ED25519' => bin2hex(sodium_crypto_sign_detached($timestamp.$body, $secret)),
        ], $body);
    }

    public function test_ticket_requires_authorized_staff_and_creates_only_one_private_channel(): void
    {
        Http::preventStrayRequests();
        config(['discord.token' => 'TEST-placeholder-token']);
        Setting::create(['name' => 'discord_tickets_enabled', 'value' => '1']);
        $guild = config('discord.guild_id');
        $app = config('discord.application_id');
        $parent = config('discord.tickets.category_id');
        $ops = config('discord.tickets.operations_channel_id');
        $channel = '1577225732395106386';
        $requester = '1577225732395106385';
        $other = '1577225732395106387';
        Http::fake([
            'https://discord.com/api/v10/oauth2/applications/@me' => Http::response(['id' => $app]),
            'https://discord.com/api/v10/channels/'.$parent => Http::response(['type' => 4, 'guild_id' => $guild]),
            'https://discord.com/api/v10/channels/'.$ops => Http::response(['type' => 0, 'guild_id' => $guild, 'name' => '🎧・support-operations',
                'permission_overwrites' => [['type' => 0, 'id' => $guild, 'allow' => '0', 'deny' => '1024']]]),
            'https://discord.com/api/v10/channels/'.$ops.'/messages' => Http::response(['id' => $ops]),
            'https://discord.com/api/v10/channels/'.$ops.'/messages/'.$ops => Http::response(['id' => $ops]),
            'https://discord.com/api/v10/guilds/'.$guild.'/channels' => Http::response(['id' => $channel]),
            'https://discord.com/api/v10/channels/'.$channel.'/messages' => Http::response(['id' => $channel]),
            'https://discord.com/api/v10/channels/'.$channel => Http::response(['id' => $channel]),
            'https://discord.com/api/v10/webhooks/*' => Http::response([]),
        ]);

        $service = app(DiscordTicketService::class);
        $open = ['id' => '1577225732395106388', 'member' => ['user' => ['id' => $requester]],
            'data' => ['values' => ['technical']], 'token' => 'TEST-interaction-token'];
        $this->assertSame('kz:ticket:intake:technical', $service->intakeModal('technical')['data']['custom_id']);
        $fields = [
            ['component' => ['custom_id' => 'subject', 'value' => 'Failed to open launcher']],
            ['component' => ['custom_id' => 'description', 'value' => 'The launcher shows a connection error after login.']],
        ];
        $unsafe = array_replace($fields, [1 => ['component' => ['custom_id' => 'description', 'value' => 'My password: TEST-DO-NOT-STORE']]]);
        $this->assertNull($service->intake('kz:ticket:intake:technical', $unsafe));
        $intake = $service->intake('kz:ticket:intake:technical', $fields);
        $service->perform($open, 'kz:ticket:open', $intake);
        $service->perform($open, 'kz:ticket:open', $intake);
        $creates = Http::recorded(fn (Request $request): bool => $request->url() === 'https://discord.com/api/v10/guilds/'.$guild.'/channels')->values();
        $this->assertCount(1, $creates);
        $overwrites = $creates[0][0]['permission_overwrites'];
        $this->assertSame($guild, $overwrites[0]['id']);
        $this->assertSame(1024, (int) $overwrites[0]['deny'] & 1024);
        $this->assertSame($requester, $overwrites[2]['id']);
        $this->assertDatabaseHas('discord_support_tickets', ['owner_id' => $requester, 'channel_id' => $channel, 'status' => 'open', 'subject' => 'Failed to open launcher']);
        Http::assertSent(fn (Request $request): bool => $request->method() === 'POST'
            && $request->url() === 'https://discord.com/api/v10/channels/'.$ops.'/messages'
            && ! str_contains($request->body(), 'Failed to open launcher'));

        $action = ['id' => '1577225732395106389', 'member' => ['user' => ['id' => $other], 'roles' => []],
            'channel_id' => $channel, 'token' => 'TEST-interaction-token'];
        $service->perform($action, 'kz:ticket:claim');
        $this->assertDatabaseHas('discord_support_tickets', ['owner_id' => $requester, 'assignee_id' => null]);
        $action['member']['roles'] = [config('discord.tickets.staff_roles.0')];
        $service->perform($action, 'kz:ticket:claim');
        $this->assertDatabaseHas('discord_support_tickets', ['owner_id' => $requester, 'assignee_id' => null]);
        DB::table('discord_account_links')->insert(['scope' => 'admin', 'account_id' => User::factory()->create()->id, 'discord_user_id' => $other]);
        $ticket = DB::table('discord_support_tickets')->where('channel_id', $channel)->first();
        $this->assertSame($ops, $ticket->staff_notification_id);
        $service->perform(array_replace($action, ['channel_id' => $ops]), 'kz:ticket:queue:claim:'.$ticket->id);
        $this->assertDatabaseHas('discord_support_tickets', ['owner_id' => $requester, 'assignee_id' => $other]);
        Http::assertSent(fn (Request $request): bool => $request->method() === 'PATCH'
            && $request->url() === 'https://discord.com/api/v10/channels/'.$ops.'/messages/'.$ops
            && str_contains($request->body(), $other)
            && ! str_contains($request->body(), 'kz:ticket:queue:claim:'));
        $transition = array_replace($action, ['id' => '1577225732395106390', 'data' => ['values' => ['resolved']]]);
        $service->perform($transition, 'kz:ticket:transition');
        $this->assertDatabaseHas('discord_support_tickets', ['owner_id' => $requester, 'workflow_state' => 'resolved']);
        $this->assertDatabaseHas('discord_support_actions', ['interaction_id' => $transition['id'], 'action' => 'resolved']);
    }

    public function test_publication_requires_admin_confirmation_and_never_pings_users(): void
    {
        Http::preventStrayRequests();
        config(['discord.token' => 'TEST-placeholder-token']);
        $app = config('discord.application_id');
        $channel = DiscordPublicationController::CHANNELS['announcements'];
        Http::fake([
            'https://discord.com/api/v10/oauth2/applications/@me' => Http::response(['id' => $app]),
            'https://discord.com/api/v10/channels/'.$channel => Http::response(['type' => 0, 'guild_id' => config('discord.guild_id'), 'name' => '📢・announcements']),
            'https://discord.com/api/v10/channels/'.$channel.'/messages' => Http::response(['id' => $channel]),
        ]);
        $payload = ['channel' => 'announcements', 'type' => 'information', 'title' => 'TEST',
            'indonesian' => 'Pengumuman @everyone', 'english' => 'Announcement @everyone'];
        $this->actingAs(User::factory()->create(['role' => 'member']))->post('/discord-publications', $payload + ['confirm' => 1])->assertForbidden();
        $this->actingAs(User::factory()->create())->post('/discord-publications', $payload)->assertSessionHasErrors('confirm');
        Http::assertNothingSent();
        $this->post('/discord-publications', $payload + ['confirm' => 1])->assertSessionHasNoErrors();
        Http::assertSent(fn (Request $request): bool => $request->method() === 'POST'
            && $request['allowed_mentions'] === ['parse' => []] && $request['enforce_nonce'] === true
            && $request['flags'] === 32768 && $request['components'][0]['type'] === 17
            && str_contains($request['components'][0]['components'][2]['content'], 'Announcement @everyone'));
        $this->assertDatabaseHas('license_events', ['action' => 'discord_publication_sent']);
    }

    public function test_member_commands_only_show_linked_license_and_own_invoices(): void
    {
        $this->withoutVite();
        $keys = sodium_crypto_sign_keypair();
        config(['discord.public_key' => bin2hex(sodium_crypto_sign_publickey($keys))]);
        $secret = sodium_crypto_sign_secretkey($keys);
        $member = LicenseKey::factory()->create();
        $foreign = LicenseKey::factory()->create();
        $discord = '1577225732395106385';
        DB::table('discord_account_links')->insert(['scope' => 'member', 'account_id' => $member->id,
            'discord_user_id' => $discord, 'created_at' => now(), 'updated_at' => now()]);
        PurchaseOrder::factory()->create(['owner_license_id' => $member->id, 'number' => 'TEST-OWN-INVOICE']);
        PurchaseOrder::factory()->create(['owner_license_id' => $member->id, 'number' => 'TEST-SANDBOX', 'gateway_mode' => 'sandbox']);
        PurchaseOrder::factory()->create(['owner_license_id' => $foreign->id, 'number' => 'TEST-FOREIGN-INVOICE']);
        $interaction = ['type' => 2, 'guild_id' => config('discord.guild_id'), 'application_id' => config('discord.application_id'),
            'member' => ['user' => ['id' => $discord]], 'data' => ['name' => 'myorders']];

        $this->withSession(['member_license_id' => $member->id])->get('/member/discord')->assertOk()->assertSee('Akun member tertaut.')->assertSee('class="nav-item selected"', false);
        $this->signed($interaction, $secret)->assertJsonPath('data.flags', 64)->assertSee('TEST-OWN-INVOICE')
            ->assertDontSee('TEST-FOREIGN-INVOICE')->assertDontSee('TEST-SANDBOX');
        $member->update(['revoked_at' => now()]);
        $this->signed($interaction, $secret)->assertSee('access revoked')->assertDontSee('TEST-OWN-INVOICE');
    }
}
