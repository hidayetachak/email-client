<!-- resources/views/emails/index.blade.php -->
@extends('layouts.app')

@section('title', ucfirst($folder))

@section('content')
<div class="container-fluid py-3">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h4>{{ ucfirst($folder) }} ({{ $emails->total() }})</h4>
        <div>
            <a href="{{ route('emails.fetch', ['folder' => $folder]) }}" class="btn btn-outline-primary">
                <i class="fas fa-sync-alt me-2"></i> Refresh
            </a>
            @if($folder != 'sent' && $folder != 'drafts')
                <a href="{{ route('emails.compose') }}" class="btn btn-primary ms-2">
                    <i class="fas fa-pen me-2"></i> Compose
                </a>
            @endif
        </div>
    </div>

    @if($emails->isEmpty())
        <div class="alert alert-info">
            <i class="fas fa-info-circle me-2"></i> No emails in {{ $folder }}.
        </div>
    @else
        <div class="card">
            <div class="list-group list-group-flush email-list">
                @foreach($emails as $email)
                    <a href="{{ route('emails.show', $email) }}" class="list-group-item list-group-item-action email-preview {{ $email->is_read ? '' : 'unread' }}">
                        <div class="d-flex justify-content-between align-items-center">
                            <div class="d-flex align-items-center">
                                @if(!$email->is_read)
                                    <span class="me-2 text-primary">
                                        <i class="fas fa-circle" style="font-size: 0.7rem;"></i>
                                    </span>
                                @endif
                                <div>
                                <strong>
                                    {{ $folder == 'sent' ? 'To: ' . (is_array($to = json_decode($email->to, true)) && !empty($to) ? $to[0] : 'Unknown') : $email->from }}
                                </strong>
                                </div>
                            </div>
                            <small class="text-muted">{{ $email->sent_at->format('M d, H:i') }}</small>
                        </div>
                        <div class="d-flex justify-content-between align-items-center mt-1">
                            <div>
                                <div class="fw-bold">{{ strip_tags(mb_decode_mimeheader($email->subject) ?: '(No Subject)') }} </div>
                                <div class="text-truncate text-muted" style="max-width: 600px;">
                                    {{ strip_tags($email->body) }}
                                </div>
                            </div>
                            @if($email->has_attachments)
                                <span class="ms-2">
                                    <i class="fas fa-paperclip"></i>
                                </span>
                            @endif
                        </div>
                    </a>
                @endforeach
            </div>
        </div>

        <div class="mt-4">
            {{ $emails->appends(['folder' => $folder])->links() }}
        </div>
    @endif
</div>
@endsection