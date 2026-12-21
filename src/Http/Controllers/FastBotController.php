<?php

namespace Rashidli\FastBot\Http\Controllers;

use Rashidli\FastBot\Models\FastBotAccount;
use Rashidli\FastBot\Services\FastBotClient;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/**
 * /fast-bot — Umico qiymət botuna körpü. Hesab seçilir, məhsul kodu (SKU) göndərilir,
 * bot həmin hesabda endirimli qiyməti 0.01 AZN azaldır.
 *
 * Nəticə session flash ilə yox, 10 dəqiqəlik cache açarı (?r=...) ilə ötürülür
 * (bu layihədə POST-dan sonra flash məlumatı saxlanmır).
 */
class FastBotController extends Controller
{
    public function index(Request $request)
    {
        $stored = null;
        $key = $request->query('r');
        if (is_string($key) && preg_match('/^[A-Za-z0-9]{32}$/', $key)) {
            $stored = Cache::get('fastbot:' . $key);
        }

        $accounts = FastBotAccount::where('active', true)->orderBy('id')->get();
        $selected = $accounts->firstWhere('id', $stored['account_id'] ?? null) ?? $accounts->first();

        return response()
            ->view('fastbot::public', [
                'accounts' => $accounts,
                'selected' => $selected,
                'health'   => $selected ? (new FastBotClient($selected))->health() : null,
                'result'   => $stored['result'] ?? null,
                'sku'      => $stored['sku'] ?? null,
                'error'    => $stored['error'] ?? null,
            ])
            ->header('Cache-Control', 'no-store, private')
            ->header('X-Accel-Expires', '0');
    }

    public function submit(Request $request)
    {
        $sku = trim((string) $request->input('sku'));
        $account = FastBotAccount::where('active', true)->find((int) $request->input('account_id'));
        $error = null;
        if (!$account) {
            $error = 'Hesab seçin.';
        } elseif ($sku === '') {
            $error = 'Məhsul kodunu daxil edin.';
        } elseif (strlen($sku) > 64 || !preg_match('/^[A-Za-z0-9._\-]+$/', $sku)) {
            $error = 'Məhsul kodunda yalnız hərf, rəqəm, "-", "_" və "." ola bilər.';
        }

        $result = null;
        if (!$error) {
            // Login lazım olarsa servis 15+ s gözləyə bilər; növbədə başqa sorğular da ola bilər
            [$status, $body] = (new FastBotClient($account))->post('/price', ['sku' => $sku], 90);
            $result = $body ?: ['success' => false, 'error' => "Servisdən gözlənilməz cavab (HTTP $status)"];
            $result['status'] = $status;
        }

        $key = Str::random(32);
        Cache::put('fastbot:' . $key, [
            'result' => $result, 'sku' => $sku, 'error' => $error, 'account_id' => $account?->id,
        ], now()->addMinutes(10));

        return redirect()->route('fast-bot.index', ['r' => $key]);
    }
}
