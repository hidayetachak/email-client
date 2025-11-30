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
    $label = $request->query('label');
    $search = $request->query('search');
    $page = $request->query('page', 1); // For infinite scroll
    $perPage = 20000; // Number of emails per load

    Log::info('Active email account', [
        'email_account_id' => $emailAccount->id,
        'email' => $emailAccount->email
    ]);

    $query = $emailAccount->emails();

    // Apply folder or special filters
    if ($folder === 'starred') {
        $query->where('starred', true);
    } elseif ($folder === 'snoozed') {
        $query->where('snoozed_until', '>', now());
    } else {
        $query->where('folder', $folder);
    }

    // Apply label filter
    if ($label) {
        $query->whereJsonContains('labels', $label);
    }

    // Apply search filter
    if ($search) {
        $query->where(function ($q) use ($search) {
            $q->where('subject', 'like', '%' . $search . '%')
              ->orWhere('from', 'like', '%' . $search . '%')
              ->orWhere('to', 'like', '%' . $search . '%')
              ->orWhere('body', 'like', '%' . $search . '%');
        });
    }

    // Calculate offset for infinite scroll
    $offset = ($page - 1) * $perPage;
    $emails = $query->orderBy('sent_at', 'desc')
                   ->skip($offset)
                   ->take($perPage)
                   ->get();

    $unreadCount = $emailAccount->emails()->where('is_read', false)->where('folder', 'inbox')->count();

    // If it's an AJAX request, return JSON
    if ($request->ajax()) {
        return response()->json([
            'emails' => $emails,
            'next_page' => $emails->count() === $perPage ? $page + 1 : null,
        ]);
    }

    // Initial page load
    return view('emails.index', compact('emails', 'folder', 'emailAccount', 'unreadCount'));
}



public function fetchEmails(Request $request)
{
    $emailAccount = $this->getActiveEmailAccount();

    if (!$emailAccount) {
        return $this->handleNoEmailAccount($request);
    }

    $folder = strtolower($request->query('folder', 'inbox'));
    $limit = (int) $request->query('limit', 50);

    // Map application folder names to IMAP folder names
    $folderMap = [
        'inbox' => 'INBOX',
        'sent' => $this->getSentFolderName($emailAccount),
        'trash' => 'Trash',
    ];
    $imapFolder = $folderMap[$folder] ?? strtoupper($folder);

    try {
        // Configure IMAP client
        $client = Client::make([
            'host' => $emailAccount->imap_server,
            'port' => $emailAccount->imap_port,
            'encryption' => 'ssl',
            'validate_cert' => true,
            'username' => $emailAccount->email,
            'password' => $emailAccount->password,
            'protocol' => 'imap',
            'timeout' => 15,
        ]);

        $client->connect();

        if (!$client->isConnected()) {
            Log::error('IMAP connection failed', ['account_id' => $emailAccount->id]);
            return $this->handleConnectionFailure($request);
        }

        // Verify folder exists
        $folders = $client->getFolders();
        $folderNames = array_map(function ($folder) {
            return $folder->name;
        }, $folders->all()); // Convert FolderCollection to array

        if (!in_array($imapFolder, $folderNames)) {
            Log::error('Folder not found', ['folder' => $imapFolder, 'account_id' => $emailAccount->id]);
            return $this->handleFolderNotFound($request, $imapFolder);
        }

        $mailbox = $client->getFolder($imapFolder);

        // Refresh mailbox state
        $client->noop();

        // Fetch recent emails
        $yesterday = now()->subDay()->format('d-M-Y');
        $messages = $mailbox->query()
            ->since($yesterday)
            ->setFetchOrder('desc')
            ->limit($limit)
            ->get();

        $messageCount = $messages->count();

        if ($messageCount === 0) {
            return $this->handleNoEmails($request, $folder);
        }

        // Process messages
        $emailsData = [];
        $newEmails = [];
        $messageIds = [];

        foreach ($messages as $message) {
            $messageIds[] = $message->getMessageId();
        }

        // Check existing emails in database
        $existingEmails = $emailAccount->emails()
            ->whereIn('message_id', $messageIds)
            ->where('folder', $folder)
            ->get()
            ->keyBy('message_id');

        // Process each message
        foreach ($messages as $message) {
            $messageId = $message->getMessageId();

            try {
                if (!isset($existingEmails[$messageId])) {
                    $email = new Email([
                        'message_id' => $messageId,
                        'uid' => $message->getUid(),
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
                        'starred' => $message->hasFlag('flagged'),
                        'labels' => json_encode([]),
                    ]);

                    $emailAccount->emails()->save($email);
                    $newEmails[] = $email;
                    $emailsData[] = $email->toArray();
                } else {
                    $existingEmail = $existingEmails[$messageId];
                    $existingEmail->is_read = $message->hasFlag('seen');
                    $existingEmail->starred = $message->hasFlag('flagged');
                    $existingEmail->save();
                    $emailsData[] = $existingEmail->toArray();
                }
            } catch (\Exception $e) {
                Log::error('Error processing email', [
                    'message_id' => $messageId,
                    'error' => $e->getMessage(),
                ]);
                continue;
            }
        }

        // Log the most recent email's date
        if (!empty($emailsData)) {
            $latestEmail = $emailsData[0];
            Log::info('Latest email fetched', [
                'sent_at' => $latestEmail['sent_at'],
                'subject' => $latestEmail['subject'],
            ]);
        }

        $processedCount = count($newEmails);
        $totalCount = count($emailsData);

        $message = $processedCount > 0
            ? "Found {$processedCount} new emails"
            : ($totalCount > 0 ? "Refreshed {$totalCount} emails" : "No emails found");

        if ($request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => $message,
                'emails' => $emailsData,
                'newCount' => $processedCount,
                'totalCount' => $totalCount,
            ]);
        }

        return redirect()->route('emails.index', ['folder' => $folder])
            ->with('success', $message);

    } catch (\Exception $e) {
        Log::error('Email fetch failed', [
            'error' => $e->getMessage(),
            'trace' => $e->getTraceAsString(),
            'account_id' => $emailAccount->id ?? null,
        ]);

        if ($request->ajax()) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch emails: ' . $e->getMessage(),
            ]);
        }

        return redirect()->route('emails.index')
            ->with('error', 'Failed to fetch emails: ' . $e->getMessage());
    } finally {
        if (isset($client) && $client->isConnected()) {
            $client->disconnect();
        }
    }
}

