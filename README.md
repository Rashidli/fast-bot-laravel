# fast-bot-laravel

Laravel paketi: [fast-bot](https://github.com/Rashidli/fast-bot) (Umico Business qiymət botu) üçün admin panel, çox hesab dəstəyi, gündəlik toplu endirim və qiymət tarixçəsi.

## Nə edir

- **Hesablar** — bir neçə Umico hesabı (mağaza) admin paneldən əlavə olunur. Login məlumatları bazada şifrələnmiş (`encrypted` cast) saxlanılır və geri göstərilmir.
- **Bot prosesləri** — hər hesab üçün ayrıca pm2 prosesi (`fastbot-<id>`), öz portu (`127.0.0.1:<base_port + n>`) və öz məlumat qovluğu (`<data_root>/<id>`) olur.
- **Gündəlik iş** — `fastbot:daily` gündəlik işi aktiv olan bütün hesablarda toplu endirimi başladır.
- **Admin panel** (`/admin/fast-bot`) — vəziyyət, gündəlik işi yandırıb-söndürmək, "İndi başlat" / "Dayandır", problemli məhsullar, hesabların idarəsi.
- **Açıq səhifə** (`/fast-bot`) — məhsul kodu (SKU) ilə tək məhsulun qiymətini azaltmaq (söndürmək olar).
- **Qiymət tarixçəsi** — botun `price-history.jsonl` faylları `fastbot_price_history` cədvəlinə köçürülür (`account_id` ilə).

## Tələblər

- PHP 8.0+, Laravel 9–11
- Node.js 22+ və pm2 (bot üçün)
- [fast-bot](https://github.com/Rashidli/fast-bot) klonu (`FASTBOT_DATA_DIR` dəstəyi olan versiya)
- İstəyə görə: `spatie/laravel-permission` (icazələr), `laracasts/flash` (bildirişlər)

## Quraşdırma

```bash
composer require rashidli/fast-bot-laravel
php artisan vendor:publish --tag=fastbot-config
php artisan migrate --path=vendor/rashidli/fast-bot-laravel/database/migrations
```

`config/fastbot.php`-də yolları, admin middleware-ni, layout-u və icazələri layihənizə uyğunlaşdırın:

```php
'node' => '/root/.nvm/versions/node/v22.16.0/bin/node',
'pm2'  => '/usr/local/bin/pm2',
'admin' => ['prefix' => 'admin/fast-bot', 'middleware' => ['web', 'auth', 'admin']],
'admin_layout' => 'backend.layouts.app',   // @yield('content') olmalıdır
'permissions' => ['view' => 'fast_bot', 'accounts' => 'fast_bot_accounts'],
```

Spatie icazələrini yaradın (və ya `permissions`-ı `null` edin):

```php
Permission::create(['name' => 'fast_bot']);
Permission::create(['name' => 'fast_bot_accounts']);
```

### Cron (root)

`fastbot:sync-accounts` pm2 proseslərini idarə etdiyi üçün bot proseslərinin sahibi olan istifadəçi (adətən root) ilə işləməlidir.

```cron
# Gündəlik toplu endirim (server UTC-dirsə 05:00 = 09:00 Bakı)
0 5 * * * cd /var/www/app && php artisan fastbot:daily >> /var/log/fastbot-daily.log 2>&1
# Admin paneldəki hesab dəyişikliklərini bot proseslərinə tətbiq et
* * * * * cd /var/www/app && flock -n /tmp/fastbot-sync.lock php artisan fastbot:sync-accounts >> /var/log/fastbot-sync.log 2>&1
# Qiymət tarixçəsini cədvələ köçür
* * * * * cd /var/www/app && php artisan fastbot:import-history >> /var/log/fastbot-history.log 2>&1
```

Admin paneldə saatı göstərmək üçün `.env`: `FASTBOT_DAILY_TIME=09:00`.

### Admin menyu

Paket menyu bəndi əlavə etmir; öz sidebar-ınıza əlavə edin:

```blade
@can('fast_bot')
    <a href="{{ route('admin.fast-bot.index') }}">Fast Bot</a>
@endcan
```

## Əmrlər

| Əmr | Nə edir |
|---|---|
| `fastbot:sync-accounts` | Hesablar üçün `.env` yazır, pm2 proseslərini başladır/restart edir/dayandırır |
| `fastbot:daily` | Gündəlik işi aktiv olan hesablarda `POST /batch` |
| `fastbot:import-history {--from-start}` | `price-history.jsonl` → `fastbot_price_history` |

## View-ları dəyişmək

```bash
php artisan vendor:publish --tag=fastbot-views   # resources/views/vendor/fastbot
```

## Təhlükəsizlik

- Umico login məlumatları yalnız bazada (şifrələnmiş) və `<data_root>/<id>/.env` faylında (0600) olur.
- Bot yalnız `127.0.0.1`-də qulaq asır; hər sorğu hesabın təsadüfi API tokeni ilə göndərilir.
