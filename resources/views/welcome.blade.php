@extends('layouts.app')

@section('title', 'Welcome')

@section('content')
<div class="container py-5">
    <div class="row align-items-center justify-content-center">
        <div class="col-md-6 order-md-2">
            <img src="/api/placeholder/600/400" alt="Email Client" class="img-fluid rounded shadow-lg">
        </div>
        <div class="col-md-6 order-md-1">
            <div class="pe-md-5">
                <h1 class="display-4 fw-bold mb-4">Your Custom Email Client</h1>
                <p class="lead text-muted mb-4">
                    Access your email accounts from anywhere with our secure, easy-to-use web-based email client.
                </p>
                <div class="d-grid gap-3 d-sm-flex">
                    @guest
                        <a href="{{ route('login') }}" class="btn btn-primary btn-lg px-4">Log In</a>
                        <a href="{{ route('register') }}" class="btn btn-outline-secondary btn-lg px-4">Register</a>
                    @else
                        <a href="{{ route('dashboard') }}" class="btn btn-primary btn-lg px-4">Go to Dashboard</a>
                    @endguest
                </div>
            </div>
        </div>
    </div>
    
    <div class="row mt-5 pt-5 text-center">
        <div class="col-12">
            <h2 class="mb-4">Key Features</h2>
        </div>
        <div class="col-md-4 mb-4">
            <div class="card h-100 border-0 shadow-sm">
                <div class="card-body p-4">
                    <div class="feature-icon bg-primary bg-gradient text-white mb-3 rounded-circle d-inline-flex align-items-center justify-content-center" style="width: 60px; height: 60px;">
                        <i class="fas fa-envelope-open fa-2x"></i>
                    </div>
                    <h5>Access Multiple Accounts</h5>
                    <p class="text-muted">Connect to any email provider using IMAP/SMTP settings. Manage all your accounts in one place.</p>
                </div>
            </div>
        </div>
        <div class="col-md-4 mb-4">
            <div class="card h-100 border-0 shadow-sm">
                <div class="card-body p-4">
                    <div class="feature-icon bg-primary bg-gradient text-white mb-3 rounded-circle d-inline-flex align-items-center justify-content-center" style="width: 60px; height: 60px;">
                        <i class="fas fa-lock fa-2x"></i>
                    </div>
                    <h5>Secure & Private</h5>
                    <p class="text-muted">Your email credentials are kept secure. We don't store or read your emails on our servers.</p>
                </div>
            </div>
        </div>
        <div class="col-md-4 mb-4">
            <div class="card h-100 border-0 shadow-sm">
                <div class="card-body p-4">
                    <div class="feature-icon bg-primary bg-gradient text-white mb-3 rounded-circle d-inline-flex align-items-center justify-content-center" style="width: 60px; height: 60px;">
                        <i class="fas fa-paper-plane fa-2x"></i>
                    </div>
                    <h5>Send & Receive Emails</h5>
                    <p class="text-muted">Compose, reply, forward and manage your emails with a clean, intuitive interface.</p>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection