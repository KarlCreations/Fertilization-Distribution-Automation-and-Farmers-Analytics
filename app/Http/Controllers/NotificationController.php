<?php

namespace App\Http\Controllers;

use App\Services\FarmerProfileService;
use App\Services\WorkspaceNotificationFeed;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class NotificationController extends Controller
{
    public function markRead(Request $request, WorkspaceNotificationFeed $notificationFeed, int $event): RedirectResponse
    {
        $notificationFeed->markRead($request->user(), $event);

        return back();
    }

    public function markAllRead(Request $request, WorkspaceNotificationFeed $notificationFeed): RedirectResponse
    {
        $notificationFeed->markAllRead($request->user());

        return back();
    }

    public function remindFarmer(Request $request, FarmerProfileService $farmerProfiles, int $farmer): RedirectResponse
    {
        $farmerRecord = DB::table('erp_farmers')->where('id', $farmer)->first();
        abort_if($farmerRecord === null, 404);

        if ($farmerProfiles->missingFields($farmerRecord) === []) {
            throw ValidationException::withMessages([
                'farmer' => 'This farmer profile is already complete.',
            ]);
        }

        $user = DB::table('users')->where('farmer_id', $farmer)->where('role', 'farmer')->first(['id']);

        if ($user === null) {
            throw ValidationException::withMessages([
                'farmer' => 'This farmer does not have a linked portal account to receive a reminder.',
            ]);
        }

        DB::table('erp_audit_events')->insert([
            'user_id' => $request->user()->id,
            'action' => 'reminder_sent',
            'module' => 'farmer_profile',
            'target_type' => 'erp_farmer',
            'target_id' => (string) $farmer,
            'payload' => json_encode([
                'message' => 'Subsidy staff asked you to complete your farmer profile. Complete all required profile fields to continue to your dashboard.',
                'recipient_user_id' => $user->id,
            ], JSON_THROW_ON_ERROR),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return back()->with('success', 'Profile completion reminder sent to the farmer.');
    }
}
