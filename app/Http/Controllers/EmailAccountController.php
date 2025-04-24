<?php

namespace App\Http\Controllers;
use App\Models\EmailAccount;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class EmailAccountController extends Controller
{
    public function index()
    {
        $emailAccounts = Auth::user()->emailAccounts;
        return view('email-accounts.index', compact('emailAccounts'));
    }

    public function create()
    {
        return view('email-accounts.create');
    }

    public function store(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'password' => 'required',
            'imap_server' => 'required',
            'imap_port' => 'required|numeric',
            'smtp_server' => 'required',
            'smtp_port' => 'required|numeric',
        ]);

        $isDefault = !Auth::user()->emailAccounts()->exists();

        $emailAccount = new EmailAccount([
            'email' => $request->email,
            'password' => $request->password,
            'imap_server' => $request->imap_server,
            'imap_port' => $request->imap_port,
            'smtp_server' => $request->smtp_server,
            'smtp_port' => $request->smtp_port,
            'is_default' => $isDefault,
        ]);

        Auth::user()->emailAccounts()->save($emailAccount);

        return redirect()->route('email-accounts.index')
            ->with('success', 'Email account added successfully.');
    }

    public function edit(EmailAccount $emailAccount)
    {
        $this->authorize('update', $emailAccount);
        return view('email-accounts.edit', compact('emailAccount'));
    }

    public function update(Request $request, EmailAccount $emailAccount)
    {
        $this->authorize('update', $emailAccount);
        
        $request->validate([
            'email' => 'required|email',
            'password' => 'nullable',
            'imap_server' => 'required',
            'imap_port' => 'required|numeric',
            'smtp_server' => 'required',
            'smtp_port' => 'required|numeric',
        ]);

        $data = $request->except(['password']);
        
        if ($request->filled('password')) {
            $data['password'] = $request->password;
        }

        $emailAccount->update($data);

        return redirect()->route('email-accounts.index')
            ->with('success', 'Email account updated successfully.');
    }

    public function destroy(EmailAccount $emailAccount)
    {
        $this->authorize('delete', $emailAccount);
        $emailAccount->delete();

        return redirect()->route('email-accounts.index')
            ->with('success', 'Email account deleted successfully.');
    }

    public function setDefault(EmailAccount $emailAccount)
    {
        $this->authorize('update', $emailAccount);
        
        // Remove default from all email accounts of the user
        Auth::user()->emailAccounts()->update(['is_default' => false]);
        
        // Set this account as default
        $emailAccount->update(['is_default' => true]);

        return redirect()->route('email-accounts.index')
            ->with('success', 'Default email account updated.');
    }
}