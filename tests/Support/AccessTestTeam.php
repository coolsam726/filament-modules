<?php

namespace Coolsam\Modules\Tests\Support;

use Illuminate\Database\Eloquent\Model;

class AccessTestTeam extends Model
{
    protected $table = 'teams';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'name',
    ];
}
