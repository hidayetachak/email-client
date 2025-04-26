@extends('layouts.app')

@section('title', $email->subject ?: '(No Subject)')

@section('content')
<div class="container-fluid py-3">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <!-- Star Button -->
            <button class="star-btn btn btn-link p-0 me-2" data-email-id="{{ $email->id }}" title="{{ $email->starred ? 'Unstar' : 'Star' }}">
                <i class="fas fa-star {{ $email->starred ? 'text-warning' : 'text-muted' }}"></i>
            </button>
            <!-- Snooze Button -->
            <button class="snooze-btn btn btn-link p-0 me-2" data-email-id="{{ $email->id }}" title="Snooze">
                <i class="fas fa-clock {{ $email->snoozed_until ? 'text-primary' : 'text-muted' }}"></i>
            </button>
            <!-- Label Dropdown -->
            <div class="dropdown me-2 d-inline-block">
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
            <a href="{{ route('emails.reply', $email) }}" class="btn btn-outline-primary me-2">
                <i class="fas fa-reply"></i> Reply
            </a>
            <a href="{{ route('emails.forward', $email) }}" class="btn btn-outline-primary me-2">
                <i class="fas fa-share"></i> Forward
            </a>
            <form action="{{ route('emails.destroy', $email) }}" method="POST" class="d-inline">
                @csrf
                @method('DELETE')
                <button type="submit" class="btn btn-outline-danger" onclick="return confirm('Are you sure you want to move this email to trash?')">
                    <i class="fas fa-trash"></i> Delete
                </button>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="card-body">
            <p><strong>From:</strong> {{ $email->from }}</p>
            <p><strong>Date:</strong> {{ $email->sent_at->format('M d, Y H:i') }}</p>
            <p><strong>Subject:</strong> {{ $email->subject ? mb_decode_mimeheader($email->subject) : '(No Subject)' }}</p>
            @if(is_array($email->labels) && count($email->labels) > 0)
                @foreach($email->labels as $label)
                    <span class="badge {{ $label === 'important' ? 'bg-warning' : ($label === 'personal' ? 'bg-primary' : 'bg-success') }} ms-1">{{ ucfirst($label) }}</span>
                @endforeach
            @endif
            <hr>
            <div>{!! $email->body !!}</div>
        </div>
    </div>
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
    const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');

    // Star Button
    document.querySelectorAll('.star-btn').forEach(button => {
        button.addEventListener('click', function () {
            const emailId = this.dataset.emailId;
            fetch(`/emails/${emailId}/star`, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': csrfToken,
                    'Content-Type': 'application/json',
                },
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    const icon = this.querySelector('i');
                    icon.classList.toggle('text-warning', data.starred);
                    icon.classList.toggle('text-muted', !data.starred);
                    this.title = data.starred ? 'Unstar' : 'Star';
                } else {
                    alert('Failed to toggle star: ' + (data.error || 'Unknown error'));
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Failed to toggle star');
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
                    // Reload to update label display
                    location.reload();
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