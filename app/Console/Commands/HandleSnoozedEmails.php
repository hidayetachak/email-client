<?php

namespace App\Console\Commands;

use App\Models\Email;
use Illuminate\Console\Command;

class HandleSnoozedEmails extends Command
{
    protected $signature = 'emails:handle-snoozed';
    protected $description = 'Move expired snoozed emails back to inbox';

    public function handle()
    {
        $expiredSnoozedEmails = Email::whereNotNull('snoozed_until')
            ->where('snoozed_until', '<=', now())
            ->get();

        foreach ($expiredSnoozedEmails as $email) {
            $email->update([
                'snoozed_until' => null,
                'folder' => 'inbox',
            ]);
            $this->info("Moved email ID {$email->id} back to inbox.");
        }

        $this->info('Snoozed emails processed successfully.');
    }
}