<?php

declare(strict_types=1);

return [
    'validation'        => 'Please check the highlighted fields.',
    'unauthenticated'   => 'Authentication required.',
    'too_many_requests' => 'Too many attempts. Try again in a minute.',
    'not_found'         => 'Record not found.',
    'http_error'        => 'Request error.',

    'auth' => [
        'invalid_credentials' => 'Invalid email or password.',
    ],

    'call' => [
        'not_found'       => 'Call not found.',
        'not_participant' => 'You are not a participant of this call.',
        'already_in_call' => 'Finish your current call first.',
        'invalid_state'   => 'The call has already ended or has not started yet.',
        'invalid_callee'  => 'You cannot call this user.',
        'bad_message'     => 'Malformed message.',
        'server_error'    => 'Call server error. Please try again.',
    ],

    'call_link' => [
        'not_found' => 'This call link is no longer valid. Ask for a new one.',
    ],

    'invite' => [
        'not_found' => 'This invitation is not valid. Ask for a new link.',
    ],

    'chat' => [
        'not_found'            => 'Chat not found.',
        'invalid_peer'         => 'You cannot message this user.',
        'message_not_found'    => 'Message not found.',
        'message_forbidden'    => 'You can delete only your own messages.',
        'not_forwardable'      => 'This message cannot be forwarded.',
        'not_editable'         => 'You can edit only your own messages.',
        'answered'             => 'This message already has a reply and can no longer be edited.',
        'folder_not_found'     => 'Folder not found.',
        'folder_limit'         => 'You can have at most 20 folders.',
        'attachment_not_found' => 'File not found or already sent.',
        'storage_full'         => 'File storage is full. Please try again later.',
        'file_forbidden'       => 'The file link is invalid or has expired.',
    ],

    'user' => [
        'guest_forbidden'            => 'Not available for guests. Sign up to continue.',
        'avatar_invalid'             => 'Could not read the image. Choose another photo.',
        'root_only'                  => 'Only an administrator can do this.',
        'not_found'                  => 'User not found.',
        'cannot_ban_root'            => 'An administrator cannot be banned.',
        'banned'                     => 'This account is banned.',
        'cannot_reset_root_password' => 'An administrator\'s password cannot be reset: they change it in their profile.',
        'wrong_current_password'     => 'The current password is wrong.',
    ],

    'vpn' => [
        'not_allowed'       => 'VPN is not available to you.',
        'user_not_found'    => 'User “:user” not found.',
        'guest_not_allowed' => 'A call-link guest cannot get VPN.',
    ],
];
