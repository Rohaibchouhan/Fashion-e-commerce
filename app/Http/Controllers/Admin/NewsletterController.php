<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\NewsletterSubscriber;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class NewsletterController extends Controller
{
    public function index(Request $request): View
    {
        $query = NewsletterSubscriber::latest();

        if ($request->filled('status') && $request->status !== 'all') {
            $query->where('status', $request->status);
        }

        if ($request->filled('search')) {
            $search = trim((string) $request->search);
            $query->where('email', 'like', "%{$search}%");
        }

        $subscribers = $query->paginate(20)->withQueryString();
        $counts = [
            'all' => NewsletterSubscriber::count(),
            'subscribed' => NewsletterSubscriber::where('status', 'subscribed')->count(),
            'unsubscribed' => NewsletterSubscriber::where('status', 'unsubscribed')->count(),
        ];

        return view('admin.newsletter.index', compact('subscribers', 'counts'));
    }

    public function updateStatus(Request $request, NewsletterSubscriber $subscriber): RedirectResponse
    {
        $validated = $request->validate([
            'status' => 'required|in:subscribed,unsubscribed',
        ]);

        $prevStatus = $subscriber->status;
        $update = ['status' => $validated['status']];

        if ($validated['status'] === 'unsubscribed') {
            $update['unsubscribed_at'] = now();
        } else {
            $update['subscribed_at'] = now();
            $update['unsubscribed_at'] = null;
        }

        $subscriber->update($update);

        ActivityLog::log(
            'newsletter.status_updated',
            "Updated newsletter subscriber #{$subscriber->id} ({$subscriber->email}) from '{$prevStatus}' to '{$validated['status']}'.",
            $subscriber
        );

        return back()->with('success', "Subscriber {$subscriber->email} updated to {$validated['status']}.");
    }
}
