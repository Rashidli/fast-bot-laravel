<?php

namespace Rashidli\FastBot\Models;

use Illuminate\Database\Eloquent\Model;

class FastBotPriceHistory extends Model
{
    protected $table = 'fastbot_price_history';

    protected $guarded = ['id'];

    protected $casts = [
        'old_price'    => 'decimal:2',
        'target_price' => 'decimal:2',
        'new_price'    => 'decimal:2',
        'base_price'   => 'decimal:2',
        'changed_at'   => 'datetime',
        'finished_at'  => 'datetime',
    ];

}
