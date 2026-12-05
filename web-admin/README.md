# Hệ thống quản lý phòng trọ

Web Admin dùng Laravel 13, Blade và MySQL. App người thuê dùng Expo/React Native; hai phần hiện kết nối qua API Laravel.

## Chạy Web Admin và nạp dữ liệu mẫu

1. Bật MySQL trong XAMPP và tạo database `rental_management` (utf8mb4).
2. Trong thư mục `web-admin`, cài Composer dependencies, tạo `.env` từ `.env.example` nếu chưa có, rồi chạy:

```powershell
composer install
php artisan key:generate
php artisan migrate --seed
.\start-admin.cmd
```

Mở `http://127.0.0.1:8766/`. Seeder có thể chạy lại; nó tạo/cập nhật bộ tài khoản demo và thêm dữ liệu phòng mẫu mà không xóa các phòng khác.

## Tài khoản demo

| Khu vực | Email | Mật khẩu |
| --- | --- | --- |
| Admin | `admin@phongtro.local` | `Admin@PhongTro2026` |
| App người thuê | `tenant@phongtro.local` | `NguoiThue@2026!` |

Đây là thông tin **chỉ dùng cho máy demo/đồ án**. Không dùng các mật khẩu này trên máy chủ công khai. Tài khoản người thuê đã được liên kết với hợp đồng mẫu Dãy A, phòng P101.

## Dữ liệu mẫu

`php artisan db:seed --force` nạp 3 phòng, 2 hợp đồng, 5 phiếu thu, thông tin sổ tay phòng, một yêu cầu sửa chữa và một yêu cầu gia hạn. Các hóa đơn mẫu có nhiều kỳ để app minh họa cảnh báo tiêu thụ điện/nước tăng. Seeder giữ lại dữ liệu phòng khác trong database.

App Expo mặc định kết nối Laravel tại `127.0.0.1:8766` trên web và `10.0.2.2:8766` trên Android Emulator. Điện thoại thật cần đặt `EXPO_PUBLIC_RENTAL_API_URL` thành địa chỉ LAN của máy tính đang chạy Laravel.

## Tìm nhanh mã nguồn

| Đường dẫn | Chức năng |
| --- | --- |
| `routes/api.php` | Bảng route API tenant, đã nhóm auth, tổng quan, hỗ trợ, gói hàng và cộng đồng. |
| `app/Http/Controllers/Api/V1/Tenant/` | Mỗi controller xử lý một nhóm API tương ứng với tên file. |
| `app/Http/Middleware/Api/V1/EnsureTenantAccess.php` | Kiểm tra token, trạng thái tài khoản và quyền tenant trước khi vào API riêng tư. |
| `routes/web.php` | Route giao diện admin; mỗi nhóm form trỏ tới controller tương ứng. |
| `app/Http/Controllers/Admin/RentalController.php` | Dữ liệu dashboard và danh sách cho các mục quản trị. |
| `app/Http/Controllers/Admin/Rental/` | Thao tác admin chia theo phòng, hợp đồng, hóa đơn, bảo trì, yêu cầu hợp đồng và duyệt tin. |
| `resources/views/admin/rentals.blade.php` | Nội dung các mục quản trị; `shell.blade.php` là khung và sidebar. |
| `database/migrations/` | Lịch sử thay đổi cấu trúc bảng MySQL. |
| `database/seeders/RentalDemoSeeder.php` | Dữ liệu mẫu để thử các luồng quản trị và app người thuê. |

### Nhóm API tenant

Trong `routes/api.php`, giữ nguyên tiền tố `/api/v1/tenant` và sắp theo nhóm: đăng nhập/đăng xuất, tổng quan, báo sửa chữa/yêu cầu hợp đồng, Parcel Buddy, bài đăng cộng đồng. Các API cần đăng nhập được bảo vệ bởi `auth:sanctum` và `EnsureTenantAccess`.

Controller tương ứng nằm trong `app/Http/Controllers/Api/V1/Tenant/`: `AuthController`, `OverviewController`, `RepairController`, `LeaseRequestController`, `ParcelRequestController`, `CommunityPostController`.

### Nhóm route admin

URL và tên route hiện tại được giữ nguyên. `RoomController` quản lý phòng; `LeaseController` quản lý hợp đồng/liên kết người thuê; `LeaseRequestController` phản hồi đề nghị gia hạn/trả phòng; `InvoiceController` quản lý hóa đơn; `MaintenanceController` quản lý lịch bảo trì và tiến độ báo sửa chữa; `CommunityModerationController` duyệt tin ở ghép/sang nhượng.

## Kiểm tra

```powershell
php artisan test
npx expo lint
```
