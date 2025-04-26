<!DOCTYPE html>
<html lang="en">
<head>
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Email Client - @yield('title')</title>
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .sidebar {
            min-height: calc(100vh - 56px);
            background-color: #f8f9fa;
        }
        .email-list .unread {
            font-weight: bold;
        }
        .email-preview {
            cursor: pointer;
        }
        .email-preview:hover {
            background-color: #f1f1f1;
        }
        .navbar-search {
            max-width: 400px;
        }
        .list-group-item-action.active {
            background-color: #e9ecef;
            border-color: #e9ecef;
            color: #000;
        }
        .content-area {
            padding: 0;
        }
    </style>
    @yield('styles')
</head>
<body>
    <!-- Navbar -->
    <nav class="navbar navbar-light bg-white shadow-sm">
        <div class="container-fluid">
            <a class="navbar-brand" href="{{ url('/') }}">Email Client</a>
            
            <div class="d-flex align-items-center">
                <button class="btn btn-outline-secondary me-2" type="button">
                    <i class="fas fa-ellipsis-v"></i>
                </button>
                <div class="dropdown">
                    <a class="btn btn-outline-secondary dropdown-toggle" href="#" role="button" id="navbarDropdown" data-bs-toggle="dropdown">
                        <i class="fas fa-user-circle"></i>
                    </a>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li>
                            <a class="dropdown-item" href="{{ route('email-accounts.index') }}">
                                <i class="fas fa-cog"></i> Email Accounts
                            </a>
                        </li>
                        <li><hr class="dropdown-divider"></li>
                        <li>
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit" class="dropdown-item">
                                    <i class="fas fa-sign-out-alt"></i> Logout
                                </button>
                            </form>
                        </li>
                    </ul>
                </div>
            </div>
        </div>
    </nav>

    <div class="container-fluid">
        <div class="row">
            @auth
                @if(Auth::user()->emailAccounts()->exists())
                    <div class="col-md-3 col-lg-2 sidebar p-3">
                        <!-- Compose Button -->
                        <a href="{{ route('emails.compose') }}" class="btn btn-primary w-100 mb-3">
                            <i class="fas fa-pen me-2"></i> Compose
                        </a>

                        <!-- Folders -->
                        <div class="list-group mb-3">
                            <a href="{{ route('emails.index', ['folder' => 'inbox']) }}" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center {{ request()->query('folder') == 'inbox' || !request()->query('folder') ? 'active' : '' }}">
                                <div>
                                    <i class="fas fa-inbox me-2"></i> Inbox
                                </div>
                                @if(isset($unreadCount) && $unreadCount > 0)
                                    <span class="badge bg-primary rounded-pill">{{ $unreadCount }}</span>
                                @endif
                            </a>
                            <a href="{{ route('emails.index', ['folder' => 'starred']) }}" class="list-group-item list-group-item-action {{ request()->query('folder') == 'starred' ? 'active' : '' }}">
                                <i class="fas fa-star me-2"></i> Starred
                            </a>
                            <a href="{{ route('emails.index', ['folder' => 'snoozed']) }}" class="list-group-item list-group-item-action {{ request()->query('folder') == 'snoozed' ? 'active' : '' }}">
                                <i class="fas fa-clock me-2"></i> Snoozed
                            </a>
                            <a href="{{ route('emails.index', ['folder' => 'sent']) }}" class="list-group-item list-group-item-action {{ request()->query('folder') == 'sent' ? 'active' : '' }}">
                                <i class="fas fa-paper-plane me-2"></i> Sent
                            </a>
                            <a href="{{ route('emails.index', ['folder' => 'drafts']) }}" class="list-group-item list-group-item-action {{ request()->query('folder') == 'drafts' ? 'active' : '' }}">
                                <i class="fas fa-file me-2"></i> Drafts
                            </a>
                        </div>

                        <!-- Labels Section -->
                        <h6>LABELS</h6>
                        <div class="list-group">
                            <a href="{{ route('emails.index', ['folder' => 'inbox', 'label' => 'important']) }}" class="list-group-item list-group-item-action d-flex align-items-center">
                                <i class="fas fa-star me-2 text-warning"></i> Important
                            </a>
                            <a href="{{ route('emails.index', ['folder' => 'inbox', 'label' => 'personal']) }}" class="list-group-item list-group-item-action d-flex align-items-center">
                                <i class="fas fa-user me-2 text-primary"></i> Personal
                            </a>
                            <a href="{{ route('emails.index', ['folder' => 'inbox', 'label' => 'work']) }}" class="list-group-item list-group-item-action d-flex align-items-center">
                                <i class="fas fa-briefcase me-2 text-success"></i> Work
                            </a>
                        </div>
                    </div>
                @endif
                <div class="{{ Auth::user()->emailAccounts()->exists() ? 'col-md-9 col-lg-10' : 'col-12' }} content-area">
                    @if (session('success'))
                        <div class="alert alert-success alert-dismissible fade show">
                            {{ session('success') }}
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    @endif
                    
                    @if (session('error'))
                        <div class="alert alert-danger alert-dismissible fade show">
                            {{ session('error') }}
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    @endif
                    
                    @if (session('warning'))
                        <div class="alert alert-warning alert-dismissible fade show">
                            {{ session('warning') }}
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    @endif
                    
                    @yield('content')
                </div>
            @else
                <div class="col-12 content-area">
                    @yield('content')
                </div>
            @endauth
        </div>
    </div>

    <!-- Bootstrap Bundle with Popper -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    @yield('scripts')
</body>
</html>