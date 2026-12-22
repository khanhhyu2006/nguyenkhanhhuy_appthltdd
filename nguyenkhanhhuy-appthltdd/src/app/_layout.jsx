import { Slot } from 'expo-router';
import { RentalHome } from '../features/rental-home';

// Khung ứng dụng dùng chung quản lý trạng thái đăng nhập, thanh tab và nội dung từng tab.
export default function RootLayout() {
  return <RentalHome><Slot /></RentalHome>;
}
