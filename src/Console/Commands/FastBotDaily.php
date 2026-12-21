<?php

namespace Rashidli\FastBot\Console\Commands;

use Rashidli\FastBot\Models\FastBotAccount;
use Rashidli\FastBot\Services\FastBotClient;
use Illuminate\Console\Command;

/**
 * Gündəlik toplu endirimi başladır (crontab-dan çağırılır).
 * Yalnız admin paneldə gündəlik işi aktiv olan hesablar başladılır.
 */
class FastBotDaily extends Command
{
    protected $signature = 'fastbot:daily';
    protected $description = 'Start the daily Umico batch price reduction for every account enabled in the admin panel';

    public function handle()
    {
        $now = now(config('fastbot.timezone'))->format('Y-m-d H:i');
        $ok = true;

        foreach (FastBotAccount::orderBy('id')->get() as $account) {
            $tag = "[$now] [{$account->name}]";
            if (!$account->active || !$account->daily_enabled) {
                $this->line("$tag Gündəlik iş söndürülüb — başladılmadı");
                continue;
            }
            [$status, $body] = (new FastBotClient($account))->post('/batch');
            if ($status === 202) {
                $this->line("$tag Toplu iş başladı");
            } elseif ($status === 409) {
                // İş artıq gedir və ya bu gün tamamlanıb — təkrar çağırış normaldır
                $this->line("$tag Başladılmadı: " . ($body['error'] ?? 'HTTP 409'));
            } else {
                $ok = false;
                $this->error("$tag Xəta (HTTP $status): " . ($body['error'] ?? json_encode($body)));
            }
        }
        return $ok ? self::SUCCESS : self::FAILURE;
    }
}
