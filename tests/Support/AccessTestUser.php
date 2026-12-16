<?php

namespace Coolsam\Modules\Tests\Support;

use Illuminate\Database\Eloquent\Relations\BelongsToMany;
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

    /**
     * @return BelongsToMany<AccessTestTeam, $this>
     */
    public function teams(): BelongsToMany
    {
        return $this->belongsToMany(AccessTestTeam::class, 'team_user', 'user_id', 'team_id');
    }
}
