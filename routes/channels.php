<?php

use App\Models\ChatGroup;
use Illuminate\Support\Facades\Broadcast;

Broadcast::channel('App.Models.User.{id}', function ($user, $id) {
    return (int) $user->id === (int) $id;
});

/**
 * Chat Group Channel - Only members can access
 */
Broadcast::channel('chat.group.{groupId}', function ($user, $groupId) {
    $group = ChatGroup::find($groupId);
    
    if (!$group) {
        return false;
    }
    
    return $group->hasMember($user);
}, ['guards' => ['web']]);

/**
 * Presence channel for online status
 */
Broadcast::channel('chat.presence.{groupId}', function ($user, $groupId) {
    $group = ChatGroup::find($groupId);
    
    if (!$group || !$group->hasMember($user)) {
        return false;
    }
    
    return [
        'id' => $user->id,
        'name' => $user->name,
    ];
});