// Helper methods (unchanged)
private function handleNoEmailAccount(Request $request)
{
    $message = 'Please add an email account first.';
    if ($request->ajax()) {
        return response()->json([
            'success' => false,
            'message' => $message,
        ]);
    }
    return redirect()->route('email-accounts.create')
        ->with('warning', $message);
}

private function handleConnectionFailure(Request $request)
{
    $message = 'Failed to connect to email server';
    if ($request->ajax()) {
        return response()->json([
            'success' => false,
            'message' => $message,
        ]);
    }
    return redirect()->route('emails.index')
        ->with('error', $message);
}

private function handleFolderNotFound(Request $request, string $folder)
{
    $message = 'Folder not found: ' . $folder;
    if ($request->ajax()) {
        return response()->json([
            'success' => false,
            'message' => $message,
        ]);
    }
    return redirect()->route('emails.index')
        ->with('error', $message);
}

private function handleNoEmails(Request $request, string $folder)
{
    $message = 'No emails found in ' . $folder;
    if ($request->ajax()) {
        return response()->json([
            'success' => true,
            'message' => $message,
            'emails' => [],
        ]);
    }
    return redirect()->route('emails.index', ['folder' => $folder])
        ->with('info', $message);
}
    
//     public function show(Email $email)
// {
//     $this->authorize('view', $email);

//     if (!$email->is_read) {
//         $email->update(['is_read' => true]);
//     }

//     $body = strip_tags($email->body);

//     $from = $subject = $messageBody = null;

//     // Extract only email from "From:" line
//     if (preg_match('/From:.*?([a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,})/', $body, $matches)) {
//         $from = trim($matches[1]);
//     }

//     if (preg_match('/Subject:\s*(.*?)\s*Message Body:/s', $body, $matches)) {
//         $subject = trim($matches[1]);
//     }

//     if (preg_match('/Message Body:\s*(.*?)\s*--/s', $body, $matches)) {
//         $messageBody = trim($matches[1]);
//     }

