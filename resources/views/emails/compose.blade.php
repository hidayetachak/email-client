<!-- resources/views/emails/compose.blade.php -->
@extends('layouts.app')

@section('title', 'Compose Email')

@section('content')
<div class="container-fluid py-3">
    <div class="card">
        <div class="card-header bg-white">
            <div class="d-flex justify-content-between align-items-center">
                <h5 class="mb-0">Compose Email</h5>
                <a href="{{ url()->previous() }}" class="btn btn-sm btn-outline-secondary">
                    <i class="fas fa-times"></i>
                </a>
            </div>
        </div>
        <div class="card-body">
            <form method="POST" action="{{ route('emails.send') }}" enctype="multipart/form-data">
                @csrf
                <div class="mb-3">
                    <label for="to" class="form-label">To</label>
                    <input type="email" class="form-control @error('to') is-invalid @enderror" id="to" name="to" value="{{ $to ?? old('to') }}" required>
                    @error('to')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
                
                <div class="mb-3">
                    <label for="subject" class="form-label">Subject</label>
                    <input type="text" class="form-control @error('subject') is-invalid @enderror" id="subject" name="subject" value="{{ $subject ?? old('subject') }}">
                    @error('subject')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
                
                <div class="mb-3">
                    <label for="body" class="form-label">Message</label>
                    <textarea class="form-control @error('body') is-invalid @enderror" id="body" name="body" rows="12" required>{!! $body ?? old('body') !!}</textarea>
                    @error('body')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
                
                <div class="mb-3">
                    <label for="attachments" class="form-label">Attachments</label>
                    <input type="file" class="form-control @error('attachments.*') is-invalid @enderror" id="attachments" name="attachments[]" multiple>
                    @error('attachments.*')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                    <div class="form-text">Max 10MB per file.</div>
                </div>
                
                <div class="d-flex justify-content-between">
                    <div>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-paper-plane me-2"></i> Send
                        </button>
                    </div>
                    <div>
                        <a href="{{ url()->previous() }}" class="btn btn-outline-secondary">Cancel</a>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>

@section('scripts')
<script>
    // Add a basic WYSIWYG editor
    document.addEventListener('DOMContentLoaded', function() {
        // If you want to add a rich text editor, this is where you would initialize it
        // For example, with CKEditor, TinyMCE, or another library
    });
</script>
@endsection

@endsection