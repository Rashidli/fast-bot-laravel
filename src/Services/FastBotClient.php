<?php

namespace Rashidli\FastBot\Services;

use Rashidli\FastBot\Models\FastBotAccount;
use Illuminate\Support\Facades\Http;

/**
 * Bir Umico hesabının bot prosesi (Node servis) ilə əlaqə.
 * Bot yalnız 127.0.0.1-də qulaq asır; hər sorğuda hesabın API tokeni göndərilir.
 */
class FastBotClient
{
    public function __construct(public FastBotAccount $account)
    {
    }

    public function http(int $timeout = 10)
    {
        return Http::baseUrl($this->account->url())
            ->acceptJson()
            ->timeout($timeout)
            ->withToken($this->account->api_token);
    }

    /** Bot işləmirsə null qaytarır. */
    public function health(): ?array
    {
        try {
            return $this->http(3)->get('/health')->json();
        } catch (\Throwable $e) {
            return null;
        }
    }

    /** Toplu işin vəziyyəti; bot işləmirsə null. */
    public function batch(): ?array
    {
        try {
            return $this->http(5)->get('/batch')->json();
        } catch (\Throwable $e) {
            return null;
        }
    }

    /** Qaytarır: [HTTP status (0 = qoşulmadı), body] */
    public function post(string $path, array $body = [], int $timeout = 15): array
    {
        try {
            $response = $this->http($timeout)->post($path, $body);
            return [$response->status(), $response->json() ?? []];
        } catch (\Throwable $e) {
            return [0, ['success' => false, 'error' => 'Bot servisinə qoşulmaq mümkün olmadı: ' . $e->getMessage()]];
        }
    }
}
