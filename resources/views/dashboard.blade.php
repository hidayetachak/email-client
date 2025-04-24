<!-- resources/views/dashboard.blade.php -->
@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
<div class="p-3">
    <h2>Welcome, {{ $user->name }}!</h2>
    
    <div class="row mt-4">
        <div class="col-md-6 col-lg-4 mb-4">
            <div class="card">
                <div class="card-body">
                    <h5 class="card-title">Inbox</h5>
                    <h2 class="display-4">{{ $inboxCount }}</h2>
                    <p class="text-muted">{{ $unreadCount }} unread</p>
                    <a href="{{ route('emails.index', ['folder' => 'inbox']) }}" class="btn btn-primary">Go to Inbox</a>
                </div>
            </div>
        </div>
        
        <div class="col-md-6 col-lg-4 mb-4">
            <div class="card">
                <div class="card-body">
                    <h5 class="card-title">Sent Messages</h5>
                    <h2 class="display-4">{{ $sentCount }}</h2>
                    <p class="text-muted">Messages sent</p>
                    <a href="{{ route('emails.index', ['folder' => 'sent']) }}" class="btn btn-primary">View Sent</a>
                </div>
            </div>
        </div>
        
        <div class="col-md-6 col-lg-4 mb-4">
            <div class="card">
                <div class="card-body">
                    <h5 class="card-title">New Message</h5>
                    <p class="card-text">Compose a new email message</p>
                    <a href="{{ route('emails.compose') }}" class="btn btn-success">
                        <i class="fas fa-pen me-2"></i> Compose
                    </a>
                </div>
            </div>
        </div>
    </div>
    
    <div class="card mt-4">
        <div class="card-header">
            <h5 class="mb-0">Active Email Account</h5>
        </div>
        <div class="card-body">
            <div class="row">
                <div class="col-md-6">
                    <p><strong>Email:</strong> {{ $emailAccount->email }}</p>
                    <p><strong>IMAP Server:</strong> {{ $emailAccount->imap_server }}</p>
                </div>
                <div class="col-md-6">
                    <p><strong>SMTP Server:</strong> {{ $emailAccount->smtp_server }}</p>
                    <a href="{{ route('email-accounts.index') }}" class="btn btn-outline-primary">
                        <i class="fas fa-cog me-2"></i> Manage Email Accounts
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection