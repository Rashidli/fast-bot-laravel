<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Fast Bot qiymət tarixçəsi: botun /var/www/fast-bot/price-history.jsonl faylından
 * fastbot:import-history əmri ilə köçürülür.
 */
return new class extends Migration
{
    public function up()
    {
        Schema::create('fastbot_price_history', function (Blueprint $table) {
            $table->id();
            $table->string('history_id', 64)->unique();   // botun yazdığı id (pending + nəticə sətrini birləşdirir)
            $table->string('sku', 64)->index();
            $table->unsignedBigInteger('offer_id')->nullable();
            $table->string('name')->nullable();
            $table->decimal('old_price', 10, 2);           // saxlamadan ƏVVƏL oxunmuş endirimli qiymət
            $table->decimal('target_price', 10, 2);
            $table->decimal('new_price', 10, 2)->nullable(); // serverdə təsdiqlənmiş qiymət
            $table->decimal('base_price', 10, 2)->nullable();
            $table->string('source', 16);                  // batch | api | cli
            $table->string('status', 16)->index();         // pending | confirmed | unknown | failed
            $table->text('error')->nullable();
            $table->timestamp('changed_at')->index();      // pending sətrinin vaxtı
            $table->timestamp('finished_at')->nullable();
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('fastbot_price_history');
    }
};
