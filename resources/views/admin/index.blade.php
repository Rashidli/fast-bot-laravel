@extends(config('fastbot.admin_layout'))

@section('content')
@php
    $statusLabels = [
        'collecting' => ['Məhsul siyahısı toplanır', 'info'],
        'running'    => ['Gedir', 'primary'],
        'finished'   => ['Bitdi', 'success'],
        'stopped'    => ['Dayandırılıb', 'warning'],
        'failed'     => ['Xəta', 'danger'],
        'superseded' => ['Yeni işlə əvəzlənib', 'secondary'],
        'abandoned'  => ['Yarımçıq qalıb', 'secondary'],
    ];
    $itemLabels = [
        'done'    => 'Azaldıldı',
        'pending' => 'Gözləyir',
        'processing' => 'Emal olunur',
        'skipped' => 'Ötürüldü',
        'failed'  => 'Xəta',
        'unknown' => 'Əl ilə yoxlayın',
    ];
    $fmt = fn ($iso) => $iso ? \Carbon\Carbon::parse($iso)->timezone('Asia/Baku')->format('d.m.Y H:i') : '—';
    $canManage = auth()->user()->can('fast_bot_accounts');
@endphp

<div class="aiz-titlebar text-left mt-2 mb-3">
    <div class="row align-items-center">
        <div class="col-md-8">
            <h1 class="h3">Fast Bot — Umico qiymət botu</h1>
            <p class="text-muted mb-0">
                Bot hər gün Umico-da satışda olan bütün məhsulların endirimli qiymətini 0.01 AZN azaldır (hər 20 saniyədə bir məhsul).
                @if ($dailyTime) Başlama vaxtı: <strong>{{ $dailyTime }}</strong> (Bakı vaxtı). @endif
            </p>
        </div>
        <div class="col-md-4 text-md-right">
            @if ($canManage)
                <a href="{{ route('admin.fast-bot.accounts.create') }}" class="btn btn-primary">+ Hesab əlavə et</a>
            @endif
            <a href="{{ route('admin.fast-bot.index') }}" class="btn btn-soft-secondary">Yenilə</a>
        </div>
    </div>
</div>

@if ($accounts->isEmpty())
    <div class="card"><div class="card-body text-muted">Hələ heç bir Umico hesabı əlavə edilməyib.</div></div>
@endif

@foreach ($accounts as $account)
@php
    $health = $account->health;
    $batch = $account->batch;
    $hasBatch = $batch && !empty($batch['date']);
    $isRunning = $hasBatch && in_array($batch['status'], ['collecting', 'running']);
    $total = $hasBatch ? (int) ($batch['total'] ?? 0) : 0;
    $counts = $hasBatch ? ($batch['counts'] ?? []) : [];
    $processed = $total - ($counts['pending'] ?? 0) - ($counts['processing'] ?? 0);
    $percent = $total > 0 ? round($processed * 100 / $total) : 0;
