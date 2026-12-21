<?php

namespace Rashidli\FastBot\Models;

use Illuminate\Database\Eloquent\Model;

class FastBotAccount extends Model
{
    protected $table = 'fastbot_accounts';

    protected $guarded = ['id'];

    protected $hidden = ['username', 'password', 'api_token'];

    protected $casts = [
        'username'               => 'encrypted',
        'password'               => 'encrypted',
        'api_token'              => 'encrypted',
        'active'                 => 'boolean',
        'daily_enabled'          => 'boolean',
        'credentials_changed_at' => 'datetime',
        'synced_at'              => 'datetime',
    ];

    /** Botun məlumat qovluğu (.env, auth.json, batch-state.json, price-history.jsonl) */
    public function dataDir(): string
    {
        return rtrim(config('fastbot.data_root'), '/') . '/' . $this->id;
    }

    public function historyFile(): string
    {
        return $this->dataDir() . '/price-history.jsonl';
    }

    public function processName(): string
    {
        return 'fastbot-' . $this->id;
    }

    public function url(): string
    {
        return 'http://127.0.0.1:' . $this->port;
    }

    /** Admin paneldə dəyişiklik edilib, amma sinxronlaşdırma hələ tətbiq etməyib */
    public function syncPending(): bool
    {
        return !$this->synced_at || $this->updated_at->gt($this->synced_at);
    }

    public static function nextPort(): int
    {
        $base = (int) config('fastbot.base_port', 3100);
        $max = static::max('port');
        return $max ? max($max + 1, $base) : $base;
    }
}
