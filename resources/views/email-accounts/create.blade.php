<!-- resources/views/email-accounts/create.blade.php -->
@extends('layouts.app')

@section('title', 'Add Email Account')

@section('content')
<div class="container py-4">
    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">Add Email Account</h5>
                </div>
                <div class="card-body">
                    <form method="POST" action="{{ route('email-accounts.store') }}">
                        @csrf
                        <div class="mb-3">
                            <label for="email" class="form-label">Email Address</label>
                            <input type="email" class="form-control @error('email') is-invalid @enderror" id="email" name="email" value="{{ old('email') }}" required>
                            @error('email')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        
                        <div class="mb-3">
                            <label for="password" class="form-label">Email Password</label>
                            <input type="password" class="form-control @error('password') is-invalid @enderror" id="password" name="password" required>
                            @error('password')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                            <div class="form-text">This password is stored securely to access your email account.</div>
                        </div>
                        
                        <div class="row mb-3">
                            <div class="col-md-8">
                                <label for="imap_server" class="form-label">IMAP Server (mail.example.com)</label>
                                <input type="text" class="form-control @error('imap_server') is-invalid @enderror" id="imap_server" name="imap_server" value="{{ old('imap_server') }}" required>
                                @error('imap_server')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-md-4">
                                <label for="imap_port" class="form-label">IMAP Port</label>
                                <input type="number" class="form-control @error('imap_port') is-invalid @enderror" id="imap_port" name="imap_port" value="{{ old('imap_port', 993) }}" required>
                                @error('imap_port')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                        
                        <div class="row mb-3">
                            <div class="col-md-8">
                                <label for="smtp_server" class="form-label">SMTP Server (mail.example.com)</label>
                                <input type="text" class="form-control @error('smtp_server') is-invalid @enderror" id="smtp_server" name="smtp_server" value="{{ old('smtp_server') }}" required>
                                @error('smtp_server')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-md-4">
                                <label for="smtp_port" class="form-label">SMTP Port</label>
                                <input type="number" class="form-control @error('smtp_port') is-invalid @enderror" id="smtp_port" name="smtp_port" value="{{ old('smtp_port', 465) }}" required>
                                @error('smtp_port')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <h6>Common Email Providers</h6>
                            <div class="form-text mb-2">Click to auto-fill server settings:</div>
                            <div class="btn-group" role="group">
                                <button type="button" class="btn btn-outline-secondary btn-sm" onclick="fillGmail()">Gmail</button>
                                <button type="button" class="btn btn-outline-secondary btn-sm" onclick="fillOutlook()">Outlook</button>
                                <button type="button" class="btn btn-outline-secondary btn-sm" onclick="fillYahoo()">Yahoo</button>
                            </div>
                        </div>
                        
                        <div class="d-flex justify-content-between">
                            <a href="{{ route('email-accounts.index') }}" class="btn btn-outline-secondary">Cancel</a>
                            <button type="submit" class="btn btn-primary">Add Account</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

@section('scripts')
<script>
    function fillGmail() {
        document.getElementById('imap_server').value = 'imap.gmail.com';
        document.getElementById('imap_port').value = '993';
        document.getElementById('smtp_server').value = 'smtp.gmail.com';
        document.getElementById('smtp_port').value = '587';
    }
    
    function fillOutlook() {
        document.getElementById('imap_server').value = 'outlook.office365.com';
        document.getElementById('imap_port').value = '993';
        document.getElementById('smtp_server').value = 'smtp.office365.com';
        document.getElementById('smtp_port').value = '587';
    }
    
    function fillYahoo() {
        document.getElementById('imap_server').value = 'imap.mail.yahoo.com';
        document.getElementById('imap_port').value = '993';
        document.getElementById('smtp_server').value = 'smtp.mail.yahoo.com';
        document.getElementById('smtp_port').value = '587';
    }
</script>
@endsection

@endsection