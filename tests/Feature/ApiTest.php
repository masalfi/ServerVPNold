<?php

namespace Tests\Feature;

use App\Models\VpnServer;
use App\Support\Preferences;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Released apps depend on these responses. They match the Laravel 8 version, except for the two
 * cases the current app cannot handle: a null config, and /pro ids that differ from the detail id.
 */
class ApiTest extends TestCase
{
    use RefreshDatabase;

    private const BOTH = [
        'config_udp' => "client\nproto udp\nremote 10.0.0.1 1194 \nverb 3",
        'config_tcp' => "client\nproto tcp\nremote 10.0.0.1 443 \nverb 3",
    ];

    private function listed(array $overrides): array
    {
        return [
            'id' => 'abc443tcp', 'name' => 'Jakarta 1', 'flag' => 'id', 'country' => 'Indonesia', 'slug' => 'abc', 'status' => 0,
            'created_at' => '2026-01-02T03:04:05.000000Z', 'updated_at' => '2026-01-02T03:04:05.000000Z',
            'server_ip' => '10.0.0.1', 'port' => '443', 'protocol' => 'tcp',
            ...$overrides,
        ];
    }

    private function seedBoth(array $attributes = []): void
    {
        $this->travelTo('2026-01-02 03:04:05', fn () => VpnServer::factory()->create([...self::BOTH, ...$attributes])->forceFill(['slug' => 'abc'])->save());
    }

    public function test_the_root_is_unchanged(): void
    {
        $this->assertSame('endpoint', $this->get('/api')->assertOk()->getContent());
        $this->assertSame('endpoint', $this->get('/')->assertOk()->getContent());
    }

    public function test_a_server_is_listed_once_per_protocol(): void
    {
        $this->seedBoth();

        $tcp = $this->listed([]);
        $udp = $this->listed(['port' => '1194', 'protocol' => 'udp']);

        $this->get('/api/allservers')->assertOk()->assertExactJson([
            'success' => true, 'message' => 'All Servers loaded', 'data' => [['id' => 'abc443udp'] + $udp, $tcp],
        ]);
        $this->get('/api/allservers/free')->assertExactJson([
            'success' => true, 'message' => 'All Servers loaded', 'data' => [['id' => 'abc1194udp'] + $udp, $tcp],
        ]);
        $this->get('/api/allservers/pro')->assertExactJson(['success' => true, 'message' => 'All Servers loaded', 'data' => []]);
    }

    public function test_free_and_pro_lists_are_separate(): void
    {
        VpnServer::factory()->pro()->create(['name' => 'Paid']);
        VpnServer::factory()->create(['name' => 'Free']);

        $this->assertSame(['Free'], $this->get('/api/allservers/free')->json('data.*.name'));
        $this->assertSame(['Paid'], $this->get('/api/allservers/pro')->json('data.*.name'));
        $this->assertSame(['Free', 'Paid'], $this->get('/api/allservers')->json('data.*.name'));
    }

    public function test_lists_are_paginated_only_when_a_page_is_requested(): void
    {
        VpnServer::factory()->count(12)->create();

        $this->assertCount(12, $this->get('/api/allservers/free')->json('data'));
        $this->assertCount(10, $this->get('/api/allservers/free?page=1')->json('data'));
        $this->assertCount(2, $this->get('/api/allservers/free?page=2')->json('data'));
        $this->assertSame([], $this->get('/api/allservers/free?page=3')->json('data'));
    }

    public function test_detail_returns_the_config_and_credentials(): void
    {
        $this->seedBoth();
        $secrets = ['username' => 'vpnuser', 'password' => 'vpnpass'];

        $this->get('/api/detail/abc?protocol=tcp')->assertOk()->assertExactJson([
            'success' => true, 'message' => 'Success load VPN Detail',
            'data' => $this->listed([...$secrets, 'config' => self::BOTH['config_tcp']]),
        ]);

        $udp = $this->listed([...$secrets, 'id' => 'abc1194udp', 'port' => '1194', 'protocol' => 'udp', 'config' => self::BOTH['config_udp']]);
        $this->get('/api/detail/abc')->assertExactJson(['success' => true, 'message' => 'Success load VPN Detail', 'data' => $udp]);
        $this->get('/api/detail/random')->assertExactJson(['success' => true, 'message' => 'Berhasil mendapatkan random VPN', 'data' => $udp]);
    }

