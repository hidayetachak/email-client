<?php

namespace App\Http\Controllers;
use App\Models\Email;
use App\Models\EmailAccount;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Webklex\IMAP\Facades\Client;
use Symfony\Component\Mailer\Transport;
use Symfony\Component\Mailer\Mailer;
use Symfony\Component\Mime\Email as SymfonyEmail;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Part\DataPart;
use Symfony\Component\Mime\Part\File;
use Illuminate\Support\Facades\Log;




use Webklex\PHPIMAP\ClientManager;


use Webklex\PHPIMAP\Query\Query;
use Webklex\PHPIMAP\Support\MessageCollection;

class EmailController extends Controller
{
    private function getActiveEmailAccount()
    {
        $user = Auth::user();
        return $user->emailAccounts()->where('is_default', true)->first() 
               ?? $user->emailAccounts()->first();
    }
    private function getSentFolderName($emailAccount)
{
    try {
        $client = Client::make([
            'host' => $emailAccount->imap_server,
            'port' => $emailAccount->imap_port,
            'encryption' => 'ssl',
            'validate_cert' => true,
            'username' => $emailAccount->email,
            'password' => $emailAccount->password,
            'protocol' => 'imap',
            'timeout' => 30,
        ]);

        $client->connect();
        $folders = $client->getFolders();

        $sentFolderNames = [
            'Sent',
            'Sent Items',
            'Sent Messages',
            '[Gmail]/Sent Mail',
            'Gesendet',
        ];

        foreach ($folders as $folder) {
            if (in_array($folder->name, $sentFolderNames, true)) {
                return $folder->name;
            }
        }

        return 'Sent'; // Fallback
    } catch (\Exception $e) {
        Log::error('Failed to detect sent folder:', ['error' => $e->getMessage()]);
        return 'Sent';
    } finally {
        if (isset($client) && $client->isConnected()) {
            $client->disconnect();
        }
    }
}

    public function index(Request $request)
    {
        $emailAccount = $this->getActiveEmailAccount();
        
        if (!$emailAccount) {
            return redirect()->route('email-accounts.create')
                ->with('warning', 'Please add an email account first.');
        }
        
        $folder = $request->query('folder', 'inbox');
        
        // Fetch emails from the database
        $emails = $emailAccount->emails()
            ->where('folder', $folder)
            ->orderBy('sent_at', 'desc')
            ->paginate(20);
            
        return view('emails.index', compact('emails', 'folder', 'emailAccount'));
    }
    public function fetchEmails(Request $request)
{
    $emailAccount = $this->getActiveEmailAccount();

    if (!$emailAccount) {
        return redirect()->route('email-accounts.create')
            ->with('warning', 'Please add an email account first.');
    }

    $folder = strtolower($request->query('folder', 'inbox'));

    // Map application folder names to IMAP folder names
    $folderMap = [
        'inbox' => 'INBOX',
        'sent' => $this->getSentFolderName($emailAccount),
        'trash' => 'Trash',
    ];

    $imapFolder = $folderMap[$folder] ?? strtoupper($folder);

    try {
        $client = Client::make([
            'host' => $emailAccount->imap_server,
            'port' => $emailAccount->imap_port,
            'encryption' => 'ssl',
            'validate_cert' => true,
            'username' => $emailAccount->email,
            'password' => $emailAccount->password,
            'protocol' => 'imap',
            'timeout' => 30,
        ]);

        Log::info('Connecting to IMAP server...');
        $client->connect();

        if (!$client->isConnected()) {
            Log::error('Connection failed for account ID: ' . $emailAccount->id);
            return redirect()->route('emails.index')
                ->with('error', 'Failed to connect to email server');
        }
        Log::info('Successfully connected to IMAP server');

        Log::info('Attempting to select folder:', ['folder' => $imapFolder]);
        $mailbox = $client->getFolder($imapFolder);

        if (!$mailbox) {
            Log::error('Folder not found:', ['folder' => $imapFolder]);
            return redirect()->route('emails.index')
                ->with('error', 'Folder not found: ' . $imapFolder);
        }
        Log::info('Successfully selected folder:', ['folder' => $imapFolder]);

        Log::info('Fetching messages...');
        $messages = $mailbox->query()
            ->all()
            ->setFetchOrder('desc')
            ->limit(20)
            ->get();

        $messageCount = $messages->count();
        Log::info('Message count:', ['folder' => $imapFolder, 'count' => $messageCount]);

        if ($messageCount === 0) {
            Log::info('No messages found in folder:', ['folder' => $imapFolder]);
            return redirect()->route('emails.index', ['folder' => $folder])
                ->with('info', 'No emails found in ' . $imapFolder);
        }

        $processedCount = 0;
        Log::info('Processing messages...');
        foreach ($messages as $message) {
            $exists = $emailAccount->emails()
                ->where('message_id', $message->getMessageId())
                ->exists();

            if (!$exists) {
                $processedCount++;
                $email = new Email([
                    'message_id' => $message->getMessageId(),
                    'subject' => $message->getSubject() ?? '(No Subject)',
                    'from' => $message->getFrom()[0]->mail ?? '',
                    'to' => json_encode($message->getTo() ?? []),
                    'cc' => json_encode($message->getCc() ?? []),
                    'bcc' => json_encode($message->getBcc() ?? []),
                    'body' => $message->getHTMLBody() ?: $message->getTextBody() ?: '',
                    'has_attachments' => count($message->getAttachments()) > 0,
                    'sent_at' => $message->getDate() ?? now(),
                    'is_read' => $message->hasFlag('seen'),
                    'folder' => $folder,
                ]);

                $emailAccount->emails()->save($email);
            }
        }
        Log::info('Processed new emails:', ['count' => $processedCount]);

        return redirect()->route('emails.index', ['folder' => $folder])
            ->with('success', 'Emails fetched successfully.');

    } catch (\Exception $e) {
        Log::error('Email fetch failed:', [
            'error' => $e->getMessage(),
            'trace' => $e->getTraceAsString(),
            'account' => $emailAccount->id ?? null,
        ]);
        return redirect()->route('emails.index')
            ->with('error', 'Failed to fetch emails: ' . $e->getMessage());
    } finally {
        if (isset($client) && $client->isConnected()) {
            $client->disconnect();
            Log::info('Disconnected from IMAP server');
        }
    }
}
                
    
    // public function show(Email $email)
    // {
    //     $this->authorize('view', $email);
        
