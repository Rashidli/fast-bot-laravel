<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Fast Bot: Umico hesabları. Hər hesab üçün ayrıca bot prosesi işləyir
 * (fastbot:sync-accounts əmri root cron-dan bazaya uyğun qurur).
 */
return new class extends Migration
{
    public function up()
    {
        Schema::create('fastbot_accounts', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->text('username');                 // şifrələnmiş (encrypted cast)
            $table->text('password');                 // şifrələnmiş (encrypted cast)
            $table->text('api_token');                // bot API tokeni, şifrələnmiş
            $table->unsignedInteger('port')->unique();
            $table->boolean('active')->default(true);         // bot prosesi işləsin
            $table->boolean('daily_enabled')->default(false); // gündəlik toplu endirim
            $table->timestamp('credentials_changed_at')->nullable();
            $table->timestamp('synced_at')->nullable();       // sinxronlaşdırma bazadakı vəziyyəti tətbiq edib
            $table->text('sync_error')->nullable();
            $table->timestamps();
        });

        Schema::table('fastbot_price_history', function (Blueprint $table) {
            $table->unsignedBigInteger('account_id')->nullable()->after('id')->index();
        });
    }

    public function down()
    {
        Schema::table('fastbot_price_history', function (Blueprint $table) {
            $table->dropColumn('account_id');
        });
        Schema::dropIfExists('fastbot_accounts');
    }
};