    public function test_detail_falls_back_to_the_protocol_the_server_has(): void
    {
        VpnServer::factory()->tcpOnly()->create()->forceFill(['slug' => 'abc'])->save();

        foreach (['/api/detail/random', '/api/detail/abc?protocol=udp'] as $path) {
            $data = $this->get($path)->json('data');
            $this->assertSame(['abc443tcp', 'tcp', '443'], [$data['id'], $data['protocol'], $data['port']]);
            $this->assertStringContainsString('remote 10.0.0.2 443', $data['config']);
        }
    }

    public function test_free_and_pro_ids_match_the_detail_id(): void
    {
        $this->seedBoth();

        foreach ([VpnServer::FREE => 'free', VpnServer::PRO => 'pro'] as $status => $list) {
            VpnServer::query()->update(['status' => $status]);
            foreach ($this->get("/api/allservers/$list")->json('data') as $entry) {
                $this->assertSame($entry['id'], $this->get("/api/detail/abc?protocol={$entry['protocol']}")->json('data.id'));
            }
        }
    }

    public function test_missing_servers_are_reported_without_an_error_status(): void
    {
        VpnServer::factory()->pro()->create();

        $this->get('/api/detail/nope')->assertOk()->assertExactJson(['success' => false, 'message' => 'VPN is not valid', 'data' => null]);
        $this->get('/api/detail/random')->assertOk()->assertExactJson(['success' => false, 'message' => 'There is no data', 'data' => null]);
    }

    public function test_flags_are_sent_exactly_as_stored(): void
    {
        foreach (['russia', 'https://cdn.test/a.png', 'https://www.countryflags.io/ID/flat/64.png'] as $flag) {
            VpnServer::query()->delete();
            VpnServer::factory()->create(['flag' => $flag]);
            $this->assertSame($flag, $this->get('/api/allservers')->json('data.0.flag'));
        }
    }

    public function test_unset_preferences_are_null(): void
    {
        $slots = ['banner_ad', 'interstitial_ad', 'open_ad', 'native_ad', 'rewarded_ad', 'banner_ad2', 'interstitial_ad2', 'open_ad2', 'native_ad2', 'rewarded_ad2'];
        $data = ['show_ads' => true, ...array_fill_keys($slots, null), 'redirect_app' => 'false', 'redirect_url' => null, 'keywords' => null];

        foreach (['/prefrences', '/api/prefrences', '/api/preference'] as $path) {
            $this->assertSame($data, $this->get($path)->assertOk()->assertJson(['success' => true])->json('data'));
        }
    }

    public function test_saved_preferences_have_the_types_the_app_expects(): void
    {
        Preferences::save(['banner_ad' => 'ca-app-pub-1', 'redirect_app' => true, 'redirect_url' => 'https://example.com', 'keywords' => 'a, b']);

        $data = $this->get('/prefrences')->json('data');

        $this->assertSame([true, 'ca-app-pub-1', 'true', 'https://example.com', 'a, b'], [$data['show_ads'], $data['banner_ad'], $data['redirect_app'], $data['redirect_url'], $data['keywords']]);
    }

    public function test_turning_ads_off_withholds_every_ad_id(): void
    {
        Preferences::save(['show_ads' => false, 'banner_ad' => 'x', 'open_ad2' => 'y']);

        $data = $this->get('/prefrences')->json('data');

        $this->assertSame([false, null, null], [$data['show_ads'], $data['banner_ad'], $data['open_ad2']]);
    }
}
