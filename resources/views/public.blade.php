<!DOCTYPE html>
<html lang="az">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Fast Bot — Umico qiymət botu</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; background: #f4f5f7; color: #1f2328; }
        .wrap { max-width: 520px; margin: 60px auto; padding: 0 16px; }
        .card { background: #fff; border-radius: 12px; box-shadow: 0 1px 3px rgba(0,0,0,.08); padding: 28px; }
        h1 { font-size: 22px; margin: 0 0 4px; }
        .sub { color: #656d76; font-size: 14px; margin: 0 0 22px; }
        label { display: block; font-weight: 600; font-size: 14px; margin-bottom: 6px; }
        .row { display: flex; gap: 8px; }
        input[type=text] { flex: 1; padding: 11px 12px; font-size: 16px; border: 1px solid #d0d7de; border-radius: 8px; }
        input[type=text]:focus { outline: none; border-color: #e62e04; box-shadow: 0 0 0 3px rgba(230,46,4,.15); }
        button { padding: 11px 20px; font-size: 15px; font-weight: 600; color: #fff; background: #e62e04; border: 0; border-radius: 8px; cursor: pointer; }
        button:disabled { opacity: .6; cursor: wait; }
        .alert { margin-top: 18px; padding: 14px 16px; border-radius: 8px; font-size: 14px; line-height: 1.5; }
        .ok { background: #e6f6ec; color: #116329; }
        .err { background: #fdecea; color: #a40e26; }
        .warn { background: #fff4e0; color: #7a4b00; }
        .status { margin-top: 22px; font-size: 13px; color: #656d76; display: flex; align-items: center; gap: 6px; }
        .dot { width: 9px; height: 9px; border-radius: 50%; display: inline-block; }
        .green { background: #1a7f37; } .red { background: #cf222e; } .amber { background: #bf8700; }
        select.account { width: 100%; padding: 10px 12px; font-size: 15px; border: 1px solid #d0d7de; border-radius: 8px; margin-bottom: 14px; background: #fff; }
        .err-field { color: #a40e26; font-size: 13px; margin-top: 6px; }
    </style>
</head>
<body>
<div class="wrap">
    <div class="card">
        <h1>Fast Bot</h1>
        <p class="sub">Məhsul kodunu yazın — Umico-da endirimli qiymət 0.01 AZN azaldılacaq.</p>

        <form method="POST" action="{{ route('fast-bot.submit') }}" onsubmit="this.querySelector('button').disabled=true;this.querySelector('button').innerText='Gözləyin...';">
            @csrf
            @if ($accounts->count() > 1)
                <label for="account_id">Hesab</label>
                <select id="account_id" name="account_id" class="account">
                    @foreach ($accounts as $a)
                        <option value="{{ $a->id }}" @selected($selected && $selected->id === $a->id)>{{ $a->name }}</option>
                    @endforeach
                </select>
            @elseif ($selected)
                <input type="hidden" name="account_id" value="{{ $selected->id }}">
            @endif
            <label for="sku">Məhsul kodu (SKU)</label>
            <div class="row">
                <input type="text" id="sku" name="sku" value="{{ $sku }}" placeholder="məs. NF2043" autocomplete="off" autofocus required>
                <button type="submit">Göndər</button>
            </div>
            @if ($error)<div class="err-field">{{ $error }}</div>@endif
        </form>

        @if ($result)
            @if (!empty($result['success']))
                <div class="alert ok">
                    @if ($accounts->count() > 1 && $selected)<small>{{ $selected->name }}</small><br>@endif
                    <strong>{{ $result['sku'] ?? $sku }}</strong>:
                    @if (!empty($result['changed']))
                        qiymət {{ number_format($result['oldPrice'], 2) }} → <strong>{{ number_format($result['newPrice'], 2) }} AZN</strong> ✅
                    @else
                        qiymət artıq {{ number_format($result['newPrice'] ?? 0, 2) }} AZN-dir, dəyişiklik edilmədi.
                    @endif
                    @isset($result['ms'])<br><small>{{ number_format($result['ms'] / 1000, 1) }} s</small>@endisset
                </div>
            @elseif (!empty($result['maybeChanged']))
                <div class="alert warn">
                    <strong>Diqqət:</strong> {{ $result['error'] ?? '' }}<br>
                    Qiymət dəyişmiş ola bilər — yenidən göndərməzdən əvvəl Umico panelində yoxlayın (əks halda qiymət iki dəfə azala bilər).
                </div>
            @else
                <div class="alert err">
                    <strong>Xəta:</strong> {{ $result['error'] ?? 'Naməlum xəta' }}
                    @if (($result['status'] ?? null) === 503)<br>Cloudflare limiti — 20+ dəqiqə gözləyin.@endif
                </div>
            @endif
        @endif

        <div class="status">
            @if (!$health)
                <span class="dot red"></span> Bot servisi işləmir
            @elseif (!empty($health['ok']))
                <span class="dot green"></span> Bot hazırdır
                @if (!empty($health['processed'])) · {{ $health['processed'] }} əməliyyat @endif
            @elseif (!empty($health['blockedUntil']))
                <span class="dot amber"></span> Cloudflare limiti: {{ \Carbon\Carbon::parse($health['blockedUntil'])->timezone('Asia/Baku')->format('H:i') }}-dək gözləyin
            @else
                <span class="dot amber"></span> Bot sessiyası aktiv deyil{{ !empty($health['lastError']) ? ': '.$health['lastError'] : '' }}
            @endif
        </div>
    </div>
</div>
</body>
</html>
