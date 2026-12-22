// Nhãn điều hướng, danh mục và trạng thái dùng chung.
import { House, WalletCards, UsersRound, UserRound } from 'lucide-react-native';

export const tabs = [
  { path: '/', label: 'Trang chủ', icon: House },
  { path: '/tai-chinh', label: 'Tài chính', icon: WalletCards },
  { path: '/cong-dong', label: 'Cộng đồng', icon: UsersRound },
  { path: '/ca-nhan', label: 'Cá nhân', icon: UserRound },
];

export const fees = [
  ['rent', 'Tiền phòng', '#EFF6FF', '#1E40AF'],
  ['electricity_cost', 'Tiền điện', '#FFFBEB', '#B45309'],
  ['water_cost', 'Tiền nước', '#F0F9FF', '#0369A1'],
  ['service_cost', 'Phí dịch vụ', '#ECFDF5', '#047857'],
];

export const communityKinds = [
  { key: 'market', label: 'Thanh lý đồ', badge: 'Thanh lý đồ', color: '#B45309', bg: '#FFFBEB', border: '#FDE68A' },
  { key: 'group_buy', label: 'Gom đơn', badge: 'Gom đơn', color: '#0369A1', bg: '#F0F9FF', border: '#BAE6FD' },
  { key: 'roommate', label: 'Tìm ở ghép', badge: 'Ở ghép', color: '#1E40AF', bg: '#EFF6FF', border: '#BFDBFE' },
  { key: 'sublease', label: 'Sang nhượng', badge: 'Sang nhượng', color: '#047857', bg: '#ECFDF5', border: '#A7F3D0' },
];

export const communityKindMap = Object.fromEntries(communityKinds.map((item) => [item.key, item]));

export const itemConditions = [
  { key: 'like_new', label: 'Như mới' },
  { key: 'good', label: 'Còn tốt' },
  { key: 'used', label: 'Đã sử dụng' },
  { key: 'free', label: 'Tặng miễn phí' },
];

export const itemConditionLabels = Object.fromEntries(itemConditions.map((item) => [item.key, item.label]));

export const MAX_POST_IMAGES = 4;
export const MAX_REPAIR_IMAGES = 3;

export const assetConditionLabels = {
  new: 'Mới 100%',
  good: 'Tốt',
  fair: 'Trầy xước nhẹ',
  damaged: 'Hư hỏng',
};

export const residenceStatusLabels = {
  pending: 'Chờ khai báo',
  declared: 'Đã khai báo',
  expired: 'Đã hết hạn',
};

export const repairTimelineSteps = [
  { key: 'submitted', label: 'Đã gửi' },
  { key: 'accepted', label: 'Tiếp nhận' },
  { key: 'scheduled', label: 'Thợ đến' },
  { key: 'completed', label: 'Hoàn tất' },
];

export const paymentMethods = [
  { key: 'bank_transfer', label: 'Chuyển khoản QR', sub: 'Quét mã ngân hàng 24/7' },
  { key: 'momo', label: 'Ví MoMo', sub: 'Thanh toán nhanh MoMo' },
  { key: 'vnpay', label: 'VNPay QR', sub: 'Mọi ngân hàng nội địa' },
  { key: 'zalopay', label: 'ZaloPay', sub: 'Thanh toán ví ZaloPay' },
];

export const paymentMethodLabels = {
  bank_transfer: 'Chuyển khoản QR',
  momo: 'Ví MoMo',
  vnpay: 'VNPay QR',
  zalopay: 'ZaloPay',
  deposit_offset: 'Cấn trừ tiền cọc',
  cash: 'Tiền mặt / Chủ trọ xác nhận',
};

export const depositTransactionLabels = {
  initial: 'Nhận cọc ban đầu',
  last_month_offset: 'Cấn trừ tháng cuối',
  overdue_auto_offset: 'Tự động trừ quá hạn',
  manual_offset: 'Cấn trừ hóa đơn',
  deduction: 'Khấu trừ thiệt hại',
  top_up: 'Bổ sung tiền cọc',
  refund: 'Hoàn trả cọc',
};

export const repairStatus = {
  submitted: 'Mới gửi',
  accepted: 'Đã tiếp nhận',
  scheduled: 'Thợ đang đến',
  completed: 'Đã sửa xong',
};

export const repairTimeSlots = [
  '08:00 - 10:00',
  '10:00 - 12:00',
  '14:00 - 16:00',
  '16:00 - 18:00',
  '18:00 - 20:00',
];
