<?php

declare(strict_types=1);

return [
    'auth' => [
        'registered' => 'Đăng ký thành công.',
        'logged_in'  => 'Đăng nhập thành công.',
        'logged_out' => 'Bạn đã đăng xuất.',
        'me'         => 'Người dùng hiện tại.',
    ],
    'call' => [
        'history'     => 'Lịch sử cuộc gọi.',
        'ice_servers' => 'Cấu hình kết nối cho cuộc gọi.',
        'ws_ticket'   => 'Đã cấp vé kết nối.',
        'declined'    => 'Đã từ chối cuộc gọi.',
    ],
    'event_log' => [
        'stored' => 'Đã nhận nhật ký.',
        'list'   => 'Nhật ký sự kiện.',
    ],
    'push' => [
        'registered' => 'Đã bật thông báo.',
    ],
    'chat_push' => [
        'image'     => '📷 Ảnh',
        'video'     => '🎬 Video',
        'voice'     => '🎤 Tin nhắn thoại',
        'file'      => '📎 Tệp',
        'files'     => '📎 Tệp: :count',
        'forwarded' => 'Đã chuyển tiếp',
    ],
    'invite' => [
        'link'    => 'Liên kết mời.',
        'rotated' => 'Đã tạo liên kết mời mới: liên kết cũ không còn dùng được.',
        'show'    => 'Lời mời.',
    ],

    'call_link' => [
        'own'     => 'Liên kết gọi của bạn.',
        'rotated' => 'Đã tạo liên kết mới: liên kết cũ không còn hoạt động.',
        'show'    => 'Liên kết cuộc gọi.',
        'joined'  => 'Bạn có thể gọi.',
    ],
    'chat' => [
        'list'                     => 'Danh sách cuộc trò chuyện.',
        'show'                     => 'Cuộc trò chuyện.',
        'opened'                   => 'Đã mở cuộc trò chuyện.',
        'messages'                 => 'Tin nhắn của cuộc trò chuyện.',
        'sent'                     => 'Đã gửi tin nhắn.',
        'read'                     => 'Đã đọc tin nhắn.',
        'reacted'                  => 'Đã lưu biểu cảm.',
        'reaction_removed'         => 'Đã bỏ biểu cảm.',
        'message_deleted'          => 'Đã xóa tin nhắn.',
        'forwarded'                => 'Đã chuyển tiếp tin nhắn.',
        'edited'                   => 'Đã sửa tin nhắn.',
        'file_uploaded'            => 'Đã tải tệp lên.',
        'file_allowed'             => 'Được phép truy cập tệp.',
        'translation_note_updated' => 'Đã lưu ghi chú cho bản dịch.',
    ],
    'chat_folder' => [
        'list'    => 'Thư mục trò chuyện.',
        'created' => 'Đã tạo thư mục.',
        'updated' => 'Đã lưu thư mục.',
        'deleted' => 'Đã xóa thư mục.',
    ],
    'user' => [
        'list'             => 'Danh sách người dùng.',
        'profile_updated'  => 'Đã lưu hồ sơ.',
        'avatar_updated'   => 'Đã cập nhật ảnh đại diện.',
        'avatar_deleted'   => 'Đã xóa ảnh đại diện.',
        'banned'           => 'Đã khóa người dùng.',
        'unbanned'         => 'Đã mở khóa người dùng.',
        'banned_list'      => 'Người dùng bị khóa.',
        'password_reset'   => 'Mật khẩu tạm thời đã sẵn sàng. Hãy gửi cho người dùng.',
        'password_changed' => 'Đã đổi mật khẩu.',
        'locale_updated'   => 'Đã lưu ngôn ngữ.',
    ],
    'vpn' => [
        'profiles'       => 'Hồ sơ VPN.',
        'access'         => 'Quyền dùng VPN.',
        'access_granted' => 'Đã cấp VPN.',
        'access_revoked' => 'Đã thu hồi VPN.',
    ],
];
