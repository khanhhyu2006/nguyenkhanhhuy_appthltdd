// Local sample data used only when the sample login is offline.
import { dateKey, offsetDate, offsetMonth } from '../utils';

export function demoOverview() {
  const today = dateKey(new Date());
  const invoiceFor = (id, monthsAgo, electricity, water, paid) => {
    const period = offsetMonth(-monthsAgo) + '-01';
    const rent = 2600000;
    return {
      id, lease_id: 1, period, due_on: monthsAgo === 0 ? offsetDate(5) : period.slice(0, 7) + '-10',
      rent, electricity, water, electricity_cost: electricity * 3500, water_cost: water * 15000,
      service_cost: 80000, total: rent + electricity * 3500 + water * 15000 + 80000,
      paid_at: paid ? period : null,
    };
  };
  const latest = invoiceFor(1, 0, 170, 8, false);
  const invoices = [latest, invoiceFor(2, 1, 110, 5, true), invoiceFor(3, 2, 100, 5, true), invoiceFor(4, 3, 90, 4, true)];
  return {
    name: 'Nguyễn Minh Anh', user_id: -1, today,
    leases: [{ id: 1, starts_on: offsetDate(-60), ends_on: offsetDate(270), deposit: 2600000,
      building: 'Dãy A', code: 'P101', wifi_name: 'DayA-Resident', wifi_password: 'PhongTroDemo2026',
      emergency_contact_name: 'Ban quản lý', emergency_phone: '0901234567',
      fire_safety_notes: 'Bình chữa cháy cạnh cầu thang tầng 1. Lối thoát hiểm ở cuối hành lang.',
      house_rules: 'Giữ yên tĩnh sau 22:00. Khóa cổng sau khi ra vào.' }],
    invoices: { data: invoices, current_page: 1, last_page: 1 }, latest_invoice: latest,
    alerts: [latest], usage_alerts: [{ label: 'Điện', percent: 70 }, { label: 'Nước', percent: 71 }],
    repairs: [{ id: 1, title: 'Vòi nước lavabo bị rò', description: 'Nước nhỏ liên tục ở chân vòi.', status: 'accepted', created_at: today }],
    lease_requests: [{ id: 1, request_type: 'renew', requested_date: offsetDate(270), note: 'Xin trao đổi về việc gia hạn hợp đồng.', status: 'pending', owner_reply: null }],
    parcel_requests: [{ id: 1, description: 'Nhờ nhận hộ gói hàng nhỏ, không COD', status: 'open', author_id: 2, author_name: 'Lê Minh', room_code: 'P102' }],
    community_posts: [
      { id: 1, kind: 'group_buy', title: 'Gom đơn nước 20L', body: 'Mình đặt nước tối nay, ai cần thì nhắn để gom chung phí giao.', status: 'active', author_id: 2, author_name: 'Lê Minh', room_code: 'P102', price: null, participants_count: 3, joined_by_me: false },
      { id: 2, kind: 'market', title: 'Thanh lý quạt đứng', body: 'Quạt còn dùng tốt, xem và nhận tại dãy A.', status: 'active', author_id: 3, author_name: 'Trần An', room_code: 'P103', price: 250000, participants_count: 0, joined_by_me: false },
    ],
  };
}

