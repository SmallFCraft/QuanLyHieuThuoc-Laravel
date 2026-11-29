<?php

return [
    'home' => 'Trang chủ',
    'email_address' => 'Email',
    'password' => 'Mật khẩu',
    'visual' => [
        // Ba cặp luân chuyển trên cột ảnh; cặp 0 cũng là cặp hiển thị khi tắt JS
        // hoặc khi người dùng bật giảm chuyển động. Giữ cùng độ dài tương đối giữa
        // các cặp để khối chữ không nhảy chiều cao khi đổi.
        'pairs' => [
            [
                'headline' => 'Mua thuốc an tâm hơn',
                'subline' => 'Kiểm tra tương tác thuốc và nhận cảnh báo theo hồ sơ sức khỏe trước khi thanh toán.',
            ],
            [
                'headline' => 'Tư vấn cùng dược sĩ',
                'subline' => 'Hỏi trợ lý AI hoặc dược sĩ của nhà thuốc ngay trên trang.',
            ],
            [
                'headline' => 'Hiểu đúng trước khi dùng',
                'subline' => 'Tra công dụng, cách dùng và cảnh báo của thuốc trong vài giây.',
            ],
        ],
    ],
    'status_active' => 'Hoạt động',
    'status_inactive' => 'Không hoạt động',
    'confirm_password' => [
        'title' => 'Xác nhận mật khẩu',
        'description' => 'Vui lòng xác thực mật khẩu để tiếp tục.',
        'submit_btn' => 'Xác nhận',
    ],
    'password_new' => 'Mật khẩu mới',
    'login' => [
        'title' => 'Đăng nhập',
        'welcome' => 'Chào mừng bạn quay trở lại!',
        'forgot_password' => 'Quên mật khẩu?',
        'remember_me' => 'Ghi nhớ đăng nhập',
        'submit_btn' => 'Đăng nhập',
        'no_account' => 'Chưa có tài khoản?',
        'register_now' => 'Đăng ký ngay',
    ],
    'register' => [
        'title' => 'Đăng ký',
        'welcome' => 'Tạo tài khoản để bắt đầu mua sắm!',
        'fullname' => 'Họ và tên',
        'submit_btn' => 'Đăng ký',
        'already_have_account' => 'Đã có tài khoản?',
        'login_now' => 'Đăng nhập',
    ],
    'forgot_password' => [
        'title' => 'Quên mật khẩu',
        'description' => 'Nhập email của bạn để lấy lại mật khẩu.',
        'email_label' => 'Email đăng ký',
        'submit_btn' => 'Gửi liên kết lấy lại mật khẩu',
        'back_to_login' => 'Quay lại đăng nhập',
    ],
    'reset_password' => [
        'title' => 'Cài lại mật khẩu',
        'description' => 'Thiết lập mật khẩu mới cho tài khoản của bạn.',
        'submit_btn' => 'Cập nhật mật khẩu',
    ],
    'verify_email' => [
        'title' => 'Xác thực Email',
        'description' => 'Chúng tôi đã gửi một liên kết xác thực vào địa chỉ email của bạn. Vui lòng kiểm tra hộp thư đến.',
        'sent_success' => 'Một liên kết xác thực mới đã được gửi thành công.',
        'resend_btn' => 'Gửi lại Email xác thực',
        'logout' => 'Đăng xuất',
    ],
];