    //     if (!$email->is_read) {
    //         $email->update(['is_read' => true]);
    //     }
        
    //     return view('emails.show', compact('email'));
    // }
    public function show(Email $email)
{
    $this->authorize('view', $email);

    if (!$email->is_read) {
        $email->update(['is_read' => true]);
    }

    $body = strip_tags($email->body);

    $from = $subject = $messageBody = null;

    // Extract only email from "From:" line
    if (preg_match('/From:.*?([a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,})/', $body, $matches)) {
        $from = trim($matches[1]);
    }

    if (preg_match('/Subject:\s*(.*?)\s*Message Body:/s', $body, $matches)) {
        $subject = trim($matches[1]);
    }

    if (preg_match('/Message Body:\s*(.*?)\s*--/s', $body, $matches)) {
        $messageBody = trim($matches[1]);
    }

    return view('emails.show', compact('email', 'from', 'subject', 'messageBody'));
}

    
    public function compose()
    {
        $emailAccount = $this->getActiveEmailAccount();
        
        if (!$emailAccount) {
            return redirect()->route('email-accounts.create')
                ->with('warning', 'Please add an email account first.');
        }
        
        return view('emails.compose', compact('emailAccount'));
    }

    public function send(Request $request)
    {
        $request->validate([
            'to' => 'required|email',
            'subject' => 'required',
            'body' => 'required',
            'attachments.*' => 'nullable|file|max:10240', // 10MB max for each file
        ]);
        
        $emailAccount = $this->getActiveEmailAccount();
        
        if (!$emailAccount) {
            return redirect()->route('email-accounts.create')
                ->with('warning', 'Please add an email account first.');
        }
        
        try {
            // Create new email
            $email = new SymfonyEmail();
            $email
                ->from(new Address($emailAccount->email))
                ->to(new Address($request->to))
                ->subject($request->subject)
                ->html($request->body);
            
            // Add attachments if any
            if ($request->hasFile('attachments')) {
                foreach ($request->file('attachments') as $file) {
                    $email->addPart(new DataPart(new File($file->getPathname()), $file->getClientOriginalName(), $file->getMimeType()));
                }
            }
            
            // Setup transport
            $transport = Transport::fromDsn("smtp://" . urlencode($emailAccount->email) . ":" . urlencode($emailAccount->password) . "@" . $emailAccount->smtp_server . ":" . $emailAccount->smtp_port);
            
            // Create mailer and send email
            $mailer = new Mailer($transport);
            $mailer->send($email);
            
            // Save to sent folder in database
            $sentEmail = new Email([
                'subject' => $request->subject,
                'from' => $emailAccount->email,
                'to' => json_encode([$request->to]),
                'body' => $request->body,
                'has_attachments' => $request->hasFile('attachments'),
                'sent_at' => now(),
                'is_read' => true,
                'folder' => 'sent',
            ]);
            
            $emailAccount->emails()->save($sentEmail);
            
            return redirect()->route('emails.index', ['folder' => 'sent'])
                ->with('success', 'Email sent successfully.');
        } catch (\Exception $e) {
            return redirect()->back()->withInput()
                ->with('error', 'Failed to send email: ' . $e->getMessage());
        }
    }

    public function reply(Email $email)
    {
        $this->authorize('view', $email);
        
        $emailAccount = $this->getActiveEmailAccount();
        $to = json_decode($email->from);
        $subject = "Re: " . $email->subject;
        $body = "<br><br>On " . $email->sent_at . ", " . $email->from . " wrote:<br>" . $email->body;
        
        return view('emails.compose', compact('emailAccount', 'to', 'subject', 'body'));
    }

    public function forward(Email $email)
    {
        $this->authorize('view', $email);
        
        $emailAccount = $this->getActiveEmailAccount();
        $subject = "Fwd: " . $email->subject;
        $body = "<br><br>---------- Forwarded message ---------<br>From: " . $email->from . "<br>Date: " . $email->sent_at . "<br>Subject: " . $email->subject . "<br><br>" . $email->body;
        
        return view('emails.compose', compact('emailAccount', 'subject', 'body'));
    }

    public function destroy(Email $email)
    {
        $this->authorize('delete', $email);
        
        // In a real app, you might want to move to trash instead of deleting
        $email->update(['folder' => 'trash']);
        
        return redirect()->route('emails.index')
            ->with('success', 'Email moved to trash.');
    }
}