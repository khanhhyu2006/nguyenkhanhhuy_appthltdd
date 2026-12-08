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

Mở `http://127.0.0.1:8000/`. Seeder có thể chạy lại; nó tạo/cập nhật bộ tài khoản demo và thêm dữ liệu phòng mẫu mà không xóa các phòng khác.

## Tài khoản demo

| Khu vực | Email | Mật khẩu |
| --- | --- | --- |
| Admin | `admin@phongtro.local` | `Admin@PhongTro2026` |
| App người thuê | `tenant@phongtro.local` | `NguoiThue@2026!` |
| App người ở ghép | `roommate@phongtro.local` | `NguoiOChung@2026!` |

Đây là thông tin **chỉ dùng cho máy demo/đồ án**. Không dùng các mật khẩu này trên máy chủ công khai. Tài khoản người thuê chính và người ở ghép được liên kết với hợp đồng mẫu Dãy A, phòng P101.

## Dữ liệu mẫu

`php artisan db:seed --force` nạp 3 phòng, 2 hợp đồng, 5 phiếu thu, thông tin sổ tay phòng, một yêu cầu sửa chữa và một yêu cầu gia hạn. Các hóa đơn mẫu có nhiều kỳ để app minh họa cảnh báo tiêu thụ điện/nước tăng. Seeder giữ lại dữ liệu phòng khác trong database.

App Expo mặc định kết nối Laravel tại `127.0.0.1:8000` trên web và `10.0.2.2:8000` trên Android Emulator. Điện thoại thật cần đặt `EXPO_PUBLIC_RENTAL_API_URL` thành địa chỉ LAN của máy tính đang chạy Laravel, ví dụ `http://192.168.1.20:8000`.

## Tìm nhanh mã nguồn

| Đường dẫn | Chức năng |
| --- | --- |
| `routes/apiApp.php` | Route API dành cho app người thuê, nhóm đăng nhập, tổng quan, hỗ trợ, gói hàng và cộng đồng. |
| `app/Http/Controllers/ApiApp/` | Controller cho các API mà app người thuê gọi. |
| `app/Http/Middleware/ApiApp/EnsureTenantAccess.php` | Kiểm tra token, trạng thái tài khoản và quyền tenant trước khi vào API riêng tư. |
| `routes/webAdmin.php` | Route giao diện web admin; mỗi nhóm trang/form trỏ tới controller tương ứng. |
| `app/Http/Controllers/Admin/Auth/` | Đăng nhập admin và xác thực hai lớp. |
| `app/Http/Controllers/Admin/Rental/DashboardController.php` | Dữ liệu dashboard và danh sách cho các mục quản trị. |
| `app/Http/Controllers/Admin/Rental/` | Thao tác admin chia theo phòng, hợp đồng, hóa đơn, bảo trì, yêu cầu hợp đồng và duyệt tin. |
| `app/Http/Middleware/Admin/EnsureAdministrator.php` | Xác thực quyền truy cập các trang quản trị. |
| `app/Http/Requests/Admin/LoginRequest.php` | Kiểm tra dữ liệu đăng nhập admin. |
| `app/Http/Requests/Admin/` và `app/Http/Requests/ApiApp/` | FormRequest tách quy tắc kiểm tra dữ liệu theo nghiệp vụ và vai trò. |
| `app/Models/` | Eloquent model ánh xạ các bảng phòng, hợp đồng, hóa đơn, sửa chữa và cộng đồng. |
| `app/Http/Resources/ApiApp/` | Chọn và định dạng dữ liệu JSON trả về; `TenantOverviewResource` đang dùng cho API trang tổng quan. |
| `resources/views/admin/rentals.blade.php` | Nội dung các mục quản trị; `shell.blade.php` là khung và sidebar. |
| `database/migrations/` | Lịch sử thay đổi cấu trúc bảng MySQL. |
| `database/seeders/RentalDemoSeeder.php` | Dữ liệu mẫu để thử các luồng quản trị và app người thuê. |

Trong mục **Hợp đồng thuê**, admin có thể thêm thành viên theo từng hợp đồng. Nếu email đã có tài khoản app, hệ thống liên kết ngay để người ở ghép xem chung hợp đồng và hóa đơn; bấm **Đã rời phòng** sẽ lưu lịch sử và dừng quyền truy cập hợp đồng đó.

### Nhóm API tenant

Trong `routes/apiApp.php`, giữ nguyên tiền tố `/api/v1/tenant` và sắp theo nhóm: đăng nhập/đăng xuất, tổng quan, báo sửa chữa/yêu cầu hợp đồng, Parcel Buddy, bài đăng cộng đồng. Các API cần đăng nhập được bảo vệ bởi `auth:sanctum` và `EnsureTenantAccess`.

Controller tương ứng nằm trong `app/Http/Controllers/ApiApp/`: `AuthController`, `OverviewController`, `RepairController`, `LeaseRequestController`, `ParcelRequestController`, `CommunityPostController`.

### Cây thư mục backend hiện tại

```text
web-admin/
├── app/
│   ├── Http/
│   │   ├── Controllers/
│   │   │   ├── Controller.php
│   │   │   ├── Admin/
│   │   │   │   ├── Auth/                 # LoginController, AdminSecurityController
│   │   │   │   └── Rental/               # Dashboard, phòng, hợp đồng, hóa đơn, bảo trì
│   │   │   └── ApiApp/                   # API dành cho app người thuê
│   │   ├── Middleware/
│   │   │   ├── Admin/                    # Quyền truy cập trang admin
│   │   │   └── ApiApp/                   # Quyền truy cập API người thuê
│   │   ├── Requests/
│   │   │   ├── Admin/                    # Xác thực dữ liệu form quản trị
│   │   │   └── ApiApp/                   # Xác thực dữ liệu gửi từ app người thuê
│   │   └── Resources/ApiApp/             # Chuẩn hóa JSON API theo từng model
│   ├── Models/                           # User, Room, Lease, Invoice, Repair, Community...
│   └── Providers/
├── database/
│   ├── factories/
│   ├── migrations/                       # Tên có timestamp theo chuẩn Laravel
│   └── seeders/
├── routes/                               # webAdmin.php, apiApp.php, console.php
└── tests/                                # Feature và Unit
```

Các `Model`, `FormRequest` và `Resource` được đặt trong từng file riêng theo nghiệp vụ phòng trọ. Models ánh xạ bảng MySQL và quan hệ; FormRequest kiểm tra dữ liệu đầu vào; Resources lọc và định dạng JSON. Các tên `Brand`, `Category`, `Product` trong ví dụ được thay bằng các thực thể thực tế như `Room`, `Lease`, `Invoice`, `Repair` và `CommunityPost`.

Các thao tác tạo/cập nhật phòng, hợp đồng, hóa đơn, bảo trì, yêu cầu và tin cộng đồng sử dụng Eloquent Models. Dashboard và một số truy vấn tổng hợp vẫn dùng Query Builder để phục vụ thống kê/joins; API tổng quan đưa dữ liệu qua `TenantOverviewResource` và giữ nguyên cấu trúc mà mobile đang dùng.

### Nhóm route admin

URL và tên route hiện tại được giữ nguyên. `RoomController` quản lý phòng; `LeaseController` quản lý hợp đồng/liên kết người thuê; `LeaseRequestController` phản hồi đề nghị gia hạn/trả phòng; `InvoiceController` quản lý hóa đơn; `MaintenanceController` quản lý lịch bảo trì và tiến độ báo sửa chữa; `CommunityModerationController` duyệt tin ở ghép/sang nhượng.

## Kiểm tra

```powershell
php artisan test
npx expo lint
```
