@extends('layouts.app')

@section('title', ucfirst($folder))

@section('content')
<div class="container-fluid py-3">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <!-- Left side: Refresh button -->
        <div>
            <button class="btn btn-outline-primary" id="refresh-emails">
                <i class="fas fa-sync-alt me-2"></i> Refresh
            </button>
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
        <div class="card email-list-container" style="height: calc(100vh - 150px); overflow-y: auto;">
            <div class="list-group list-group-flush email-list" id="email-list">
                @foreach($emails as $email)
                    <div class="list-group-item email-preview {{ $email->is_read ? '' : 'unread' }}" data-email-id="{{ $email->id }}">
                        <div class="d-flex justify-content-between align-items-center">
                            <div class="d-flex align-items-center flex-grow-1">
                                <!-- Star Button -->
                                <button class="star-btn btn btn-link p-0 me-2" data-email-id="{{ $email->id }}" title="{{ $email->starred ? 'Unstar' : 'Star' }}">
                                    <i class="fas fa-star {{ $email->starred ? 'text-warning' : 'text-muted' }}"></i>
                                </button>
                                @if(!$email->is_read)
                                    <span class="me-2 text-success">
                                        <i class="fas fa-circle" style="font-size: 0.7rem;"></i>
                                    </span>
                                @endif
                                <a href="{{ route('emails.show', $email) }}" class="text-decoration-none flex-grow-1" style="color: #000000;">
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
                            <a href="{{ route('emails.show', $email) }}" class="text-decoration-none" style="color: #000000;">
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
    let nextPage = 2;
    let isLoading = false;
    const emailList = document.getElementById('email-list');
    const emailListContainer = document.querySelector('.email-list-container');

    // Infinite Scroll
    emailListContainer.addEventListener('scroll', function () {
        if (isLoading || !nextPage) return;

        const { scrollTop, scrollHeight, clientHeight } = emailListContainer;
        if (scrollTop + clientHeight >= scrollHeight - 50) { // Trigger 50px before bottom
            isLoading = true;
            loadMoreEmails();
        }
    });

    function loadMoreEmails() {
        const folder = '{{ $folder }}';
        const search = '{{ request()->query('search') }}';
        const label = '{{ request()->query('label') }}';

        fetch(`/emails?folder=${folder}&search=${search}&label=${label}&page=${nextPage}`, {
            headers: {
                'X-CSRF-TOKEN': csrfToken,
                'Accept': 'application/json',
            },
        })
        .then(response => response.json())
        .then(data => {
            appendEmails(data.emails);
            nextPage = data.next_page;
            isLoading = false;
        })
        .catch(error => {
            console.error('Error loading emails:', error);
            isLoading = false;
        });
    }

    function appendEmails(emails) {
        emails.forEach(email => {
            const emailItem = document.createElement('div');
            emailItem.className = `list-group-item email-preview ${email.is_read ? '' : 'unread'}`;
            emailItem.dataset.emailId = email.id;
            emailItem.innerHTML = `
                <div class="d-flex justify-content-between align-items-center">
                    <div class="d-flex align-items-center flex-grow-1">
                        <button class="star-btn btn btn-link p-0 me-2" data-email-id="${email.id}" title="${email.starred ? 'Unstar' : 'Star'}">
                            <i class="fas fa-star ${email.starred ? 'text-warning' : 'text-muted'}"></i>
                        </button>
                        ${!email.is_read ? '<span class="me-2 text-primary"><i class="fas fa-circle" style="font-size: 0.7rem;"></i></span>' : ''}
                        <a href="/emails/${email.id}" class="text-decoration-none flex-grow-1">
                            <strong>
                                ${'{{ $folder }}' === 'sent' ? 'To: ' + (Array.isArray(email.to) && email.to.length ? email.to.join(', ') : 'Unknown') : email.from}
                            </strong>
                        </a>
                    </div>
                    <div class="d-flex align-items-center">
                        <button class="snooze-btn btn btn-link p-0 me-2" data-email-id="${email.id}" title="Snooze">
                            <i class="fas fa-clock ${email.snoozed_until ? 'text-primary' : 'text-muted'}"></i>
                        </button>
                        <div class="dropdown me-2">
                            <button class="btn btn-link p-0" data-bs-toggle="dropdown" title="Labels">
                                <i class="fas fa-tag text-muted"></i>
                            </button>
                            <ul class="dropdown-menu">
                                <li>
                                    <button class="dropdown-item label-btn" data-email-id="${email.id}" data-label="important">
                                        <i class="fas fa-star me-2 text-warning"></i>
                                        Important ${email.labels.includes('important') ? '✓' : ''}
                                    </button>
                                </li>
                                <li>
                                    <button class="dropdown-item label-btn" data-email-id="${email.id}" data-label="personal">
                                        <i class="fas fa-user me-2 text-primary"></i>
                                        Personal ${email.labels.includes('personal') ? '✓' : ''}
                                    </button>
                                </li>
                                <li>
                                    <button class="dropdown-item label-btn" data-email-id="${email.id}" data-label="work">
                                        <i class="fas fa-briefcase me-2 text-success"></i>
                                        Work ${email.labels.includes('work') ? '✓' : ''}
                                    </button>
                                </li>
                            </ul>
                        </div>
                        <small class="text-muted">${new Date(email.sent_at).toLocaleString('en-US', { month: 'short', day: 'numeric', hour: '2-digit', minute: '2-digit' })}</small>
                    </div>
                </div>
                <div class="d-flex justify-content-between align-items-center mt-1">
                    <a href="/emails/${email.id}" class="text-decoration-none">
                        <div class="fw-bold">${email.subject || '(No Subject)'}</div>
                        <div class="text-truncate text-muted" style="max-width: 600px;">
                            ${email.body.replace(/<[^>]+>/g, '')}
                        </div>
                    </a>
                    ${email.has_attachments ? '<span class="ms-2"><i class="fas fa-paperclip"></i></span>' : ''}
                </div>
            `;
            emailList.appendChild(emailItem);
        });

        // Rebind event listeners for new buttons
        bindButtonListeners();
    }

    function bindButtonListeners() {
        // Star Button
        document.querySelectorAll('.star-btn').forEach(button => {
            button.removeEventListener('click', handleStarClick); // Prevent duplicate listeners
            button.addEventListener('click', handleStarClick);
        });

        // Snooze Button
        document.querySelectorAll('.snooze-btn').forEach(button => {
            button.removeEventListener('click', handleSnoozeClick);
            button.addEventListener('click', handleSnoozeClick);
        });

        // Label Buttons
        document.querySelectorAll('.label-btn').forEach(button => {
            button.removeEventListener('click', handleLabelClick);
            button.addEventListener('click', handleLabelClick);
        });
    }

    function handleStarClick() {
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
    }

    function handleSnoozeClick() {
        const emailId = this.dataset.emailId;
        document.getElementById('snoozeEmailId').value = emailId;
        new bootstrap.Modal(document.getElementById('snoozeModal')).show();
    }

    function handleLabelClick() {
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
    }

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
                location.reload();
            } else {
                alert('Failed to snooze email: ' + (data.error || 'Unknown error'));
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Failed to snooze email');
        });
    });

    // Initial binding of listeners
    bindButtonListeners();
});



    // document.getElementById('refresh-emails').addEventListener('click', function () {
    //     const button = this;
    //     button.disabled = true;
    //     button.querySelector('i').classList.add('fa-spin'); // Show loading spinner

    //     fetch('{{ route('emails.fetch', ['folder' => $folder]) }}', {
    //         headers: {
    //             'X-Requested-With': 'XMLHttpRequest',
    //             'Accept': 'application/json',
    //         },
    //     })
    //         .then(response => response.json())
    //         .then(data => {
    //             if (data.success) {
    //                 // Update the email list dynamically
    //                 updateEmailList(data.emails);
    //                 alert(data.message); // Or use a toast notification
    //             } else {
    //                 alert(data.message);
    //             }
    //         })
    //         .catch(error => {
    //             console.error('Error fetching emails:', error);
    //             alert('Failed to fetch emails.');
    //         })
    //         .finally(() => {
    //             button.disabled = false;
    //             button.querySelector('i').classList.remove('fa-spin');
    //         });
    // });

    // function updateEmailList(emails) {
    //     // Example: Append new emails to the existing list
    //     const emailList = document.querySelector('#email-list'); // Adjust selector as needed
    //     emails.forEach(email => {
    //         const emailItem = document.createElement('div');
    //         emailItem.innerHTML = `
    //             <div class="email-item">
    //                 <h5>${email.subject}</h5>
    //                 <p>From: ${email.from}</p>
    //                 <p>${email.body.substring(0, 100)}...</p>
    //             </div>
    //         `;
    //         emailList.prepend(emailItem); 
    //     });
    // }

// Add this to your main JS file
document.addEventListener('DOMContentLoaded', function() {
    // Email refresh functionality
    const refreshButton = document.getElementById('refresh-emails');
    if (refreshButton) {
        refreshButton.addEventListener('click', function() {
            refreshEmails(this);
        });
    }
});

/**
 * Refresh emails with better UI feedback
 * @param {HTMLElement} button - The refresh button element
 */
function refreshEmails(button) {
    // Show loading state
    button.disabled = true;
    const spinner = button.querySelector('i');
    spinner.classList.add('fa-spin');
    
    // Show loading indicator in email list
    const emailList = document.getElementById('email-list-container');
    if (emailList) {
        emailList.classList.add('loading');
    }
    
    // Get current folder from URL or data attribute
    const folder = button.dataset.folder || 'inbox';
    
    // Add a toast notification system
    const toastContainer = document.getElementById('toast-container') || createToastContainer();
    
    // Set timeout to prevent UI from being blocked indefinitely
    const timeoutId = setTimeout(() => {
        button.disabled = false;
        spinner.classList.remove('fa-spin');
        if (emailList) {
            emailList.classList.remove('loading');
        }
        showToast('Request is taking longer than expected. Please try again later.', 'warning');
    }, 10000); // 10 seconds timeout
    
    // Fetch emails with proper headers
    fetch(`/emails/fetch?folder=${folder}`, {
        method: 'GET',
        headers: {
            'X-Requested-With': 'XMLHttpRequest',
            'Accept': 'application/json',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
        },
    })
    .then(response => {
        if (!response.ok) {
            throw new Error(`Server responded with status: ${response.status}`);
        }
        return response.json();
    })
    .then(data => {
        clearTimeout(timeoutId);
        
        if (data.success) {
            if (data.emails && data.emails.length > 0) {
                updateEmailList(data.emails);
                showToast(data.message || 'Emails refreshed successfully', 'success');
            } else {
                showToast(data.message || 'No new emails found', 'info');
            }
        } else {
            showToast(data.message || 'Failed to fetch emails', 'error');
        }
    })
    .catch(error => {
        clearTimeout(timeoutId);
        console.error('Error fetching emails:', error);
        showToast('Failed to fetch emails. Please try again.', 'error');
    })
    .finally(() => {
        button.disabled = false;
        spinner.classList.remove('fa-spin');
        if (emailList) {
            emailList.classList.remove('loading');
        }
    });
}

