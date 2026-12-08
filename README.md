# Hệ thống Quản lý Phòng trọ

Dự án gồm app người thuê Expo/React Native và cổng quản trị Laravel + MySQL. App lấy dữ liệu qua API phiên bản `v1`; trang quản trị thao tác trực tiếp với cùng cơ sở dữ liệu.

## Bản đồ thư mục

```text
nguyenkhanhhuy_appthltdd/
├── nguyenkhanhhuy-appthltdd/       # App người thuê (Expo)
│   ├── src/app/                    # Route Expo Router: trang chủ, tài chính, cộng đồng, thông báo, cá nhân
│   ├── src/api/                    # HTTP client và API được nhóm theo tính năng
│   └── src/features/rental/        # Giao diện, dữ liệu mẫu, cấu hình và tiện ích
└── web-admin/                      # Laravel, API, giao diện quản trị và MySQL
    ├── routes/apiApp.php           # API mà app người thuê gọi
    ├── routes/webAdmin.php         # Đường dẫn trang quản trị
    ├── app/Http/Controllers/
    │   ├── ApiApp/                 # Controller API mà app người thuê gọi
    │   └── Admin/                  # Auth admin và quản lý thuê/phòng theo nhóm
    ├── app/Http/Middleware/        # Middleware Admin và ApiApp được tách riêng
    ├── app/Http/Requests/          # FormRequest: Admin và ApiApp
    ├── app/Http/Resources/ApiApp/  # Định dạng dữ liệu JSON cho API app
    ├── app/Models/                 # Eloquent model theo các bảng phòng trọ
    ├── resources/views/admin/      # Giao diện Laravel Blade của trang quản trị
    ├── database/migrations/        # Cấu trúc bảng MySQL
    └── database/seeders/           # Dữ liệu mẫu ban đầu
```

## App người thuê

| Phần | File chính | Vai trò |
| --- | --- | --- |
| Route | `nguyenkhanhhuy-appthltdd/src/app/` | Mỗi file là một đường dẫn Expo Router; `_layout.jsx` bọc app shell. |
| App shell | `src/features/rental/RentalHome.jsx` | Đăng nhập, điều hướng tabs, tải dữ liệu và chọn nội dung theo route. |
| API client | `src/api/http-client.js`, `src/api/tenant/index.js` | Gửi request tới Laravel (kể cả upload ảnh multipart), gắn token Sanctum và nhóm endpoint theo tính năng. |
| Thành phần & style | `src/features/rental/components/`, `styles.js`, `theme.js` | Giao diện các màn hình, xem ảnh phóng to và design tokens dùng chung (lấy dữ liệu trực tiếp từ MySQL qua API). |
| Tiện ích | `src/features/rental/config.js`, `utils.js` | Tab, nhãn, định dạng ngày/tiền và chia chi phí. |

`src/features/rental-home.jsx` chỉ là file tương thích để `_layout.jsx` giữ nguyên đường import cũ.

## API người thuê

Các URL giữ tiền tố `/api/v1/tenant`. Route được khai báo và nhóm theo chức năng trong `web-admin/routes/apiApp.php`.

| Method | URL | Controller | Chức năng |
| --- | --- | --- | --- |
| POST | `/login` | `Tenant/AuthController@login` | Đăng nhập, cấp token. |
| POST | `/logout` | `Tenant/AuthController@logout` | Thu hồi token hiện tại. |
| GET | `/overview` | `Tenant/OverviewController@show` | Hồ sơ thuê, hóa đơn, cảnh báo, báo hỏng và dữ liệu cộng đồng. |
| POST | `/repairs` | `Tenant/RepairController@store` | Gửi yêu cầu sửa chữa. |
| POST | `/lease-requests` | `Tenant/LeaseRequestController@store` | Xin gia hạn hoặc báo dự kiến trả phòng. |
| POST | `/parcels` | `Tenant/ParcelRequestController@store` | Nhờ nhận hộ hàng. |
| POST | `/parcels/{id}/claim` | `Tenant/ParcelRequestController@claim` | Cư dân cùng dãy nhận giúp. |
| POST | `/parcels/{id}/complete` | `Tenant/ParcelRequestController@complete` | Xác nhận đã giao hàng. |
| POST | `/community-posts` | `Tenant/CommunityPostController@store` | Đăng gom đơn, thanh lý, ở ghép hoặc sang nhượng. |
| POST | `/community-posts/{id}/join` | `Tenant/CommunityPostController@join` | Đăng ký quan tâm bài đăng. |
| POST | `/community-posts/{id}/close` | `Tenant/CommunityPostController@close` | Chủ tin đóng bài. |

Các endpoint sau đăng nhập dùng middleware `EnsureTenantAccess`; lớp này kiểm tra tài khoản người thuê đang hoạt động và quyền của token.

## Web Admin

| Phần | File chính | Vai trò |
| --- | --- | --- |
| Route quản trị | `web-admin/routes/webAdmin.php` | Nối URL quản trị với controller theo chức năng. |
| Dashboard/list | `app/Http/Controllers/Admin/Rental/DashboardController.php` | Tải dữ liệu tổng quan và danh sách cho các mục quản trị. |
| Phòng | `app/Http/Controllers/Admin/Rental/RoomController.php` | Tạo phòng, sửa sổ tay và hướng dẫn an toàn. |
| Hợp đồng | `.../Rental/LeaseController.php`, `LeaseRequestController.php` | Quản lý hợp đồng, liên kết người thuê và phản hồi yêu cầu. |
| Hóa đơn | `.../Rental/InvoiceController.php` | Lập hóa đơn và ghi nhận đã thu. |
| Bảo trì | `.../Rental/MaintenanceController.php` | Lịch bảo trì và trạng thái báo hỏng. |
| Duyệt cộng đồng | `.../Rental/CommunityModerationController.php` | Duyệt hoặc từ chối tin ở ghép/sang nhượng. |
| Giao diện | `resources/views/admin/` | Blade hiển thị trang, sidebar và biểu mẫu. |
| Database | `database/migrations/`, `database/seeders/` | Tạo cấu trúc MySQL và nạp dữ liệu demo. |

Các thao tác nghiệp vụ đọc/ghi chính dùng Eloquent Models trong `app/Models/`; kiểm tra đầu vào được tách vào `app/Http/Requests/`; API trang tổng quan được định dạng qua `app/Http/Resources/TenantOverviewResource.php`. Các truy vấn thống kê hoặc join tổng hợp có thể tiếp tục dùng Query Builder.

## Chạy dự án

Hướng dẫn cài đặt, database và tài khoản demo nằm trong [web-admin/README.md](web-admin/README.md). App chạy tại thư mục `nguyenkhanhhuy-appthltdd` bằng `npm run web`; Laravel chạy tại `web-admin` bằng `start-admin.cmd` trên Windows.

## Kiểm tra

```powershell
# Laravel
php artisan test

# Expo
npm run lint
npx expo export --platform web
```
