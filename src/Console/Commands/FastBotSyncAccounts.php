<?php

namespace Rashidli\FastBot\Console\Commands;

use Rashidli\FastBot\Models\FastBotAccount;
use Illuminate\Console\Command;
use Symfony\Component\Process\Process;

/**
 * Admin paneldəki Fast Bot hesablarını bot proseslərinə tətbiq edir. Root crontab-dan hər dəqiqə işləyir.
 *
 * Hər aktiv hesab üçün: <data_root>/<id>/.env yazılır (0600) və pm2-də "fastbot-<id>" prosesi işləyir.
 * - .env dəyişibsə proses restart olunur; istifadəçi adı dəyişibsə köhnə sessiya (auth.json) silinir.
 * - Aktiv olmayan və ya silinmiş hesabın prosesi dayandırılır (məlumat qovluğu saxlanılır).
 * - Hər işləmədə ən çox BİR yeni login tələb edən başlanğıc edilir: Umico/Cloudflare eyni IP-dən
 *   ardıcıl loginləri bloklayır, ona görə yeni hesablar dəqiqələrlə aralıqla qoşulur.
 */
class FastBotSyncAccounts extends Command
{
    protected $signature = 'fastbot:sync-accounts';
    protected $description = 'Apply Fast Bot accounts from the admin panel to bot processes (run as root)';

    private bool $loginStarted = false;
    private bool $pm2Changed = false;

    public function handle()
    {
        if (function_exists('posix_getuid') && posix_getuid() !== 0) {
            $this->error('Bu əmr root kimi işləməlidir (bot faylları və pm2 root-a aiddir)');
            return self::FAILURE;
        }

        $processes = $this->pm2Processes();
        if ($processes === null) {
            return self::FAILURE;
        }

        $activeNames = [];
        foreach (FastBotAccount::orderBy('id')->get() as $account) {
            if ($account->active) {
                $activeNames[] = $account->processName();
            }
            try {
                $account->active
                    ? $this->syncActive($account, $processes[$account->processName()] ?? null)
                    : $this->stop($account->processName(), $processes);
                $this->markSynced($account, null);
            } catch (\Throwable $e) {
                $this->markSynced($account, $e->getMessage());
                $this->error("[{$account->processName()}] " . $e->getMessage());
            }
        }

        // Silinmiş hesabların prosesləri
        foreach (array_keys($processes) as $name) { // (stop() massivdən silir — kopya üzərində dövr)
            if (preg_match('/^fastbot-\d+$/', $name) && !in_array($name, $activeNames, true)) {
                $this->stop($name, $processes);
            }
        }

        if ($this->pm2Changed) {
            $this->pm2(['save']);
        }
        return self::SUCCESS;
    }

    private function syncActive(FastBotAccount $account, ?string $status): void
    {
        $dir = $account->dataDir();
        if (!is_dir($dir) && !mkdir($dir, 0700, true)) {
            throw new \RuntimeException("Qovluq yaradıla bilmədi: $dir");
        }
        $envFile = "$dir/.env";
        $authFile = "$dir/auth.json";
        $desired = $this->envContent($account);
        $current = is_file($envFile) ? file_get_contents($envFile) : null;
        $envChanged = $current !== $desired;

        if ($envChanged) {
            $oldUser = $current !== null && preg_match('/^UMICO_USERNAME=(.*)$/m', $current, $m) ? $m[1] : null;
            $newUser = preg_match('/^UMICO_USERNAME=(.*)$/m', $desired, $m) ? $m[1] : null;
            $needsLogin = $oldUser !== $newUser || !is_file($authFile);
            if ($needsLogin && $this->loginStarted) {
                $this->line("[{$account->processName()}] növbəti dəqiqəyə saxlanıldı (eyni anda bir login)");
                return;
            }
            if ($oldUser !== $newUser && is_file($authFile)) {
                unlink($authFile); // başqa hesabın sessiyası
            }
            $tmp = "$envFile.tmp";
            file_put_contents($tmp, $desired);
            chmod($tmp, 0600);
            rename($tmp, $envFile);
            if ($needsLogin) {
                $this->loginStarted = true;
            }
        }

        if ($status === null) {
            if (!$envChanged && !is_file($authFile)) {
                if ($this->loginStarted) {
                    return;
                }
                $this->loginStarted = true;
            }
            $this->start($account);
        } elseif ($envChanged || $status !== 'online') {
            $this->pm2(['restart', $account->processName()]);
            $this->pm2Changed = true;
            $this->line("[{$account->processName()}] restart edildi");
        }
    }

