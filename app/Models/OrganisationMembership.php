<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\Pivot;
use Illuminate\Support\Carbon;

/**
 * A user's membership of an organisation.
 *
 * @property int $id
 * @property int $organisation_id
 * @property int $user_id
 * @property bool $is_admin
 * @property bool $can_create_groups Whether the member may create groups (requirement 1.12)
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class OrganisationMembership extends Pivot
{
    /**
     * The table associated with the pivot model.
     *
     * @var string
     */
    protected $table = 'organisation_user';

    /**
     * Indicates if the IDs are auto-incrementing.
     *
     * @var bool
     */
    public $incrementing = true;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_admin' => 'boolean',
            'can_create_groups' => 'boolean',
        ];
    }
}