/**
 * Update the email list with fetched emails
 * @param {Array} emails - Array of email objects
 */
function updateEmailList(emails) {
    const emailListElement = document.getElementById('email-list');
    if (!emailListElement || !emails || !emails.length) return;

    // Sort emails by sent date (newest first)
    emails.sort((a, b) => new Date(b.sent_at) - new Date(a.sent_at));
    
    // Get existing email IDs to avoid duplicates
    const existingEmailIds = new Set();
    document.querySelectorAll('[data-email-id]').forEach(el => {
        existingEmailIds.add(el.dataset.emailId);
    });
    
    // Add new emails to the list
    let newEmailsAdded = false;
    
    emails.forEach(email => {
        if (!existingEmailIds.has(email.id.toString())) {
            const emailElement = createEmailElement(email);
            emailListElement.insertBefore(emailElement, emailListElement.firstChild);
            newEmailsAdded = true;
            
            // Add animation class
            setTimeout(() => {
                emailElement.classList.add('new-email-animation');
            }, 10);
        }
    });
    
    if (newEmailsAdded) {
        // Update empty state if needed
        const emptyState = document.querySelector('.empty-state');
        if (emptyState) {
            emptyState.style.display = 'none';
        }
    }
    
    // Attach event listeners to new email rows
    attachEmailEventListeners();
}

/**
 * Create a single email element
 * @param {Object} email - Email object
 * @returns {HTMLElement} - Email row element
 */
function createEmailElement(email) {
    const row = document.createElement('div');
    row.className = 'email-item';
    row.dataset.emailId = email.id;
    
    if (!email.is_read) {
        row.classList.add('unread');
    }
    
    // Format the date nicely
    const sentDate = new Date(email.sent_at);
    const formattedDate = formatEmailDate(sentDate);
    
    // Create HTML for email row (match your existing HTML structure)
    row.innerHTML = `
        <div class="email-star">
            <i class="far ${email.starred ? 'fa-star starred' : 'fa-star'}"></i>
        </div>
        <div class="email-sender">${escapeHtml(email.from)}</div>
        <div class="email-subject">${escapeHtml(email.subject)}</div>
        <div class="email-date">${formattedDate}</div>
    `;
    
    return row;
}

