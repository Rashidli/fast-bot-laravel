<?php

namespace Rashidli\FastBot\Http\Controllers;

use Rashidli\FastBot\Models\FastBotAccount;
use Rashidli\FastBot\Services\FastBotClient;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Str;

/**
 * Admin panel: Fast Bot (Umico qiymət botu).
 * - fast_bot icazəsi: hesabların vəziyyəti, gündəlik işi yandırıb-söndürmək, toplu işi başlatmaq/dayandırmaq.
 * - fast_bot_accounts icazəsi: hesabları (login məlumatlarını) əlavə etmək, dəyişmək, silmək.
 *
 * Login məlumatları bazada şifrələnmiş saxlanılır və heç vaxt geri göstərilmir.
 * Dəyişikliklər bot proseslərinə fastbot:sync-accounts (root cron, hər dəqiqə) ilə tətbiq olunur.
 */
class FastBotAdminController extends Controller
{
    public function __construct()
    {
        if ($permission = config('fastbot.permissions.view')) {
            $this->middleware('permission:' . $permission);
        }
        if ($permission = config('fastbot.permissions.accounts')) {
            $this->middleware('permission:' . $permission)->only('create', 'store', 'edit', 'update', 'destroy');
        }
    }

    public function index()
    {
        $accounts = FastBotAccount::orderBy('id')->get()->map(function (FastBotAccount $account) {
            $client = new FastBotClient($account);
            $account->health = $account->active ? $client->health() : null;
            $account->batch = $account->health ? $client->batch() : null;
            return $account;
        });

        return view('fastbot::admin.index', [
            'accounts'  => $accounts,
            'dailyTime' => config('fastbot.daily_time'),
        ]);
    }

    public function toggleDaily(Request $request, FastBotAccount $account)
    {
        $account->daily_enabled = $request->boolean('enabled');
        $account->save();
        $this->notify($account->daily_enabled ? 'Gündəlik qiymət endirimi aktivləşdirildi' : 'Gündəlik qiymət endirimi söndürüldü', 'success');
        return back();
    }

    public function stop(FastBotAccount $account)
    {
        [$status, $body] = (new FastBotClient($account))->post('/batch/stop');
        $status === 200
            ? $this->notify('Bugünkü toplu iş dayandırıldı', 'success')
            : $this->notify($body['error'] ?? 'Toplu işi dayandırmaq mümkün olmadı', 'error');
        return back();
    }

    public function start(FastBotAccount $account)
    {
        [$status, $body] = (new FastBotClient($account))->post('/batch');
        $status === 202
            ? $this->notify('Toplu iş başladı. Bu gün artıq azaldılmış məhsullar ötürüləcək.', 'success')
            : $this->notify($body['error'] ?? 'Toplu işi başlatmaq mümkün olmadı', 'error');
        return back();
    }

    // ---------- Hesablar (login məlumatları) ----------

    public function create()
    {
        return view('fastbot::admin.account_form', ['account' => new FastBotAccount(['active' => true])]);
    }

    public function store(Request $request)
    {
        $account = new FastBotAccount();
        if ($errors = $this->errors($request, $account)) {
            return $this->formWithErrors($request, $account, $errors);
        }
        $data = $request->only('name', 'username', 'password');
        $data['name'] = trim($data['name']);
        $account->fill([
            'name'          => $data['name'],
            'username'      => $data['username'],
            'password'      => $data['password'],
            'active'        => $request->boolean('active'),
            'daily_enabled' => false, // yeni hesabda gündəlik iş əl ilə aktivləşdirilir
            'api_token'     => Str::random(48),
            'port'          => FastBotAccount::nextPort(),
            'credentials_changed_at' => now(),
        ]);
        $account->save();
        $this->notify('Hesab əlavə edildi. Bot 1–2 dəqiqəyə işə düşəcək.', 'success');
        return redirect()->route('admin.fast-bot.index');
    }

    public function edit(FastBotAccount $account)
    {
        return view('fastbot::admin.account_form', ['account' => $account]);
    }

    public function update(Request $request, FastBotAccount $account)
    {
        if ($errors = $this->errors($request, $account)) {
            return $this->formWithErrors($request, $account, $errors);
        }
        $data = $request->only('name', 'username', 'password');
        $account->name = trim($data['name']);
        $account->active = $request->boolean('active');
        if ($data['username'] !== $account->username) {
            $account->username = $data['username'];
            $account->credentials_changed_at = now();
        }
        if (!empty($data['password'])) { // boş = köhnə şifrə qalır
            $account->password = $data['password'];
            $account->credentials_changed_at = now();
        }
        $account->save();
        $this->notify('Hesab yeniləndi. Dəyişiklik 1 dəqiqəyə tətbiq olunacaq.', 'success');
        return redirect()->route('admin.fast-bot.index');
    }

    public function destroy(FastBotAccount $account)
    {
        $account->delete(); // sinxronlaşdırma prosesi dayandırır; tarixçə saxlanılır
        $this->notify('Hesab silindi. Bot 1 dəqiqəyə dayandırılacaq.', 'success');
        return redirect()->route('admin.fast-bot.index');
    }

    /** Laracasts flash() varsa onu, yoxdursa session flash istifadə edir. */
    private function notify(string $message, string $level): void
    {
        if (function_exists('flash')) {
            flash($message)->{$level}();
            return;
        }
        session()->flash('fastbot_' . $level, $message);
    }

    /**
     * Bəzi layihələrdə session flash saxlanmadığı üçün validate() redirect-i xətaları itirir —
     * ona görə yoxlama əl ilə edilir və forma redirect olmadan xətalarla yenidən göstərilir.
     */
    private function errors(Request $request, FastBotAccount $account): array
    {
        $errors = [];
        $name = trim((string) $request->input('name'));
        $username = (string) $request->input('username');
        $password = (string) $request->input('password');
        if ($name === '' || mb_strlen($name) > 100) {
            $errors['name'] = 'Hesabın adını yazın (ən çox 100 simvol).';
        }
        if (trim($username) === '' || mb_strlen($username) > 255 || preg_match('/[\r\n]/', $username)) {
            $errors['username'] = 'İstifadəçi adını yazın.';
        }
        if ($password === '' && !$account->exists) {
            $errors['password'] = 'Şifrəni yazın.';
        } elseif (mb_strlen($password) > 255 || preg_match('/[\r\n]/', $password)) {
            $errors['password'] = 'Şifrə yanlışdır.';
        } elseif (strpos($password, "'") !== false && strpos($password, '"') !== false && strpos($password, '`') !== false) {
            $errors['password'] = "Şifrədə eyni anda ', \" və ` simvolları ola bilməz.";
        }
        return $errors;
    }

    private function formWithErrors(Request $request, FastBotAccount $account, array $errors)
    {
        return response()->view('fastbot::admin.account_form', [
            'account'   => $account,
            'formErrors' => $errors,
            'input'     => $request->only('name', 'username', 'active'),
        ], 422);
    }
}