//     return view('emails.show', compact('email', 'from', 'subject', 'messageBody'));
// }
public function show(Email $email)
{
    $this->authorize('view', $email);

    if (!$email->is_read) {
        $email->update(['is_read' => true]);
        $this->markAsReadOnServer($email);
    }

   

    return view('emails.show', compact('email'));
}

    private function markAsReadOnServer(Email $email)
{
    $emailAccount = $email->emailAccount;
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
        $folder = $client->getFolder($email->folder === 'inbox' ? 'INBOX' : strtoupper($email->folder));
        if (!$folder) {
            Log::warning('IMAP folder not found', [
                'email_id' => $email->id,
                'folder' => $email->folder
            ]);
            return;
        }

        // Fetch messages with the given message_id
        $messages = $folder->query()->whereMessageId($email->message_id)->get();
        $message = $messages->first();

        if ($message) {
            $message->setFlag('seen');
            Log::info('IMAP message marked as read', [
                'email_id' => $email->id,
                'message_id' => $email->message_id
            ]);
        } else {
            Log::warning('IMAP message not found', [
                'email_id' => $email->id,
                'message_id' => $email->message_id
            ]);
        }

        $client->disconnect();
    } catch (\Exception $e) {
        Log::error('Failed to mark email as read on server:', [
            'email_id' => $email->id,
            'error' => $e->getMessage(),
            'trace' => $e->getTraceAsString()
        ]);
    }
}

    public function toggleStar(Email $email, Request $request)
{
    $this->authorize('update', $email);

    try {
        $newStarredStatus = !$email->starred;
        $email->update(['starred' => $newStarredStatus]);
        Log::info('Starred status updated', [
            'email_id' => $email->id,
            'starred' => $newStarredStatus
        ]);

        // Sync with IMAP server
        $emailAccount = $email->emailAccount;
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
        $folder = $client->getFolder($email->folder === 'inbox' ? 'INBOX' : strtoupper($email->folder));
        if (!$folder) {
            Log::warning('IMAP folder not found', [
                'email_id' => $email->id,
                'folder' => $email->folder
            ]);
            $client->disconnect();
            return response()->json(['success' => true, 'starred' => $newStarredStatus]);
        }

        // Fetch messages with the given message_id
        $messages = $folder->query()->whereMessageId($email->message_id)->get();
        $message = $messages->first();

        if ($message) {
            if ($newStarredStatus) {
                $message->setFlag('flagged');
            } else {
                $message->removeFlag('flagged');
            }
            Log::info('IMAP flag updated', [
                'email_id' => $email->id,
                'flagged' => $newStarredStatus
            ]);
        } else {
            Log::warning('IMAP message not found', [
                'email_id' => $email->id,
                'message_id' => $email->message_id
            ]);
        }

        $client->disconnect();
        return response()->json(['success' => true, 'starred' => $newStarredStatus]);
    } catch (\Exception $e) {
        Log::error('Failed to toggle star:', [
            'email_id' => $email->id,
            'error' => $e->getMessage(),
            'trace' => $e->getTraceAsString()
        ]);
        return response()->json(['success' => false, 'error' => 'Failed to toggle star'], 500);
    }
}
    public function snooze(Email $email, Request $request)
    {
        $this->authorize('update', $email);

        $request->validate([
            'snooze_until' => 'required|date|after:now',
        ]);

        try {
            $email->update(['snoozed_until' => $request->snooze_until]);

            return response()->json(['success' => true]);
        } catch (\Exception $e) {
            Log::error('Failed to snooze email:', ['error' => $e->getMessage()]);
            return response()->json(['success' => false, 'error' => 'Failed to snooze email'], 500);
        }
    }

    public function toggleLabel(Email $email, Request $request)
    {
        $this->authorize('update', $email);

        $request->validate([
            'label' => 'required|in:important,personal,work',
        ]);

        try {
            $labels = $email->labels ?? [];
            $label = $request->label;

            if (in_array($label, $labels)) {
                $labels = array_diff($labels, [$label]);
            } else {
                $labels[] = $label;
            }

            $email->update(['labels' => array_values($labels)]);

            return response()->json(['success' => true, 'labels' => $email->labels]);
        } catch (\Exception $e) {
            Log::error('Failed to toggle label:', ['error' => $e->getMessage()]);
            return response()->json(['success' => false, 'error' => 'Failed to toggle label'], 500);
        }
    }
    
    public function compose(Request $request)
    {
        $emailAccount = $this->getActiveEmailAccount();
    
        if (!$emailAccount) {
            return redirect()->route('email-accounts.create')
                ->with('warning', 'Please add an email account first.');
        }
    
        $draft = null;
        $to = '';
        $subject = '';
        $body = '';
    
        // Check if editing a draft
        if ($request->has('draft_id')) {
            $draft = $emailAccount->emails()->where('id', $request->draft_id)->where('folder', 'drafts')->first();
            if (!$draft) {
                return redirect()->route('emails.compose')->with('error', 'Draft not found.');
            }
            // Populate fields from draft
            $to = $draft->to ? (json_decode($draft->to)[0] ?? '') : '';
            $subject = $draft->subject ?? '';
            $body = $draft->body ?? '';
        }
    
        // Override with reply/forward data if present
        if ($request->has('to')) {
            $to = $request->input('to');
        }
        if ($request->has('subject')) {
            $subject = $request->input('subject');
        }
        if ($request->has('body')) {
            $body = $request->input('body');
        }
    
        return view('emails.compose', compact('emailAccount', 'draft', 'to', 'subject', 'body'));
    }

    public function send(Request $request)
    {
        $request->validate([
            'to' => 'required|email',
            'subject' => 'required',
            'body' => 'required',
            'attachments.*' => 'nullable|file|max:10240',
            'draft_id' => 'nullable|exists:emails,id',
        ]);
    
        $emailAccount = $this->getActiveEmailAccount();
    
        if (!$emailAccount) {
            return redirect()->route('email-accounts.create')
                ->with('warning', 'Please add an email account first.');
        }
    
        try {
            $email = new SymfonyEmail();
            $email
                ->from(new Address($emailAccount->email))
                ->to(new Address($request->to))
                ->subject($request->subject)
                ->html($request->body);
    
            if ($request->hasFile('attachments')) {
                foreach ($request->file('attachments') as $file) {
                    $email->addPart(new DataPart(new File($file->getPathname()), $file->getClientOriginalName(), $file->getMimeType()));
                }
            }
    
            $transport = Transport::fromDsn("smtp://" . urlencode($emailAccount->email) . ":" . urlencode($emailAccount->password) . "@" . $emailAccount->smtp_server . ":" . $emailAccount->smtp_port);
            $mailer = new Mailer($transport);
            $mailer->send($email);
    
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
    
            // Delete draft if it exists
            if ($request->draft_id) {
                $emailAccount->emails()->where('id', $request->draft_id)->where('folder', 'drafts')->delete();
            }
    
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
    public function saveDraft(Request $request)
{
    $emailAccount = $this->getActiveEmailAccount();

    if (!$emailAccount) {
        return response()->json(['success' => false, 'error' => 'No email account found'], 400);
    }

    $request->validate([
        'to' => 'required|email',
        'subject' => 'nullable|string|max:255',
        'body' => 'nullable|string',
        'draft_id' => 'nullable|integer|exists:emails,id',
    ]);

    try {
        $data = [
            'to' => json_encode([$request->to]), // Ensure array is JSON-encoded
            'subject' => $request->subject,
            'body' => $request->body,
            'folder' => 'drafts',
            'labels' => json_encode($request->input('labels', [])), // Ensure labels is an array and JSON-encoded
            'email_account_id' => $emailAccount->id,
            'is_read' => true,
            'sent_at' => now(),
        ];

        if ($request->draft_id) {
            // Update existing draft
            $email = $emailAccount->emails()->where('id', $request->draft_id)->where('folder', 'drafts')->firstOrFail();
            $email->update($data);
        } else {
            // Create new draft
            $email = $emailAccount->emails()->create($data);
        }

        return response()->json(['success' => true, 'draft_id' => $email->id]);
    } catch (\Exception $e) {
        Log::error('Failed to save draft:', ['error' => $e->getMessage()]);
        return response()->json(['success' => false, 'error' => 'Failed to save draft'], 500);
    }
}
}