<?php

declare(strict_types=1);

// Названия полей сгруппированы по формам: одно имя поля в разных запросах может значить разное
return [
    'register' => [
        'name'        => 'tên',
        'username'    => 'tên người dùng',
        'email'       => 'email',
        'password'    => 'mật khẩu',
        'device_name' => 'tên thiết bị',
        'invite_code' => 'lời mời',
    ],
    'login' => [
        'email'       => 'email',
        'password'    => 'mật khẩu',
        'device_name' => 'tên thiết bị',
    ],
    'user_list' => [
        'search' => 'tìm kiếm',
    ],
    'password_change' => [
        'current_password' => 'mật khẩu hiện tại',
        'password'         => 'mật khẩu mới',
    ],
    'profile' => [
        'name'     => 'tên',
        'username' => 'tên người dùng',
        'avatar'   => 'ảnh đại diện',
    ],
    'profile_locale' => [
        'locale' => 'ngôn ngữ',
    ],
    'chat_open' => [
        'user_id' => 'người nhận',
    ],
    'chat_message' => [
        'body'             => 'nội dung tin nhắn',
        'client_id'        => 'mã tin nhắn',
        'attachment_ids'   => 'tệp',
        'attachment_ids.*' => 'tệp',
    ],
    'chat_attachment' => [
        'file'    => 'tệp',
        'name'    => 'tên tệp',
        'voice'   => 'tin nhắn thoại',
        'as_file' => 'không nén',
    ],
    'chat_read' => [
        'message_id' => 'tin nhắn',
    ],
    'chat_history' => [
        'before_id' => 'tin nhắn',
    ],
    'chat_list' => [
        'folder_id' => 'thư mục',
        'page'      => 'trang',
    ],
    'chat_forward' => [
        'message_id' => 'tin nhắn',
        'client_id'  => 'mã tin nhắn',
    ],
    'chat_reaction' => [
        'emoji' => 'biểu cảm',
    ],
    'chat_folder' => [
        'name' => 'tên thư mục',
    ],
    'chat_translation_note' => [
        'note' => 'ghi chú cho bản dịch',
    ],
    'call_link_join' => [
        'name'        => 'tên',
        'device_name' => 'tên thiết bị',
    ],
    'client_events' => [
        'device_id'      => 'mã thiết bị',
        'platform'       => 'nền tảng',
        'app_version'    => 'phiên bản ứng dụng',
        'sent_at'        => 'thời gian gửi',
        'events'         => 'sự kiện',
        'events.*.at'    => 'thời gian sự kiện',
        'events.*.event' => 'sự kiện',
        'events.*.level' => 'mức độ',
        'events.*.data'  => 'dữ liệu sự kiện',
    ],
    'event_log' => [
        'user_id'       => 'người dùng',
        'device_id'     => 'thiết bị',
        'source'        => 'nguồn',
        'problems_only' => 'chỉ sự cố',
        'hide_requests' => 'ẩn yêu cầu',
        'before_id'     => 'trước sự kiện',
        'limit'         => 'số lượng',
    ],
    'push_device' => [
        'token' => 'mã thiết bị',
    ],
    'call_decline' => [
        'token' => 'mã từ chối',
    ],
];
