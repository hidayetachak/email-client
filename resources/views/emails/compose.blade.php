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
            <form id="composeForm" method="POST" action="{{ route('emails.send') }}" enctype="multipart/form-data">
                @csrf
                <input type="hidden" name="draft_id" value="{{ $draft->id ?? '' }}">
                <div class="mb-3">
                    <label for="to" class="form-label">To</label>
                    <input type="email" class="form-control @error('to') is-invalid @enderror" id="to" name="to" value="{{ isset($draft) && $draft->to ? (json_decode($draft->to, true)[0] ?? old('to', $to ?? '')) : old('to', $to ?? '') }}" required>
                    @error('to')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
                
                <div class="mb-3">
                    <label for="subject" class="form-label">Subject</label>
                    <input type="text" class="form-control @error('subject') is-invalid @enderror" id="subject" name="subject" value="{{ isset($draft) ? ($draft->subject ?? old('subject', $subject ?? '')) : old('subject', $subject ?? '') }}">
                    @error('subject')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
                
                <div class="mb-3">
                    <label for="body" class="form-label">Message</label>
                    <textarea class="form-control @error('body') is-invalid @enderror" id="body" name="body" rows="12" required>{!! isset($draft) ? ($draft->body ?? old('body', $body ?? '')) : old('body', $body ?? '') !!}</textarea>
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
                        <button type="button" id="saveDraftBtn" class="btn btn-secondary ms-2">
                            <i class="fas fa-save me-2"></i> Save Draft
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

<!-- Toast Notification for Draft Saved -->
<div id="draftSavedToast" class="toast position-fixed bottom-0 end-0 m-3" role="alert" aria-live="assertive" aria-atomic="true">
    <div class="toast-header">
        <strong class="me-auto">Draft Saved</strong>
        <button type="button" class="btn-close" data-bs-dismiss="toast" aria-label="Close"></button>
    </div>
    <div class="toast-body">
        Your email has been saved to Drafts.
    </div>
</div>

@endsection

@section('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
    const form = document.getElementById('composeForm');
    let isTyping = false;

    // Function to save draft
    function saveDraft() {
        const formData = new FormData(form);
        fetch('{{ route('emails.draft') }}', {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': csrfToken,
            },
            body: formData,
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                console.log('Draft saved:', data.draft_id);
                // Update draft_id in the form
                form.querySelector('input[name="draft_id"]').value = data.draft_id;
                // Show toast notification
                const toast = new bootstrap.Toast(document.getElementById('draftSavedToast'));
                toast.show();
            } else {
                console.error('Failed to save draft:', data.error);
            }
        })
        .catch(error => {
            console.error('Error saving draft:', error);
        });
    }

    // Detect typing or changes in the form
    form.addEventListener('input', function() {
        isTyping = true;
    });

    // Autosave every 30 seconds if typing
    setInterval(() => {
        if (isTyping) {
            saveDraft();
        }
    }, 30000); // 30 seconds

    // Save draft on manual click
    document.getElementById('saveDraftBtn').addEventListener('click', saveDraft);

    // Save draft before navigating away (Cancel or browser close)
    window.addEventListener('beforeunload', function(e) {
        if (isTyping) {
            saveDraft();
        }
    });

    // Save draft when clicking Cancel
    document.querySelector('a.btn-outline-secondary').addEventListener('click', function(e) {
        if (isTyping) {
            e.preventDefault();
            saveDraft();
            // Redirect after saving
            setTimeout(() => {
                window.location.href = this.href;
            }, 500); // Wait for save to complete
        }
    });
});
</script>
@endsection