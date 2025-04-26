@extends('layouts.app')

@section('title', ucfirst($folder))

@section('content')
  <!-- <h4>{{ ucfirst($folder) }} ({{ $emails->total() }})</h4> -->
<div class="container-fluid py-3">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <!-- Left side: Refresh button -->
        <div>
            <a href="{{ route('emails.fetch', ['folder' => $folder]) }}" class="btn btn-outline-primary">
                <i class="fas fa-sync-alt me-2"></i> Refresh
            </a>
        </div>

        <!-- Right side: Search bar -->
        <div class="navbar-search">
            <form action="{{ route('emails.index', ['folder' => $folder]) }}" method="GET" class="input-group">
            <input type="hidden" name="folder" value="{{ $folder }}">
            <input type="text" name="search" class="form-control" placeholder="Search mail" aria-label="Search mail" value="{{ request()->query('search') }}">
            <button class="btn btn-outline-secondary" type="submit">
                <i class="fas fa-search"></i>
            </button>
        </form>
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
                    <div class="list-group-item email-preview {{ $email->is_read ? '' : 'unread' }}">
                        <div class="d-flex justify-content-between align-items-center">
                            <div class="d-flex align-items-center flex-grow-1">
                                <!-- Star Button -->
                                <button class="star-btn btn btn-link p-0 me-2" data-email-id="{{ $email->id }}" title="{{ $email->starred ? 'Unstar' : 'Star' }}">
                                    <i class="fas fa-star {{ $email->starred ? 'text-warning' : 'text-muted' }}"></i>
                                </button>
                                @if(!$email->is_read)
                                    <span class="me-2 text-primary">
                                        <i class="fas fa-circle" style="font-size: 0.7rem;"></i>
                                    </span>
                                @endif
                                <a href="{{ route('emails.show', $email) }}" class="text-decoration-none flex-grow-1">
                                    <strong>
                            
                                            {{ $folder == 'sent' ? 'To: ' . (is_array($email->to) && !empty($email->to) ? implode(', ', $email->to) : 'Unknown') : $email->from }}

                                    </strong>
                                </a>
                            </div>
                            <div class="d-flex align-items-center">
                                <!-- Snooze Button -->
                                <button class="snooze-btn btn btn-link p-0 me-2" data-email-id="{{ $email->id }}" title="Snooze">
                                    <i class="fas fa-clock {{ $email->snoozed_until ? 'text-primary' : 'text-muted' }}"></i>
                                </button>
                                <!-- Label Dropdown -->
                                <div class="dropdown me-2">
                                    <button class="btn btn-link p-0" data-bs-toggle="dropdown" title="Labels">
                                        <i class="fas fa-tag text-muted"></i>
                                    </button>
                                    <ul class="dropdown-menu">
                                        <li>
                                            <button class="dropdown-item label-btn" data-email-id="{{ $email->id }}" data-label="important">
                                                <i class="fas fa-star me-2 text-warning"></i>
                                                Important {{ in_array('important', is_array($email->labels) ? $email->labels : (json_decode($email->labels, true) ?? [])) ? '✓' : '' }}
                                            </button>
                                        </li>
                                        <li>
                                            <button class="dropdown-item label-btn" data-email-id="{{ $email->id }}" data-label="personal">
                                                <i class="fas fa-user me-2 text-primary"></i>
                                                Personal {{ in_array('personal', is_array($email->labels) ? $email->labels : (json_decode($email->labels, true) ?? [])) ? '✓' : '' }}

                                            </button>
                                        </li>
                                        <li>
                                            <button class="dropdown-item label-btn" data-email-id="{{ $email->id }}" data-label="work">
                                                <i class="fas fa-briefcase me-2 text-success"></i>
                                                Work {{ in_array('work', is_array($email->labels) ? $email->labels : (json_decode($email->labels, true) ?? [])) ? '✓' : '' }}
                                            </button>
                                        </li>
                                    </ul>
                                </div>
                                <small class="text-muted">{{ $email->sent_at->format('M d, H:i') }}</small>
                            </div>
                        </div>
                        <div class="d-flex justify-content-between align-items-center mt-1">
                            <a href="{{ route('emails.show', $email) }}" class="text-decoration-none">
                                <div class="fw-bold">{{ strip_tags(mb_decode_mimeheader($email->subject) ?: '(No Subject)') }}</div>
                                <div class="text-truncate text-muted" style="max-width: 600px;">
                                    {{ strip_tags($email->body) }}
                                </div>
                            </a>
                            @if($email->has_attachments)
                                <span class="ms-2">
                                    <i class="fas fa-paperclip"></i>
                                </span>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        <div class="mt-4">
            {{ $emails->appends(['folder' => $folder])->links() }}
        </div>
    @endif
