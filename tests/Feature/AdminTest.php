<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\VpnServer;
use App\Support\Preferences;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

class AdminTest extends TestCase
{
    use RefreshDatabase;

    private function signIn(): User
    {
        $this->actingAs($user = User::factory()->create(['email' => 'me@test.id']));

        return $user;
    }

    private function server(array $overrides = []): array
    {
        return [
            'name' => 'Jakarta 1', 'country' => 'Indonesia', 'status' => 0,
            'vpn_username' => 'u', 'vpn_password' => 'p', 'config_udp' => "proto udp\nremote 10.0.0.1 1194",
            ...$overrides,
        ];
    }

    public function test_pages_need_a_login(): void
    {
        foreach (['/admin', '/admin/dashboard'] as $path) {
            $this->get($path)->assertRedirect();
        }
        foreach (['/admin/servers', '/admin/servers/create', '/admin/preferences', '/admin/account'] as $path) {
            $this->get($path)->assertRedirect('/admin/login');
        }
        $this->signIn();
        foreach (['/admin/servers', '/admin/servers/create', '/admin/preferences', '/admin/account'] as $path) {
            $this->get($path)->assertOk();
        }
    }

    public function test_login_and_lockout(): void
    {
        User::factory()->create(['email' => 'me@test.id', 'password' => 'correct-horse']);

        foreach (range(1, 5) as $ignored) {
            $this->post('/admin/login', ['email' => 'me@test.id', 'password' => 'wrong'])->assertSessionHasErrors('email');
        }
        $this->post('/admin/login', ['email' => 'me@test.id', 'password' => 'correct-horse'])->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->travel(2)->minutes();
        $this->post('/admin/login', ['email' => 'me@test.id', 'password' => 'correct-horse'])->assertRedirect('/admin/servers');
        $this->assertAuthenticated();
    }

    public function test_a_server_can_be_added_edited_and_deleted(): void
    {
        $this->signIn();

        $this->post('/admin/servers', $this->server())->assertSessionHasNoErrors()->assertRedirect('/admin/servers');
        $server = VpnServer::sole();
        $this->assertSame([url('flags/id.png'), 'u', 'p', 64], [$server->flag, $server->username, $server->password, strlen($server->slug)]);

        $this->put("/admin/servers/{$server->id}", $this->server(['name' => 'Baru', 'vpn_username' => '']))->assertSessionHasNoErrors();
        $this->assertSame(['Baru', null, $server->slug], [$server->fresh()->name, $server->fresh()->username, $server->fresh()->slug]);

        $this->patchJson("/admin/servers/{$server->id}/status", ['status' => 1])->assertOk()->assertJsonPath('data.status', 1);
        $this->assertTrue($server->fresh()->isPro());

        $this->delete("/admin/servers/{$server->id}");
        $this->assertModelMissing($server);
    }

    public function test_configs_are_checked(): void
    {
        $this->signIn();

        $this->post('/admin/servers', $this->server(['config_udp' => '']))->assertSessionHasErrors('config_udp');
        $this->post('/admin/servers', $this->server(['config_udp' => 'client']))->assertSessionHasErrors('config_udp');
        $this->post('/admin/servers', $this->server(['config_udp' => "proto tcp\nremote 1.1.1.1 443"]))->assertSessionHasErrors('config_udp');
        $this->assertSame(0, VpnServer::count());

        $this->post('/admin/servers', $this->server(['config_udp' => '', 'config_tcp' => "proto tcp\nremote 1.1.1.1 443"]))->assertSessionHasNoErrors();
    }

    public function test_an_unknown_country_needs_its_own_flag(): void
    {
        $this->signIn();

        $this->post('/admin/servers', $this->server(['country' => 'Atlantis']))->assertSessionHasErrors('country');
        $this->post('/admin/servers', $this->server(['country' => 'Atlantis', 'flag' => 'javascript:alert(1)']))->assertSessionHasErrors('flag');
        $this->post('/admin/servers', $this->server(['country' => 'Atlantis', 'flag' => 'https://cdn.test/a.png']))->assertSessionHasNoErrors();
    }

