<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;


class Email extends Model
{
    protected $fillable = [
        'email_account_id',
        'message_id',
        'subject',
        'from',
        'to',
        'cc',
        'bcc',
        'body',
        'has_attachments',
        'sent_at',
        'is_read',
        'folder',
        'starred',
        'snoozed_until',
        'labels',
    ];

    protected $casts = [
        'has_attachments' => 'boolean',
        'is_read' => 'boolean',
        'sent_at' => 'datetime',
        'to' => 'array',
        'cc' => 'array',
        'bcc' => 'array',
        'labels' => 'array',
        'snoozed_until' => 'datetime',
    ];

    public function emailAccount()
    {
        return $this->belongsTo(EmailAccount::class);
    }
    public function getLabelsAttribute($value)
    {
        return json_decode($value, true) ?? [];
    }

    // Mutator to ensure labels are stored as JSON
    public function setLabelsAttribute($value)
    {
        $this->attributes['labels'] = is_array($value) ? json_encode($value) : $value;
    }
}
