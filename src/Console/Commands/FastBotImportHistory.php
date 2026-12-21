<?php

namespace Rashidli\FastBot\Console\Commands;

use Rashidli\FastBot\Models\FastBotAccount;
use Rashidli\FastBot\Models\FastBotPriceHistory;
use Carbon\Carbon;
use Illuminate\Console\Command;

/**
 * Hər hesabın botunun price-history.jsonl faylındakı yeni sətirləri fastbot_price_history cədvəlinə köçürür.
 * Crontab-dan hər dəqiqə işləyir. Faylda harada qaldığını storage/app/fastbot-history-<hesab id>.offset-də saxlayır;
 * eyni sətir təkrar oxunsa belə nəticə dəyişmir (history_id üzrə birləşdirilir).
 */
class FastBotImportHistory extends Command
{
    protected $signature = 'fastbot:import-history {--from-start : Read the whole file again}';
    protected $description = 'Import Fast Bot price history (price-history.jsonl) into the database';

    private ?int $accountId = null;

    public function handle()
    {
        // Silinmiş hesabların faylları da qovluqda qalır — hamısı oxunur
        foreach (FastBotAccount::orderBy('id')->get() as $account) {
            $this->accountId = $account->id;
            $this->importFile($account->historyFile(), storage_path("app/fastbot-history-{$account->id}.offset"), $account->name);
        }
        return self::SUCCESS;
    }

    private function importFile(string $file, string $offsetFile, string $label): void
    {
        if (!is_file($file)) {
            return; // hələ heç bir dəyişiklik olmayıb
        }

        $size = filesize($file);
        $offset = $this->option('from-start') ? 0 : (int) @file_get_contents($offsetFile);
        if ($offset > $size) {
            $offset = 0; // fayl dəyişdirilib/kəsilib — əvvəldən oxu
        }
        if ($offset === $size) {
            return;
        }

        $fh = fopen($file, 'r');
        fseek($fh, $offset);
        $imported = 0;
        $bad = 0;
        while (($line = fgets($fh)) !== false) {
            if (substr($line, -1) !== "\n") {
                break; // yarımçıq sətir (bot hələ yazır) — növbəti dəfə
            }
            $offset += strlen($line);
            $rec = json_decode($line, true);
            if (!is_array($rec) || empty($rec['id']) || empty($rec['status'])) {
                $bad++;
                continue;
            }
            $this->apply($rec);
            $imported++;
        }
        fclose($fh);
        file_put_contents($offsetFile, (string) $offset);

        if ($imported || $bad) {
            $this->line(now(config('fastbot.timezone'))->format('Y-m-d H:i') . " [$label] Köçürüldü: $imported sətir" . ($bad ? ", oxunmayan: $bad" : ''));
        }
    }

    private function apply(array $rec): void
    {
        $at = isset($rec['at']) ? Carbon::parse($rec['at'])->timezone(config('app.timezone')) : now();
        $row = FastBotPriceHistory::firstOrNew(['history_id' => $rec['id']]);
        $row->account_id = $this->accountId;

        if ($rec['status'] === 'pending') {
            $row->fill([
                'sku'          => (string) ($rec['sku'] ?? ''),
                'offer_id'     => $rec['offerId'] ?? null,
                'name'         => isset($rec['name']) ? mb_substr($rec['name'], 0, 255) : null,
                'old_price'    => $rec['oldPrice'],
                'target_price' => $rec['targetPrice'],
                'base_price'   => $rec['basePrice'] ?? null,
                'source'       => (string) ($rec['source'] ?? 'api'),
                'changed_at'   => $at,
            ]);
            // Nəticə sətri artıq köçürülübsə statusu geri "pending" etmə
            if (!$row->status) {
                $row->status = 'pending';
            }
        } else {
            $row->status = $rec['status'];
            $row->finished_at = $at;
            $row->new_price = $rec['newPrice'] ?? null;
            $row->error = $rec['error'] ?? null;
            if (!$row->exists && !$row->sku) {
                return; // pending sətri olmadan nəticə — gözlənilmir, ötür
            }
        }
        $row->save();
    }
}
