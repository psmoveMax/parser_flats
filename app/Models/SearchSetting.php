<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SearchSetting extends Model
{
    public $incrementing = false;

    public $timestamps = false;

    protected $primaryKey = 'key';

    protected $keyType = 'string';

    protected $fillable = [
        'key',
        'value',
    ];
}