    public function test_the_vpn_password_survives_a_failed_validation(): void
    {
        $this->signIn();

        $this->from('/admin/servers/create')->post('/admin/servers', $this->server(['name' => '', 'vpn_password' => 'rahasia-vpn']));
        $this->get('/admin/servers/create')->assertSee('rahasia-vpn');
    }

    public function test_the_list_can_be_searched_and_filtered(): void
    {
        $this->signIn();
        VpnServer::factory()->create(['name' => 'Alpha', 'config_udp' => "remote 10.9.9.9 1194\n<ca>\nBRAVObase64\n</ca>"]);
        VpnServer::factory()->pro()->create(['name' => 'Bravo']);

        $this->get('/admin/servers?q=bravo')->assertSee('Bravo')->assertDontSee('Alpha');
        $this->get('/admin/servers?q=10.9.9.9')->assertSee('Alpha')->assertDontSee('Bravo');
        $this->get('/admin/servers?tier=pro')->assertSee('Bravo')->assertDontSee('Alpha');
        $this->get('/admin/servers?q=zzz')->assertSee('Tidak ada server yang cocok');
    }

    public function test_duplicating_prefills_the_form(): void
    {
        $this->signIn();
        $server = VpnServer::factory()->create();

        $this->get("/admin/servers/create?from={$server->id}")->assertSee('Isian disalin dari Jakarta 1')->assertSee('vpnpass');
    }

    public function test_the_vpn_account_of_many_servers_can_be_changed_at_once(): void
    {
        $this->signIn();
        [$a, $b, $c] = VpnServer::factory()->count(3)->create();
        $accounts = fn () => VpnServer::orderBy('id')->get()->map(fn ($server) => "$server->username/$server->password")->all();

        $this->get('/admin/servers/credentials')->assertOk()->assertSee('Username sekarang: vpnuser');
        $this->put('/admin/servers/credentials', ['vpn_username' => 'baru'])->assertSessionHasErrors('servers');
        $this->put('/admin/servers/credentials', ['servers' => [$a->id]])->assertSessionHasErrors('vpn_username');
        $this->put('/admin/servers/credentials', ['servers' => [$a->id, 999], 'vpn_username' => 'baru'])->assertSessionHasErrors('servers');
        $this->assertSame(['vpnuser/vpnpass', 'vpnuser/vpnpass', 'vpnuser/vpnpass'], $accounts());

        $this->put('/admin/servers/credentials', ['servers' => [$a->id, $c->id], 'vpn_username' => 'baru', 'vpn_password' => 'rahasia'])
            ->assertSessionHasNoErrors()->assertSessionHas('status', 'Akun VPN di 2 server diperbarui.');
        $this->assertSame(['baru/rahasia', 'vpnuser/vpnpass', 'baru/rahasia'], $accounts());

        $this->put('/admin/servers/credentials', ['servers' => [$a->id, $b->id, $c->id], 'vpn_username' => '', 'vpn_password' => '0']);
        $this->assertSame(['baru/0', 'vpnuser/0', 'baru/0'], $accounts());
    }

    public function test_the_cache_can_be_cleared(): void
    {
        $this->post('/admin/cache/clear')->assertRedirect('/admin/login');

        $this->signIn();
        Artisan::shouldReceive('call')->once()->with('optimize:clear');
        Artisan::shouldReceive('output')->once()->andReturn('cache ... DONE');
        $this->post('/admin/cache/clear')->assertSessionHas('status');

        Artisan::shouldReceive('call')->once()->with('optimize:clear');
        Artisan::shouldReceive('output')->once()->andReturn('cache ... FAIL');
        $this->post('/admin/cache/clear')->assertSessionHas('failed');
    }

