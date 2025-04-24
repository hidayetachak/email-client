<!-- resources/views/email-accounts/index.blade.php -->
@extends('layouts.app')

@section('title', 'Email Accounts')

@section('content')
<div class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2>Email Accounts</h2>
        <a href="{{ route('email-accounts.create') }}" class="btn btn-primary">
            <i class="fas fa-plus me-2"></i> Add Email Account
        </a>
    </div>

    @if($emailAccounts->isEmpty())
        <div class="alert alert-info">
            <i class="fas fa-info-circle me-2"></i> You don't have any email accounts yet. Add one to get started.
        </div>
    @else
        <div class="table-responsive">
            <table class="table table-striped table-hover">
                <thead>
                    <tr>
                        <th>Default</th>
                        <th>Email</th>
                        <th>IMAP Server</th>
                        <th>SMTP Server</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($emailAccounts as $account)
                    <tr>
                        <td>
                            @if($account->is_default)
                                <span class="badge bg-success">Default</span>
                            @else
                                <form method="POST" action="{{ route('email-accounts.set-default', $account) }}">
                                    @csrf
                                    <button type="submit" class="btn btn-sm btn-outline-secondary">Set Default</button>
                                </form>
                            @endif
                        </td>
                        <td>{{ $account->email }}</td>
                        <td>{{ $account->imap_server }}:{{ $account->imap_port }}</td>
                        <td>{{ $account->smtp_server }}:{{ $account->smtp_port }}</td>
                        <td>
                            <div class="btn-group" role="group">
                                <a href="{{ route('email-accounts.edit', $account) }}" class="btn btn-sm btn-outline-primary">
                                    <i class="fas fa-edit"></i>
                                </a>
                                <form method="POST" action="{{ route('email-accounts.destroy', $account) }}" onsubmit="return confirm('Are you sure you want to delete this account?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-danger">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>
@endsection