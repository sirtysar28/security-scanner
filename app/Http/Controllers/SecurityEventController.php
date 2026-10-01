<?php

namespace App\Http\Controllers;

use App\Models\SecurityEvent;
use Illuminate\Http\Request;

class SecurityEventController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $query = SecurityEvent::with('website')->latest();

        if (! $user->isAdmin()) {
            $ids = \App\Models\Website::where(fn ($q) => $q->where('user_id', $user->id)->orWhereNull('user_id'))->pluck('id');
            $query->whereIn('website_id', $ids);
        }
        if ($request->filled('severity')) {
            $query->where('severity', $request->input('severity'));
        }

        $events = $query->paginate(20)->withQueryString();

        return view('events.index', compact('events'));
    }

    public function markAllRead(Request $request)
    {
        $user = $request->user();
        $ids = \App\Models\Website::where(fn ($q) => $q->where('user_id', $user->id)->orWhereNull('user_id'))->pluck('id');
        SecurityEvent::whereIn('website_id', $ids)->whereNull('read_at')->update(['read_at' => now()]);

        return back()->with('success', 'Semua event ditandai telah dibaca.');
    }
}
