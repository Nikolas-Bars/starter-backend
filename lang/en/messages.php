<?php

declare(strict_types=1);

return [
    'auth' => [
        'registered' => 'Registration successful.',
        'logged_in'  => 'Logged in.',
        'logged_out' => 'Logged out.',
        'me'         => 'Current user.',
    ],
    'call' => [
        'history'     => 'Call history.',
        'ice_servers' => 'Call connection settings.',
        'ws_ticket'   => 'Connection ticket issued.',
        'declined'    => 'Call declined.',
    ],
    'event_log' => [
        'stored' => 'Log received.',
        'list'   => 'Event log.',
    ],
    'push' => [
        'registered' => 'Notifications enabled.',
    ],
    'chat_push' => [
        'image'     => '📷 Photo',
        'video'     => '🎬 Video',
        'voice'     => '🎤 Voice message',
        'file'      => '📎 File',
        'files'     => '📎 Files: :count',
        'forwarded' => 'Forwarded',
    ],
    'invite' => [
        'link'    => 'Invitation link.',
        'rotated' => 'New invitation link is ready: the old one no longer works.',
        'show'    => 'Invitation.',
    ],

    'call_link' => [
        'own'     => 'Your call link.',
        'rotated' => 'Link reissued: the old one no longer works.',
        'show'    => 'Call link.',
        'joined'  => 'You can call now.',
    ],
    'chat' => [
        'list'                     => 'Chat list.',
        'show'                     => 'Chat.',
        'opened'                   => 'Chat opened.',
        'messages'                 => 'Chat messages.',
        'sent'                     => 'Message sent.',
        'read'                     => 'Messages marked as read.',
        'reacted'                  => 'Reaction saved.',
        'reaction_removed'         => 'Reaction removed.',
        'message_deleted'          => 'Message deleted.',
        'forwarded'                => 'Message forwarded.',
        'edited'                   => 'Message edited.',
        'file_uploaded'            => 'File uploaded.',
        'file_allowed'             => 'File access granted.',
        'translation_note_updated' => 'Translation note saved.',
    ],
    'chat_folder' => [
        'list'    => 'Chat folders.',
        'created' => 'Folder created.',
        'updated' => 'Folder saved.',
        'deleted' => 'Folder deleted.',
    ],
    'user' => [
        'list'             => 'User list.',
        'profile_updated'  => 'Profile saved.',
        'avatar_updated'   => 'Avatar updated.',
        'avatar_deleted'   => 'Avatar removed.',
        'banned'           => 'User banned.',
        'unbanned'         => 'User unbanned.',
        'banned_list'      => 'Banned users.',
        'password_reset'   => 'Temporary password is ready. Pass it on to the user.',
        'password_changed' => 'Password changed.',
        'locale_updated'   => 'Language saved.',
    ],
    'vpn' => [
        'profiles'       => 'VPN profiles.',
        'access'         => 'VPN access.',
        'access_granted' => 'VPN granted.',
        'access_revoked' => 'VPN revoked.',
    ],
];
