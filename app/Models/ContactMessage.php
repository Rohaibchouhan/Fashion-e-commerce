<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ContactMessage extends Model
{
    protected $fillable = [
        'ticket_number',
        'name',
        'email',
        'order_number',
        'topic',
        'message',
        'status',
        'admin_notes',
        'resolved_by',
        'resolved_at',
        'ip_address',
        'user_agent',
    ];

    protected $casts = [
        'resolved_at' => 'datetime',
    ];

    public function resolvedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'resolved_by');
    }

    public function replies(): HasMany
    {
        return $this->hasMany(ContactReply::class, 'contact_message_id')->orderBy('created_at', 'asc');
    }
}
