<!-- resources/views/emails/show.blade.php -->
@extends('layouts.app')

@section('title', $email->subject)

@section('content')
<div class="container-fluid py-3">
    <div class="card">
        <div class="card-header bg-white">
            <div class="d-flex justify-content-between align-items-center">
            <h5 class="mb-0">{{ strip_tags(mb_decode_mimeheader($email->subject) ?: '(No Subject)') }}</h5>
                <div>
                    <a href="{{ route('emails.index', ['folder' => $email->folder]) }}" class="btn btn-sm btn-outline-secondary">
                        <i class="fas fa-arrow-left me-1"></i> Back
                    </a>
                    <div class="btn-group ms-2">
                        <a href="{{ route('emails.reply', $email) }}" class="btn btn-sm btn-outline-primary">
                            <i class="fas fa-reply"></i> Reply
                        </a>
                        <a href="{{ route('emails.forward', $email) }}" class="btn btn-sm btn-outline-primary">
                            <i class="fas fa-share"></i> Forward
                        </a>
                        <form method="POST" action="{{ route('emails.destroy', $email) }}" class="d-inline" onsubmit="return confirm('Move this email to trash?');">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-sm btn-outline-danger">
                                <i class="fas fa-trash"></i>
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
        <div class="card-body">
            <div class="email-header mb-4">
                <div class="d-flex align-items-center">
                    <div class="rounded-circle bg-secondary text-white d-flex align-items-center justify-content-center me-3" style="width: 40px; height: 40px;">
                        <span>{{ strtoupper(substr($email->from, 0, 1)) }}</span>
                    </div>
                    <div>
                        <div class="fw-bold">{{ $email->from }}</div>
                        <div class="text-muted small">
                            {{ $email->sent_at->format('M d, Y, H:i') }}
                            @if($to = json_decode($email->to, true))
                                <span class="ms-2">To: {{ is_array($to) ? implode(', ', $to) : (is_string($to) ? $to : '') }}</span>
                            @endif
                            @if($cc = json_decode($email->cc, true))
                                <span class="ms-2">Cc: {{ is_array($cc) ? implode(', ', $cc) : (is_string($cc) ? $cc : '') }}</span>
                            @endif
                        </div>
                    </div>
                </div>
                @if($email->has_attachments)
                    <div class="mt-3 p-2 bg-light rounded">
                        <h6><i class="fas fa-paperclip me-2"></i> Attachments</h6>
                        <div class="alert alert-info">
                            Attachment handling requires additional server-side implementation to store and retrieve attachments.
                        </div>
                    </div>
                @endif
            </div>
            
            <!-- <div class="email-body mt-4 pb-4 border-bottom">
                <div class="email-content">
                    {!! $email->body !!}
                </div>
            </div> -->
            <div class="email-body mt-4 pb-4 border-bottom">
                <div class="email-content">
                    <p>{{ $messageBody ?? 'No message body found.' }}</p>
                </div>
            </div>

        </div>
    </div>
</div>
@endsection