</div>

<!-- Snooze Modal -->
<div class="modal fade" id="snoozeModal" tabindex="-1" aria-labelledby="snoozeModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="snoozeModalLabel">Snooze Email</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <form id="snoozeForm">
                    @csrf
                    <input type="hidden" name="email_id" id="snoozeEmailId">
                    <div class="mb-3">
                        <label for="snoozeUntil" class="form-label">Snooze until</label>
                        <input type="datetime-local" class="form-control" id="snoozeUntil" name="snooze_until" required>
                    </div>
                    <button type="submit" class="btn btn-primary">Snooze</button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    // CSRF Token Setup
    const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');

    // Star Button
 
    document.querySelectorAll('.star-btn').forEach(button => {
        button.addEventListener('click', function () {
            const emailId = this.dataset.emailId;
            console.log('Starring email:', emailId); // Debug
            fetch(`/emails/${emailId}/star`, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': csrfToken,
                    'Content-Type': 'application/json',
                },
            })
            .then(response => {
                console.log('Fetch response status:', response.status); // Debug
                if (!response.ok) {
                    throw new Error(`HTTP error! Status: ${response.status}`);
                }
                return response.json();
            })
            .then(data => {
                console.log('Server response:', data); // Debug
                if (data.success) {
                    const icon = this.querySelector('i');
                    // Toggle star icon classes
                    icon.classList.toggle('text-warning', data.starred);
                    icon.classList.toggle('text-muted', !data.starred);
                    // Update button title
                    this.title = data.starred ? 'Unstar' : 'Star';
                    // Optional: Show success message
                    // alert(data.starred ? 'Email starred' : 'Email unstarred');
                } else {
                    alert('Failed to toggle star: ' + (data.error || 'Unknown error'));
                }
            })
            .catch(error => {
                console.error('Fetch error:', error); // Debug
                alert('Failed to toggle star: ' + error.message);
            });
        });
    });
    // Snooze Button
    document.querySelectorAll('.snooze-btn').forEach(button => {
        button.addEventListener('click', function () {
            const emailId = this.dataset.emailId;
            document.getElementById('snoozeEmailId').value = emailId;
            new bootstrap.Modal(document.getElementById('snoozeModal')).show();
        });
    });

    // Snooze Form Submission
    document.getElementById('snoozeForm').addEventListener('submit', function (e) {
        e.preventDefault();
        const emailId = document.getElementById('snoozeEmailId').value;
        const snoozeUntil = document.getElementById('snoozeUntil').value;

        fetch(`/emails/${emailId}/snooze`, {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': csrfToken,
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({ snooze_until: snoozeUntil }),
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                bootstrap.Modal.getInstance(document.getElementById('snoozeModal')).hide();
                location.reload(); // Refresh to update snoozed status
            } else {
                alert('Failed to snooze email: ' + (data.error || 'Unknown error'));
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Failed to snooze email');
        });
    });

    // Label Buttons
    document.querySelectorAll('.label-btn').forEach(button => {
        button.addEventListener('click', function () {
            const emailId = this.dataset.emailId;
            const label = this.dataset.label;

            fetch(`/emails/${emailId}/label`, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': csrfToken,
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({ label: label }),
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    // Update checkmark
                    const hasLabel = data.labels.includes(label);
                    this.innerHTML = `
                        <i class="fas fa-${label === 'important' ? 'star' : label === 'personal' ? 'user' : 'briefcase'} me-2 text-${label === 'important' ? 'warning' : label === 'personal' ? 'primary' : 'success'}"></i>
                        ${label.charAt(0).toUpperCase() + label.slice(1)} ${hasLabel ? '✓' : ''}
                    `;
                } else {
                    alert('Failed to toggle label: ' + (data.error || 'Unknown error'));
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Failed to toggle label');
            });
        });
    });
});
</script>
@endsection