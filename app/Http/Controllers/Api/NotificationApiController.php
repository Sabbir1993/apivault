<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Notification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class NotificationApiController extends Controller
{
    public function index()
    {
        return Notification::where('user_id', Auth::id())
            ->with('actor')
            ->orderBy('created_at', 'desc')
            ->limit(50)
            ->get();
    }

    public function markRead()
    {
        Notification::where('user_id', Auth::id())
            ->where('is_read', false)
            ->update(['is_read' => true]);

        return response()->json(['success' => true]);
    }

    public function destroyAll()
    {
        Notification::where('user_id', Auth::id())->delete();
        return response()->json(['success' => true]);
    }

    public function updatePreferences(Request $request)
    {
        $user = Auth::user();
        $user->update([
            'notification_sound_enabled' => $request->notification_sound_enabled
        ]);

        return response()->json(['success' => true]);
    }
}