/**
 * Attach event listeners to email elements
 */
function attachEmailEventListeners() {
    // Add your existing email event listeners here
    // For example, clicking on emails, starring emails, etc.
}

/**
 * Format email date for display
 * @param {Date} date - Email date
 * @returns {string} - Formatted date string
 */
function formatEmailDate(date) {
    const now = new Date();
    const today = new Date(now.getFullYear(), now.getMonth(), now.getDate());
    const yesterday = new Date(today);
    yesterday.setDate(yesterday.getDate() - 1);
    
    if (date >= today) {
        // Today - show time only
        return date.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
    } else if (date >= yesterday) {
        // Yesterday
        return 'Yesterday';
    } else if (date.getFullYear() === now.getFullYear()) {
        // This year - show month and day
        return date.toLocaleDateString([], { month: 'short', day: 'numeric' });
    } else {
        // Different year
        return date.toLocaleDateString([], { year: 'numeric', month: 'short', day: 'numeric' });
    }
}

/**
 * Create toast container if it doesn't exist
 * @returns {HTMLElement} - Toast container element
 */
function createToastContainer() {
    const container = document.createElement('div');
    container.id = 'toast-container';
    container.style.cssText = `
        position: fixed;
        top: 20px;
        right: 20px;
        z-index: 9999;
    `;
    document.body.appendChild(container);
    return container;
}

/**
 * Show toast notification
 * @param {string} message - Toast message
 * @param {string} type - Toast type (success, error, warning, info)
 */
function showToast(message, type = 'info') {
    const container = document.getElementById('toast-container') || createToastContainer();
    
    const toast = document.createElement('div');
    toast.className = `toast toast-${type}`;
    toast.style.cssText = `
        background-color: ${getToastColor(type)};
        color: white;
        padding: 12px 20px;
        border-radius: 4px;
        margin-bottom: 10px;
        box-shadow: 0 2px 5px rgba(0,0,0,0.2);
        opacity: 0;
        transition: opacity 0.3s ease;
        position: relative;
    `;
    
    toast.innerHTML = `
        <div style="display: flex; align-items: center;">
            <i class="${getToastIcon(type)}" style="margin-right: 10px;"></i>
            <span>${escapeHtml(message)}</span>
        </div>
        <button class="close-toast" style="
            background: none;
            border: none;
            color: white;
            position: absolute;
            top: 5px;
            right: 5px;
            cursor: pointer;
            font-size: 16px;
        ">×</button>
    `;
    
    container.appendChild(toast);
    
    // Show toast with animation
    setTimeout(() => {
        toast.style.opacity = '1';
    }, 10);
    
    // Add close button functionality
    toast.querySelector('.close-toast').addEventListener('click', () => {
        removeToast(toast);
    });
    
    // Auto-close after 5 seconds
    setTimeout(() => {
        removeToast(toast);
    }, 5000);
}

/**
 * Remove toast with animation
 * @param {HTMLElement} toast - Toast element
 */
function removeToast(toast) {
    toast.style.opacity = '0';
    setTimeout(() => {
        if (toast.parentNode) {
            toast.parentNode.removeChild(toast);
        }
    }, 300);
}

/**
 * Get toast color based on type
 * @param {string} type - Toast type
 * @returns {string} - Color value
 */
function getToastColor(type) {
    switch (type) {
        case 'success': return '#28a745';
        case 'error': return '#dc3545';
        case 'warning': return '#ffc107';
        case 'info': default: return '#17a2b8';
    }
}

/**
 * Get toast icon based on type
 * @param {string} type - Toast type
 * @returns {string} - Icon class
 */
function getToastIcon(type) {
    switch (type) {
        case 'success': return 'fas fa-check-circle';
        case 'error': return 'fas fa-exclamation-circle';
        case 'warning': return 'fas fa-exclamation-triangle';
        case 'info': default: return 'fas fa-info-circle';
    }
}

/**
 * Escape HTML to prevent XSS
 * @param {string} unsafe - Unsafe string
 * @returns {string} - Safe string
 */
function escapeHtml(unsafe) {
    if (!unsafe) return '';
    return unsafe
        .replace(/&/g, "&amp;")
        .replace(/</g, "&lt;")
        .replace(/>/g, "&gt;")
        .replace(/"/g, "&quot;")
        .replace(/'/g, "&#039;");
}
</script>

@endsection