    private function start(FastBotAccount $account): void
    {
        $code = rtrim(config('fastbot.code_dir'), '/');
        $this->pm2([
            'start', "$code/server.js",
            '--name', $account->processName(),
            '--cwd', $code,
            '--interpreter', config('fastbot.node'),
            '--restart-delay', '30000',
        ], [
            'FASTBOT_DATA_DIR' => $account->dataDir(),
            'TZ' => config('fastbot.timezone'),
            'NODE_ENV' => 'production',
            // Ubuntu 20.04 Playwright 1.66 tərəfindən dəstəklənmir; 22.04 build-i burada işləyir
            'PLAYWRIGHT_HOST_PLATFORM_OVERRIDE' => config('fastbot.playwright_platform') ?: false,
        ]);
        $this->pm2Changed = true;
        $this->line("[{$account->processName()}] başladıldı (port {$account->port})");
    }

    private function stop(string $name, array &$processes): void
    {
        if (isset($processes[$name])) {
            $this->pm2(['delete', $name]);
            unset($processes[$name]);
            $this->pm2Changed = true;
            $this->line("[$name] dayandırıldı");
        }
    }

    private function envContent(FastBotAccount $account): string
    {
        $lines = [
            'UMICO_USERNAME=' . $this->envValue($account->username),
            'UMICO_PASSWORD=' . $this->envValue($account->password),
            'PORT=' . $account->port,
            'HOST=127.0.0.1',
            'API_TOKEN=' . $account->api_token,
            'KEEPALIVE_MINUTES=10',
            'MIN_PRICE=0.01',
            'HEADLESS=true',
        ];
        return "# Admin paneldən avtomatik yaradılır (fastbot:sync-accounts) — əl ilə dəyişməyin\n" . implode("\n", $lines) . "\n";
    }

    /** Node-un .env oxuyucusu üçün dəyəri dırnağa alır: dəyərdə olmayan dırnaq növü seçilir. */
    private function envValue(string $value): string
    {
        if (preg_match('/[\r\n]/', $value)) {
            throw new \RuntimeException('Login məlumatlarında yeni sətir ola bilməz');
        }
        foreach (["'", '"', '`'] as $q) {
            if (strpos($value, $q) === false) {
                return $q . $value . $q;
            }
        }
        throw new \RuntimeException("Login məlumatlarında eyni anda ', \" və ` simvolları ola bilməz");
    }

    private function markSynced(FastBotAccount $account, ?string $error): void
    {
        // updated_at dəyişmədən (admin paneldəki "tətbiq olunur" göstəricisi bunu müqayisə edir)
        $account->timestamps = false;
        $account->synced_at = now();
        $account->sync_error = $error;
        $account->save();
    }

    /** pm2-dəki proseslər: [ad => status]; pm2 işləmirsə null. */
    private function pm2Processes(): ?array
    {
        $out = $this->pm2(['jlist'], [], false);
        $out = (string) $out;
        $start = strpos($out, '['); // pm2 bəzən JSON-dan əvvəl xəbərdarlıq yazır
        $list = $start === false ? null : json_decode(substr($out, $start), true);
        if (!is_array($list)) {
            $this->error('pm2 siyahısı oxunmadı');
            return null;
        }
        $result = [];
        foreach ($list as $p) {
            $result[$p['name']] = $p['pm2_env']['status'] ?? 'unknown';
        }
        return $result;
    }

    private function pm2(array $args, array $env = [], bool $mustSucceed = true): ?string
    {
        $pm2 = config('fastbot.pm2');
        // Symfony Process cari mühiti (Laravel-in .env-i daxil) ötürür; Node-un loadEnvFile mühitdə olan
        // dəyişəni üzərindən yazmır — ona görə botun .env açarları mühitdən silinir (false = sil).
        // Əks halda bütün botlar eyni (Laravel .env-dəki) login məlumatları ilə işləyə bilər.
        foreach (['UMICO_USERNAME', 'UMICO_PASSWORD', 'PORT', 'HOST', 'API_TOKEN', 'KEEPALIVE_MINUTES',
                  'MIN_PRICE', 'HEADLESS', 'BATCH_INTERVAL_SECONDS', 'BATCH_REDUCTION'] as $key) {
            $env[$key] = $env[$key] ?? false;
        }
        $env['PATH'] = dirname($pm2) . ':/usr/local/bin:/usr/bin:/bin';
        $env['HOME'] = $env['HOME'] ?? '/root';
        $process = new Process(array_merge([$pm2], $args), null, $env, null, 60);
        $process->run();
        if (!$process->isSuccessful()) {
            if ($mustSucceed) {
                throw new \RuntimeException('pm2 ' . $args[0] . ' xətası: ' . trim($process->getErrorOutput() ?: $process->getOutput()));
            }
            return null;
        }
        return $process->getOutput();
    }
}
