// Shared navigation labels, categories, demo credentials, and status labels.
import { House, LayoutGrid, UsersRound, UserRound } from 'lucide-react-native';

export const tabs = [
  { path: '/', label: 'Trang chủ', icon: House },
  { path: '/danh-muc', label: 'Danh mục', icon: LayoutGrid },
  { path: '/cong-dong', label: 'Cộng đồng', icon: UsersRound },
  { path: '/ca-nhan', label: 'Cá nhân', icon: UserRound },
];
export const fees = [
  ['rent', 'Tiền phòng', '#E5EBFF'], ['electricity_cost', 'Tiền điện', '#FFF0CF'],
  ['water_cost', 'Tiền nước', '#DCEFFA'], ['service_cost', 'Phí dịch vụ', '#EAE2FA'],
];
export const DEMO_EMAIL = 'tenant@phongtro.local';
export const DEMO_PASSWORD = 'NguoiThue@2026!';
export const repairStatus = { submitted: 'Mới gửi', accepted: 'Đã tiếp nhận', scheduled: 'Thợ đang đến', completed: 'Đã sửa xong' };

