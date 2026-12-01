# BillTrack

Đồ án theo dõi gói đăng ký và hóa đơn định kỳ.

| Thư mục | Nội dung |
| --- | --- |
| [Ứng dụng Expo](nguyenkhanhhuy-appthltdd/) | Quản lý gói, lịch gia hạn, ngân sách, lịch sử thanh toán và chia hóa đơn. |
| [Web Admin Laravel](web-admin/README.md) | Quản lý mẫu dịch vụ, tài khoản, nhắc hạn, hỗ trợ và kiểm định dữ liệu hóa đơn. |

## Chạy ứng dụng Expo

Từ thư mục nguyenkhanhhuy-appthltdd, chạy npm ci rồi npm run web để mở trên trình duyệt.

## Chạy Web Admin

Cài PHP 8.3 trở lên và Composer. Từ thư mục web-admin, chạy composer install, sao chép .env.example thành .env, chạy php artisan key:generate và chạy start-admin.cmd trên Windows.

Bật MySQL trong XAMPP, tạo cơ sở dữ liệu billtrack_admin, chạy php artisan migrate rồi tạo tài khoản quản trị nếu cần. Xem [hướng dẫn Web Admin](web-admin/README.md).

### Logo dịch vụ trên Expo

Chạy Web Admin Laravel và MySQL để Expo đọc logo từ API /api/v1/catalog/logos. Expo Web trên máy phát triển dùng http://127.0.0.1:8766. Nếu mở Expo trên điện thoại qua Wi-Fi, đặt EXPO_PUBLIC_BILLTRACK_API_URL trong tệp .env.local của ứng dụng thành địa chỉ máy chạy Laravel, ví dụ http://192.168.1.20:8766. Chạy php artisan serve --host=0.0.0.0 --port=8766 trên mạng cục bộ tin cậy rồi khởi động lại Expo.
