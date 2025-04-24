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
    </style>
    @yield('styles')
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary">
        <div class="container">
            <a class="navbar-brand" href="{{ url('/') }}">Email Client</a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    @guest
                        <li class="nav-item">
                            <a class="nav-link" href="{{ route('login') }}">Login</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="{{ route('register') }}">Register</a>
                        </li>
                    @else
                        @if(Auth::user()->emailAccounts()->exists())
                            <li class="nav-item">
                                <a class="nav-link" href="{{ route('emails.compose') }}">
                                    <i class="fas fa-pen"></i> Compose
                                </a>
                            </li>
                        @endif
                        <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle" href="#" id="navbarDropdown" role="button" data-bs-toggle="dropdown">
                                {{ Auth::user()->name }}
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
                        </li>
                    @endguest
                </ul>
            </div>
        </div>
    </nav>

    <div class="container-fluid pt-4">
        <div class="row">
            @auth
                @if(Auth::user()->emailAccounts()->exists())
                    <div class="col-md-3 col-lg-2 sidebar p-3">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <h5>Folders</h5>
                            <a href="{{ route('emails.fetch') }}" class="btn btn-sm btn-outline-primary">
                                <i class="fas fa-sync-alt"></i> Refresh
                            </a>
                        </div>
                        <div class="list-group">
                            <a href="{{ route('dashboard') }}" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center {{ request()->routeIs('dashboard') ? 'active' : '' }}">
                                <div>
                                    <i class="fas fa-home me-2"></i> Dashboard
                                </div>
                            </a>
                            <a href="{{ route('emails.index', ['folder' => 'inbox']) }}" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center {{ request()->routeIs('emails.index') && (request()->query('folder') == 'inbox' || !request()->query('folder')) ? 'active' : '' }}">
                                <div>
                                    <i class="fas fa-inbox me-2"></i> Inbox
                                </div>
                                @if(isset($unreadCount) && $unreadCount > 0)
                                    <span class="badge bg-primary rounded-pill">{{ $unreadCount }}</span>
                                @endif
                            </a>
                            <a href="{{ route('emails.index', ['folder' => 'sent']) }}" class="list-group-item list-group-item-action {{ request()->routeIs('emails.index') && request()->query('folder') == 'sent' ? 'active' : '' }}">
                                <i class="fas fa-paper-plane me-2"></i> Sent
                            </a>
                            <a href="{{ route('emails.index', ['folder' => 'drafts']) }}" class="list-group-item list-group-item-action {{ request()->routeIs('emails.index') && request()->query('folder') == 'drafts' ? 'active' : '' }}">
                                <i class="fas fa-file me-2"></i> Drafts
                            </a>
                            <a href="{{ route('emails.index', ['folder' => 'trash']) }}" class="list-group-item list-group-item-action {{ request()->routeIs('emails.index') && request()->query('folder') == 'trash' ? 'active' : '' }}">
                                <i class="fas fa-trash me-2"></i> Trash
                            </a>
                        </div>
                    </div>
                @endif
                <div class="{{ Auth::user()->emailAccounts()->exists() ? 'col-md-9 col-lg-10' : 'col-12' }}">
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
                <div class="col-12">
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