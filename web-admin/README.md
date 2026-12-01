# BillTrack Web Admin

Ứng dụng quản trị Laravel 13 dùng Blade và MySQL. Thiết lập mặc định kết nối đến cơ sở dữ liệu billtrack_admin trên máy cục bộ. XAMPP có thể cung cấp MariaDB qua trình điều khiển MySQL của Laravel.

## Cài đặt

Bật MySQL trong XAMPP rồi tạo cơ sở dữ liệu billtrack_admin với bảng mã utf8mb4. Từ thư mục web-admin, cài các gói bằng Composer và thực hiện:

```powershell
composer install
Copy-Item .env.example .env
php artisan key:generate
php artisan migrate
php artisan billtrack:create-admin admin@billtrack.local
.\start-admin.cmd
```

Nếu đã có .env, cập nhật cấu hình kết nối trong tệp hiện có. Nếu đã có tài khoản quản trị, dùng tài khoản đó. Mở [trang quản trị](http://127.0.0.1:8766/). Dự án cần PHP 8.3 trở lên và PDO MySQL.

Bộ kiểm thử sử dụng SQLite trong bộ nhớ để cách ly dữ liệu kiểm thử khỏi MySQL đang chạy.

## Cấu trúc

- app/Http/Controllers/Auth và app/Http/Middleware kiểm tra đăng nhập và quyền quản trị.
- app/Http/Controllers/Admin điều phối tổng quan, kho dữ liệu, chi tiết người dùng và vận hành.
- app/Http/Requests kiểm tra biểu mẫu đăng nhập và cấu hình.
- app/Models và database/migrations mô tả dữ liệu và các bảng.
- resources/views chứa layout và các trang Blade.
- public/admin.css và public/admin.js phục vụ giao diện và các thao tác biểu mẫu.

Nhắc hạn và cảnh báo tăng giá được ghi vào cơ sở dữ liệu. Gửi qua Telegram, thông báo trên thiết bị và bóc tách AI cần dịch vụ tích hợp riêng. Hủy theo dõi chỉ cập nhật trạng thái trong BillTrack.

## Nhắc gia hạn tự động

Khách hàng mở http://127.0.0.1:8766/customer/login và đặt mốc nhắc riêng cho từng gói. Nếu cần đặt mật khẩu cho tài khoản mẫu đã có, chạy php artisan billtrack:set-customer-password sample-1@billtrack.example và nhập mật khẩu theo lời nhắc.

Chạy start-reminders.cmd ở cửa sổ PowerShell riêng để Laravel kiểm tra mỗi 15 phút. Có thể chạy php artisan billtrack:remind-renewals để kiểm tra và tạo nhắc ngay. Trên máy chủ, thiết lập cron chạy php artisan schedule:run mỗi phút.

Thông báo được ghi vào hộp thông báo của khách hàng. Đường dẫn hủy lấy từ trường URL hủy gói trong Kho mẫu dịch vụ. Đường dẫn mở trang của nhà cung cấp để khách hàng xác nhận việc hủy theo quy trình của dịch vụ đó.

## Bảo mật và vận hành

- Thiết lập vai trò qua php artisan billtrack:admin-security EMAIL --level=super hoặc --level=moderator. Quản trị viên cũ mặc định là Super Admin. Thêm --enable-2fa để thiết lập mã từ ứng dụng xác thực. Super Admin đã bật 2FA có thể tạo token chỉ đọc cho API GET /api/v1/admin/status từ trang Cấu hình và tác vụ.
- Chạy start-worker.cmd để xử lý hàng đợi database. Chạy start-reminders.cmd để duy trì lịch quét gia hạn. Bật BILLTRACK_EXCHANGE_SYNC=true để tự đồng bộ tỷ giá tham chiếu hằng ngày, hoặc bấm đồng bộ trong trang cấu hình.
- Hóa đơn rõ định dạng được xử lý bằng Regex. Đặt GEMINI_API_KEY để cho phép thử Gemini với ảnh hoặc nội dung còn thiếu. Đặt BILLTRACK_INBOUND_DOMAIN và MAILGUN_WEBHOOK_SIGNING_KEY để cấp địa chỉ và xử lý yêu cầu Mailgun đã ký tại /api/v1/inbound/mailgun. Cần khai báo tuyến nhận thư tại Mailgun.
- Giữ BILLTRACK_DELIVER_NOTICES=false cho dữ liệu mẫu. Chỉ bật khi có sự đồng ý từ người nhận và cấu hình SMTP hoặc TELEGRAM_BOT_TOKEN trên máy chủ. Ngoài các kênh này, thông báo vẫn có trong cổng khách hàng.
- Nếu PHP báo lỗi CA trên Windows, đặt BILLTRACK_CA_BUNDLE trỏ đến tệp PEM chứa CA tin cậy của máy. Kết nối HTTPS luôn xác minh chứng chỉ.
- API /api/v1/catalog/templates trả về kho mẫu đang mở, gồm gói cước và hướng dẫn hủy. Expo hiện dùng endpoint logo.
