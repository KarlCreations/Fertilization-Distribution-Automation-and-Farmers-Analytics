<?php

use App\Models\User;
use App\Services\WorkspaceNotificationFeed;
use Illuminate\Support\Facades\Schema;

test('home redirects without an error when the leave requests table is missing', function () {
    Schema::drop('erp_leave_requests');
    $user = User::factory()->create();

    $this->actingAs($user)->get('/')->assertRedirect('/login');
});

test('notifications are empty when the notification reads table is missing', function () {
    Schema::drop('erp_notification_reads');
    $user = User::factory()->create();

    $notifications = app(WorkspaceNotificationFeed::class)->forUser($user);

    expect($notifications)->toBe(['unreadCount' => 0, 'items' => []]);
});