    public function test_ad_blockers_do_not_hide_the_ad_id_fields(): void
    {
        $this->signIn();
        $page = $this->get('/admin/preferences')->assertOk();

        foreach (Preferences::AD_SLOTS as $slot) {
            foreach (['', '2'] as $suffix) {
                $page->assertSee("name=\"$slot$suffix\"", false)->assertDontSee("id=\"$slot$suffix\"", false);
            }
        }
    }

    public function test_preferences_are_saved_and_checked(): void
    {
        $this->signIn();
        $unit = 'ca-app-pub-3940256099942544/6300978111';

        $this->put('/admin/preferences', ['show_ads' => 1, 'banner_ad' => $unit, 'banner_ad2' => '/6499/example/banner', 'keywords' => 'vpn'])->assertSessionHasNoErrors();
        $this->assertSame([true, $unit, '/6499/example/banner', false], [Preferences::get('show_ads'), Preferences::get('banner_ad'), Preferences::get('banner_ad2'), Preferences::get('redirect_app')]);

        $this->put('/admin/preferences', ['banner_ad' => 'ca-app-pub-3940256099942544~3347511713'])->assertSessionHasErrors('banner_ad');
        $this->put('/admin/preferences', ['redirect_app' => 1])->assertSessionHasErrors('redirect_url');

        $this->put('/admin/preferences', ['redirect_app' => 1, 'redirect_url' => 'https://example.com', 'banner_ad' => ''])->assertSessionHasNoErrors();
        $this->get('/admin/servers')->assertSee('sedang dialihkan');
        $this->assertNull(Preferences::get('banner_ad'));
    }

    public function test_every_preference_may_be_left_empty(): void
    {
        $this->signIn();
        Preferences::save(['banner_ad' => 'x', 'keywords' => 'vpn', 'redirect_url' => 'https://example.com']);

        $empty = array_fill_keys(['banner_ad', 'interstitial_ad', 'open_ad', 'native_ad', 'rewarded_ad', 'banner_ad2', 'interstitial_ad2', 'open_ad2', 'native_ad2', 'rewarded_ad2', 'redirect_url', 'keywords'], '');
        $this->put('/admin/preferences', [...$empty, 'show_ads' => 1])->assertSessionHasNoErrors();

        $this->assertEquals([...array_fill_keys(array_keys($empty), null), 'show_ads' => true, 'redirect_app' => 'false'], $this->get('/prefrences')->json('data'));
    }

    public function test_a_saved_server_sends_a_flag_url_to_the_app(): void
    {
        $this->signIn();
        $this->post('/admin/servers', $this->server());
        $this->assertSame(url('flags/id.png'), VpnServer::sole()->flag);

        // A countryflags.io address, which no longer loads, is replaced the next time the server is saved.
        VpnServer::sole()->update(['flag' => 'https://www.countryflags.io/ID/flat/64.png']);
        $this->get('/admin/servers/'.VpnServer::sole()->id.'/edit')->assertDontSee('countryflags.io');
        $this->put('/admin/servers/'.VpnServer::sole()->id, $this->server());
        $this->assertSame(url('flags/id.png'), VpnServer::sole()->flag);
    }

    public function test_the_password_can_be_changed(): void
    {
        $user = $this->signIn();

        $this->put('/admin/account', ['current_password' => 'nope', 'password' => 'new-password', 'password_confirmation' => 'new-password'])->assertSessionHasErrors('current_password');
        $this->put('/admin/account', ['current_password' => 'password', 'password' => 'new-password', 'password_confirmation' => 'new-password'])->assertSessionHasNoErrors();
        $this->assertTrue(password_verify('new-password', $user->fresh()->password));
    }

    public function test_the_admin_command_creates_and_resets_accounts(): void
    {
        $this->artisan('admin:create', ['email' => 'a@test.id', '--no-interaction' => true])->assertSuccessful();
        $first = User::sole()->password;
        $this->artisan('admin:create', ['email' => 'a@test.id', '--no-interaction' => true])->assertSuccessful();
        $this->assertNotSame($first, User::sole()->password);
        $this->artisan('admin:create', ['email' => 'bukan-email', '--no-interaction' => true])->assertFailed();
    }
}
