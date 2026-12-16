<?php

namespace Coolsam\Modules\Tests\Support;

use Illuminate\Foundation\Auth\User as Authenticatable;

class AccessTestUser extends Authenticatable
{
    protected $table = 'users';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
    ];
}
