<?php

namespace App\Models;

use Database\Factories\TodoLogEntryFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $todo_item_id
 * @property int $user_id
 * @property Carbon $logged_at
 * @property string $log
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['todo_item_id', 'user_id', 'logged_at', 'log'])]
class TodoLogEntry extends Model
{
    /** @use HasFactory<TodoLogEntryFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'logged_at' => 'datetime',
        ];
    }

    /**
     * The todo item this log entry is about.
     *
     * @return BelongsTo<TodoItem, $this>
     */
    public function todoItem(): BelongsTo
    {
        return $this->belongsTo(TodoItem::class);
    }

    /**
     * The user who wrote this log entry.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
