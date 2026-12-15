<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** A provider event already handled, so a repeat delivery does nothing. */
class WebhookEvent extends Model
{
    protected $fillable = ['provider', 'event_id', 'type'];
}
