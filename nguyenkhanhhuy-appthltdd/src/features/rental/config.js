// Shared navigation labels, categories, and status labels.
import { House, WalletCards, UsersRound, UserRound } from 'lucide-react-native';

export const tabs = [
  { path: '/', label: 'Trang chủ', icon: House },
  { path: '/tai-chinh', label: 'Tài chính', icon: WalletCards },
  { path: '/cong-dong', label: 'Cộng đồng', icon: UsersRound },
  { path: '/ca-nhan', label: 'Cá nhân', icon: UserRound },
];

export const fees = [
  ['rent', 'Tiền phòng', '#EBF1FF', '#1E3A8A'],
  ['electricity_cost', 'Tiền điện', '#FEF3C7', '#92400E'],
  ['water_cost', 'Tiền nước', '#E0F2FE', '#075985'],
  ['service_cost', 'Phí dịch vụ', '#F3E8FF', '#6B21A8'],
];

export const communityKinds = [
  { key: 'market', label: 'Pass đồ', badge: 'Pass đồ', color: '#B45309', bg: '#FEF3C7', border: '#FDE68A' },
  { key: 'group_buy', label: 'Gom đơn', badge: 'Gom đơn', color: '#0E7490', bg: '#E0F2FE', border: '#BAE6FD' },
  { key: 'roommate', label: 'Tìm ở ghép', badge: 'Ở ghép', color: '#4F46E5', bg: '#EEF2FF', border: '#C7D2FE' },
  { key: 'sublease', label: 'Sang nhượng', badge: 'Sang nhượng', color: '#0F5944', bg: '#E3F2EC', border: '#B9DDD0' },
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
  cash: 'Tiền mặt / Chủ trọ xác nhận',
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
