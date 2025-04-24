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
    ];

    protected $casts = [
        'has_attachments' => 'boolean',
        'is_read' => 'boolean',
        'sent_at' => 'datetime',
    ];

    public function emailAccount()
    {
        return $this->belongsTo(EmailAccount::class);
    }
}
