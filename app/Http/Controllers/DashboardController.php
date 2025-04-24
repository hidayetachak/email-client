<?php

namespace App\Http\Controllers;


use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class DashboardController extends Controller
{
    public function index()
    {
        $user = Auth::user();
        $emailAccount = $user->emailAccounts()->where('is_default', true)->first() 
                        ?? $user->emailAccounts()->first();
        
        if (!$emailAccount) {
            return redirect()->route('email-accounts.create')
                ->with('warning', 'Please add an email account first.');
        }
        
        // Get email statistics
        $inboxCount = $emailAccount->emails()->where('folder', 'inbox')->count();
        $unreadCount = $emailAccount->emails()->where('folder', 'inbox')->where('is_read', false)->count();
        $sentCount = $emailAccount->emails()->where('folder', 'sent')->count();
        
        return view('dashboard', compact('user', 'emailAccount', 'inboxCount', 'unreadCount', 'sentCount'));
    }
}