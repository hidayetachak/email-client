<!-- resources/views/email-accounts/edit.blade.php -->
@extends('layouts.app')

@section('title', 'Edit Email Account')

@section('content')
<div class="container py-4">
    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">Edit Email Account</h5>
                </div>
                <div class="card-body">
                    <form method="POST" action="{{ route('email-accounts.update', $emailAccount) }}">
                        @csrf
                        @method('PUT')
                        
                        <div class="mb-3">
                            <label for="email" class="form-label">Email Address</label>
                            <input type="email" class="form-control @error('email') is-invalid @enderror" id="email" name="email" value="{{ old('email', $emailAccount->email) }}" required>
                            @error('email')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        
                        <div class="mb-3">
                            <label for="password" class="form-label">Email Password</label>
                            <input type="password" class="form-control @error('password') is-invalid @enderror" id="password" name="password">
                            @error('password')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                            <div class="form-text">Leave blank to keep the current password.</div>
                        </div>
                        
                        <div class="row mb-3">
                            <div class="col-md-8">
                                <label for="imap_server" class="form-label">IMAP Server</label>
                                <input type="text" class="form-control @error('imap_server') is-invalid @enderror" id="imap_server" name="imap_server" value="{{ old('imap_server', $emailAccount->imap_server) }}" required>
                                @error('imap_server')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-md-4">
                                <label for="imap_port" class="form-label">IMAP Port</label>
                                <input type="number" class="form-control @error('imap_port') is-invalid @enderror" id="imap_port" name="imap_port" value="{{ old('imap_port', $emailAccount->imap_port) }}" required>
                                @error('imap_port')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                        
                        <div class="row mb-3">
                            <div class="col-md-8">
                                <label for="smtp_server" class="form-label">SMTP Server</label>
                                <input type="text" class="form-control @error('smtp_server') is-invalid @enderror" id="smtp_server" name="smtp_server" value="{{ old('smtp_server', $emailAccount->smtp_server) }}" required>
                                @error('smtp_server')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-md-4">
                                <label for="smtp_port" class="form-label">SMTP Port</label>
                                <input type="number" class="form-control @error('smtp_port') is-invalid @enderror" id="smtp_port" name="smtp_port" value="{{ old('smtp_port', $emailAccount->smtp_port) }}" required>
                                @error('smtp_port')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                        
                        <div class="d-flex justify-content-between">
                            <a href="{{ route('email-accounts.index') }}" class="btn btn-outline-secondary">Cancel</a>
                            <button type="submit" class="btn btn-primary">Update Account</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection