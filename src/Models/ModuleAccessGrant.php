<?php

namespace Coolsam\Modules\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class ModuleAccessGrant extends Model
{
    protected $table = 'module_access_grants';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'module_name',
        'grantee_type',
        'grantee_id',
    ];

    public function grantee(): MorphTo
    {
        return $this->morphTo();
    }
}
