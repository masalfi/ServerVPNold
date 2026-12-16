<?php

namespace App\Models;

use App\Support\HostResolver;
use App\Support\OvpnConfig;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class VpnServer extends Model
{
    use HasFactory;

    public const FREE = 0;

    public const PRO = 1;

    protected $table = 'vpnserver';

    protected $fillable = [
        'name', 'country', 'flag', 'status', 'username', 'password', 'config_udp', 'config_tcp',
    ];

    // toArray() is the API response. Changing these two lists changes what the app receives.
    protected $hidden = ['config_udp', 'config_tcp', 'username', 'password'];

    protected $appends = ['server_ip'];

    protected function casts(): array
    {
        return ['status' => 'integer'];
    }

    protected static function booted(): void
    {
        static::creating(fn (self $server) => $server->slug ??= Str::random(64));
    }

    public function getServerIpAttribute(): ?string
    {
        $host = self::remote($this->config_udp ?? $this->config_tcp)[0] ?? null;

        return $host ? HostResolver::ip($host) : null;
    }

    public function getTcpPortAttribute(): ?string
    {
        return self::remote($this->config_tcp)[1] ?? null;
    }

    public function getUdpPortAttribute(): ?string
    {
        return self::remote($this->config_udp)[1] ?? null;
    }

    /**
     * The original API parsing, kept so responses stay identical. The admin panel uses OvpnConfig.
     *
     * @return list<string>
     */
    private static function remote(?string $config): array
    {
        return preg_match('/(?<=remote)\s.+\s/', $config ?? '', $match) ? explode(' ', trim($match[0])) : [];
    }

    public function isPro(): bool
    {
        return $this->status === self::PRO;
    }

    /** @return list<string> */
    public function protocols(): array
    {
        return array_values(array_filter(['udp', 'tcp'], fn ($protocol) => filled($this->{"config_$protocol"})));
    }

    public function endpoint(string $protocol): ?OvpnConfig
    {
        return OvpnConfig::parse($this->{"config_$protocol"});
    }
}