@endphp
<div class="card">
    <div class="card-header">
        <h5 class="mb-0 h6">
            {{ $account->name }}
            @if (!$account->active)
                <span class="badge badge-inline badge-secondary ml-2">Söndürülüb</span>
            @elseif (!$health)
                <span class="badge badge-inline badge-danger ml-2">Bot işləmir</span>
            @elseif (!empty($health['ok']))
                <span class="badge badge-inline badge-success ml-2">Hazırdır</span>
            @elseif (!empty($health['blockedUntil']))
                <span class="badge badge-inline badge-warning ml-2">Umico limiti — {{ $fmt($health['blockedUntil']) }}-dək</span>
            @else
                <span class="badge badge-inline badge-warning ml-2">Sessiya aktiv deyil</span>
            @endif
            @if ($account->syncPending())
                <span class="badge badge-inline badge-info ml-1">Dəyişiklik tətbiq olunur…</span>
            @endif
        </h5>
        @if ($canManage)
            <a href="{{ route('admin.fast-bot.accounts.edit', $account) }}" class="btn btn-sm btn-soft-primary">Hesabı redaktə et</a>
        @endif
    </div>
    <div class="card-body">
        @if ($account->sync_error)
            <div class="alert alert-danger py-2">Botu qurmaq alınmadı: {{ $account->sync_error }}</div>
        @endif
        @if ($health && empty($health['ok']) && !empty($health['lastError']))
            <div class="alert alert-warning py-2">{{ $health['lastError'] }}</div>
        @endif

        <div class="row">
            {{-- Gündəlik iş --}}
            <div class="col-lg-5 mb-3">
                <h6 class="fs-14">Gündəlik qiymət endirimi</h6>
                <div class="d-flex align-items-center">
                    @if ($account->daily_enabled)
                        <span class="badge badge-inline badge-success mr-3">Aktivdir</span>
                        <form action="{{ route('admin.fast-bot.daily', $account) }}" method="POST"
                              onsubmit="return confirm('{{ addslashes($account->name) }}: gündəlik qiymət endirimi söndürülsün?')">
                            @csrf
                            <input type="hidden" name="enabled" value="0">
                            <button type="submit" class="btn btn-sm btn-danger">Gündəlik işi söndür</button>
                        </form>
                    @else
                        <span class="badge badge-inline badge-secondary mr-3">Söndürülüb</span>
                        <form action="{{ route('admin.fast-bot.daily', $account) }}" method="POST"
                              onsubmit="return confirm('{{ addslashes($account->name) }}: gündəlik qiymət endirimi aktivləşdirilsin?')">
                            @csrf
                            <input type="hidden" name="enabled" value="1">
                            <button type="submit" class="btn btn-sm btn-success">Gündəlik işi aktivləşdir</button>
                        </form>
                    @endif
                </div>
                <small class="text-muted d-block mt-2">
                    Söndürmək yalnız növbəti günlərin işini dayandırır. Gedən işi kəsmək üçün "Dayandır" düyməsindən istifadə edin.
                </small>
                @if ($health)
                    <small class="text-muted d-block mt-2">Son sessiya yoxlaması: {{ $fmt($health['lastCheck'] ?? null) }}</small>
                @endif
            </div>

            {{-- Son toplu iş --}}
            <div class="col-lg-7 mb-3">
                <h6 class="fs-14">Son toplu iş</h6>
                @if (!$hasBatch)
                    <p class="text-muted mb-2">{{ $health ? 'Hələ heç bir toplu iş olmayıb.' : 'Məlumat yoxdur — bot işləmir.' }}</p>
                @else
                    @php [$label, $color] = $statusLabels[$batch['status']] ?? [$batch['status'], 'secondary']; @endphp
                    <p class="mb-2">
                        {{ \Carbon\Carbon::parse($batch['date'])->format('d.m.Y') }} —
                        <span class="badge badge-inline badge-{{ $color }}">{{ $label }}</span>
                        @if (!empty($batch['dryRun']))<span class="badge badge-inline badge-info">Test (dəyişiklik edilmir)</span>
                        @elseif (!empty($batch['test']))<span class="badge badge-inline badge-info">Test</span>@endif
                    </p>
                    @if ($total > 0)
                        <div class="progress mb-2" style="height: 18px;">
                            <div class="progress-bar" role="progressbar" style="width: {{ $percent }}%">{{ $processed }} / {{ $total }}</div>
                        </div>
                    @endif
                    <p class="mb-2">
                        @foreach ($counts as $k => $n)
                            <span class="mr-3">{{ $itemLabels[$k] ?? $k }}: <strong>{{ $n }}</strong></span>
                        @endforeach
                    </p>
                    <p class="mb-2 text-muted">
                        Başladı: {{ $fmt($batch['startedAt'] ?? null) }}
                        @if (!empty($batch['finishedAt'])) · Bitdi: {{ $fmt($batch['finishedAt']) }}@endif
                        @if (!empty($batch['estimatedFinish'])) · Təxmini bitmə: {{ $fmt($batch['estimatedFinish']) }}@endif
                    </p>
                    @if (!empty($batch['error']))<p class="text-danger mb-2">{{ $batch['error'] }}</p>@endif
                @endif

                @if ($isRunning)
                    <form action="{{ route('admin.fast-bot.stop', $account) }}" method="POST" class="d-inline"
                          onsubmit="return confirm('{{ addslashes($account->name) }}: gedən toplu iş dayandırılsın?')">
                        @csrf
                        <button type="submit" class="btn btn-sm btn-warning">Dayandır</button>
                    </form>
                @elseif ($health)
                    <form action="{{ route('admin.fast-bot.start', $account) }}" method="POST" class="d-inline"
                          onsubmit="return confirm('{{ addslashes($account->name) }}: bütün məhsulların qiyməti indi azaldılsın? Bu gün artıq azaldılmış məhsullar ötürüləcək.')">
                        @csrf
                        <button type="submit" class="btn btn-sm btn-primary">İndi başlat</button>
                    </form>
                @endif
            </div>
        </div>

        @if ($hasBatch && !empty($batch['problems']))
            <h6 class="fs-14 mt-2">Diqqət tələb edən məhsullar (son 20)</h6>
            <table class="table aiz-table mb-0">
                <thead>
                    <tr><th>Məhsul kodu</th><th>Status</th><th>Səbəb</th></tr>
                </thead>
                <tbody>
                    @foreach ($batch['problems'] as $p)
                        <tr>
                            <td>{{ $p['sku'] ?: '—' }}</td>
                            <td>{{ $itemLabels[$p['status']] ?? $p['status'] }}</td>
                            <td>{{ $p['error'] ?? '' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            <small class="text-muted">"Əl ilə yoxlayın": "Yadda saxla" basılıb, amma dəyişiklik təsdiqlənməyib — qiyməti Umico panelində yoxlayın.</small>
        @endif
    </div>
</div>
@endforeach
@endsection
