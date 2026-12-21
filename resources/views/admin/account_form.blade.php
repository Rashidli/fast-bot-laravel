@extends(config('fastbot.admin_layout'))

@section('content')
@php
    $formErrors = $formErrors ?? [];
    $input = $input ?? null;
    $isNew = !$account->exists;
    $name = $input['name'] ?? $account->name;
    // Mövcud istifadəçi adı formada göstərilir (şifrə heç vaxt göstərilmir)
    $username = $input['username'] ?? ($isNew ? '' : $account->username);
    $active = $input !== null ? !empty($input['active']) : $account->active;
@endphp

<div class="aiz-titlebar text-left mt-2 mb-3">
    <h1 class="h3">{{ $isNew ? 'Yeni Umico hesabı' : 'Hesabı redaktə et: ' . $account->name }}</h1>
</div>

<div class="row">
    <div class="col-lg-7">
        <div class="card">
            <div class="card-body">
                <form method="POST" autocomplete="off"
                      action="{{ $isNew ? route('admin.fast-bot.accounts.store') : route('admin.fast-bot.accounts.update', $account) }}">
                    @csrf
                    <div class="form-group">
                        <label>Hesabın adı <span class="text-danger">*</span></label>
                        <input type="text" name="name" class="form-control @isset($formErrors['name']) is-invalid @endisset"
                               value="{{ $name }}" placeholder="məs. Niferty" maxlength="100" required>
                        <small class="text-muted">Yalnız admin paneldə və /fast-bot səhifəsində görünür.</small>
                        @isset($formErrors['name'])<div class="invalid-feedback">{{ $formErrors['name'] }}</div>@endisset
                    </div>
                    <div class="form-group">
                        <label>Umico Business istifadəçi adı <span class="text-danger">*</span></label>
                        <input type="text" name="username" class="form-control @isset($formErrors['username']) is-invalid @endisset"
                               value="{{ $username }}" autocomplete="off" required>
                        @isset($formErrors['username'])<div class="invalid-feedback">{{ $formErrors['username'] }}</div>@endisset
                    </div>
                    <div class="form-group">
                        <label>Şifrə @if ($isNew)<span class="text-danger">*</span>@endif</label>
                        <input type="password" name="password" class="form-control @isset($formErrors['password']) is-invalid @endisset"
                               autocomplete="new-password" @if ($isNew) required @endif
                               placeholder="{{ $isNew ? '' : 'Dəyişmək istəmirsinizsə boş saxlayın' }}">
                        <small class="text-muted">Şifrə bazada şifrələnmiş saxlanılır və bir daha göstərilmir.</small>
                        @isset($formErrors['password'])<div class="invalid-feedback">{{ $formErrors['password'] }}</div>@endisset
                    </div>
                    <div class="form-group">
                        <label class="aiz-checkbox">
                            <input type="checkbox" name="active" value="1" @checked($active)>
                            <span class="aiz-square-check"></span>
                            Bot işləsin
                        </label>
                        <small class="text-muted d-block">Söndürülsə, bu hesabın botu dayandırılır (gündəlik iş də işləmir).</small>
                    </div>
                    @if ($isNew)
                        <div class="alert alert-info py-2">
                            Saxladıqdan sonra bot 1–2 dəqiqəyə işə düşüb Umico-ya daxil olacaq.
                            Gündəlik endirim yeni hesabda <strong>söndürülmüş</strong> olur — Fast Bot səhifəsindən aktivləşdirin.
                        </div>
                    @endif
                    <button type="submit" class="btn btn-primary">Yadda saxla</button>
                    <a href="{{ route('admin.fast-bot.index') }}" class="btn btn-soft-secondary">Ləğv et</a>
                </form>
            </div>
        </div>

        @unless ($isNew)
            <div class="card border-danger">
                <div class="card-body">
                    <h6 class="text-danger">Hesabı sil</h6>
                    <p class="text-muted mb-3">Bot dayandırılır və login məlumatları silinir. Qiymət tarixçəsi saxlanılır.</p>
                    <form method="POST" action="{{ route('admin.fast-bot.accounts.destroy', $account) }}"
                          onsubmit="return confirm('{{ addslashes($account->name) }} hesabı silinsin? Bot dayandırılacaq.')">
                        @csrf
                        <button type="submit" class="btn btn-sm btn-danger">Hesabı sil</button>
                    </form>
                </div>
            </div>
        @endunless
    </div>
</div>
@endsection
