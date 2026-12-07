<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class NewsletterSubscriber extends Model
{
    protected $fillable = [
        'email',
        'status',
        'unsubscribe_token_hash',
        'consented_at',
        'consent_source',
        'ip_address',
        'subscribed_at',
        'unsubscribed_at',
    ];

    protected $hidden = [
        'unsubscribe_token_hash',
    ];

    protected $casts = [
        'consented_at' => 'datetime',
        'subscribed_at' => 'datetime',
        'unsubscribed_at' => 'datetime',
    ];
}
