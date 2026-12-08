# Cấu trúc giao diện quản trị

Mỗi thư mục nghiệp vụ có trang danh sách `index.blade.php` và nội dung chi tiết/biểu mẫu riêng theo dữ liệu của chính mục đó. Các thao tác CRUD được đặt trong cùng thư mục; controller chọn đúng view và nạp dữ liệu.

| Thư mục | Bảng MySQL liên quan | Giao diện trong thư mục |
|---|---|---|
| `overview/` | Tổng hợp nhiều bảng | `index` |
| `rooms/` | `rental_rooms` | `index`, `show`, `create`, `edit`, `delete`, `detail-content`, `form-fields` |
| `tenants/` | `users`, liên kết qua `rental_leases`, `rental_lease_members` | `index`, `show`, `edit`, `detail-content`, `form-fields`; cấp/liên kết tài khoản từ hợp đồng |
| `leases/` | `rental_leases`, `rental_lease_members`, `rental_deposit_transactions` | `index`, `show`, `create`, `edit`, `delete`, `detail-content`, `form-fields` |
| `invoices/` | `rental_invoices` | `index`, `show`, `create`, `edit`, `delete`, `detail-content`, `form-fields` |
| `maintenance/` | `rental_maintenance` | `index`, `show`, `create`, `edit`, `delete`, `detail-content`, `form-fields` |
| `repairs/` | `rental_repairs` | `index`, `show`, `edit`, `detail-content`, `form-fields`; người thuê tạo yêu cầu, admin cập nhật trạng thái |
| `lease-requests/` | `rental_lease_requests` | `index`, `show`, `edit`, `detail-content`, `form-fields`; admin phản hồi yêu cầu |
| `community-posts/` | `rental_community_posts`, `rental_community_post_images`, `rental_community_post_members` | `index`, `show`, `edit`, `detail-content`, `form-fields`; admin duyệt tin |
| `parcel-requests/` | `rental_parcel_requests` | `index`, `show`, `detail-content`; yêu cầu được gửi từ app người thuê |

Mỗi `detail-content.blade.php` và `form-fields.blade.php` chứa giao diện đặc thù cho module đó, không còn điều kiện chọn nhiều loại bảng trong một file nội dung dùng chung. Một số bảng không hỗ trợ đủ tạo/sửa/xóa trực tiếp; giao diện chỉ hiện thao tác backend đang hỗ trợ để bảo toàn lịch sử.
