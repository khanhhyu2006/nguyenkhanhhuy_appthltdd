// Profile screen: resident card, active leases, room handbook with Wi-Fi copy, lease requests, and sign out.
import * as Clipboard from 'expo-clipboard';
import {
  BookOpen,
  CalendarDays,
  Check,
  Copy,
  FileText,
  LogOut,
  Phone,
  ShieldAlert,
  Wifi,
} from 'lucide-react-native';
import { useState } from 'react';
import { Pressable, Text, TextInput, View } from 'react-native';
import s from '../styles';
import { colors } from '../theme';
import { date, money } from '../utils';
import Action from './Action';

function getInitials(name) {
  const parts = String(name || 'NT').trim().split(/\s+/).filter(Boolean);
  if (parts.length === 1) return parts[0].slice(0, 2).toUpperCase();
  return (parts[0][0] + parts[parts.length - 1][0]).toUpperCase();
}

export default function ProfileSection({
  data,
  email,
  activeLeases,
  selectedLease,
  leaseRequestType,
  setLeaseRequestType,
  leaseRequestDate,
  setLeaseRequestDate,
  leaseRequestNote,
  setLeaseRequestNote,
  busy,
  onCreateLeaseRequest,
  onLogout,
}) {
  const [copiedId, setCopiedId] = useState(null);

  async function copyWifiPassword(leaseId, password) {
    try {
      await Clipboard.setStringAsync(password);
      setCopiedId(leaseId);
      setTimeout(() => setCopiedId((prev) => (prev === leaseId ? null : prev)), 2000);
    } catch {
      // Ignore clipboard failures on restricted environments.
    }
  }

  return (
    <>
      <View style={[s.card, { flexDirection: 'row', alignItems: 'center', gap: 14 }]}>
        <View style={s.avatar}>
          <Text style={s.avatarText}>{getInitials(data.name)}</Text>
        </View>
        <View style={{ flex: 1, gap: 3 }}>
          <Text style={[s.heading, { fontSize: 18 }]}>{data.name}</Text>
          <Text style={s.muted}>{email}</Text>
        </View>
      </View>

      <Text style={s.sectionTitle}>Hợp đồng thuê</Text>
      {data.leases.length ? (
        data.leases.map((lease) => {
          const isCurrent = lease.starts_on <= data.today && lease.ends_on >= data.today;
          return (
            <View style={s.card} key={lease.id}>
              <View style={s.line}>
                <View style={s.inlineHeading}>
                  <FileText size={18} color={colors.primary} />
                  <Text style={s.heading}>{lease.building} · Phòng {lease.code}</Text>
                </View>
                <View
                  style={[
                    s.badge,
                    isCurrent
                      ? { backgroundColor: colors.successSoft, borderColor: '#86EFAC' }
                      : { backgroundColor: colors.surfaceMuted, borderColor: colors.border },
                  ]}
                >
                  <Text style={[s.badgeText, { color: isCurrent ? colors.success : colors.inkMuted }]}>
                    {isCurrent ? 'Đang hiệu lực' : 'Đã kết thúc'}
                  </Text>
                </View>
              </View>
              <View style={s.line}>
                <Text style={s.muted}>Thời hạn: {date(lease.starts_on)} – {date(lease.ends_on)}</Text>
                <Text style={s.heading}>Cọc {money(lease.deposit)}</Text>
              </View>
            </View>
          );
        })
      ) : (
        <View style={s.cardMuted}>
          <Text style={s.muted}>Chưa có hợp đồng nào được liên kết với tài khoản của bạn.</Text>
        </View>
      )}

      {activeLeases.map((lease) => (
        <View style={s.card} key={`guide-${lease.id}`}>
          <View style={s.inlineHeading}>
            <BookOpen size={19} color={colors.primary} />
            <Text style={s.heading}>Sổ tay phòng · {lease.building} {lease.code}</Text>
          </View>

          <View style={s.cardMuted}>
            <View style={s.line}>
              <View style={s.inlineHeading}>
                <Wifi size={16} color={colors.primary} />
                <Text style={s.fieldLabel}>Wi-Fi: {lease.wifi_name || 'Chủ trọ chưa cập nhật'}</Text>
              </View>
              {lease.wifi_password ? (
                <Pressable
                  accessibilityRole="button"
                  accessibilityLabel="Sao chép mật khẩu Wi-Fi"
                  onPress={() => copyWifiPassword(lease.id, lease.wifi_password)}
                  style={[s.chip, { minHeight: 34, paddingHorizontal: 10, paddingVertical: 5 }]}
                >
                  {copiedId === lease.id ? (
                    <Check size={14} color={colors.success} />
                  ) : (
                    <Copy size={14} color={colors.primary} />
                  )}
                  <Text style={[s.caption, { color: copiedId === lease.id ? colors.success : colors.primary }]}>
                    {copiedId === lease.id ? 'Đã chép' : 'Chép mật khẩu'}
                  </Text>
                </Pressable>
              ) : null}
            </View>
            {lease.wifi_password ? (
              <Text selectable style={s.muted}>Mật khẩu: {lease.wifi_password}</Text>
            ) : null}
          </View>

          <View style={s.inlineHeading}>
            <Phone size={16} color={colors.teal} />
            <Text style={s.bodyText}>
              {lease.emergency_contact_name || lease.emergency_phone
                ? `${lease.emergency_contact_name || 'Ban quản lý'}${lease.emergency_phone ? ` · ${lease.emergency_phone}` : ''}`
                : 'Chưa có số liên hệ khẩn cấp.'}
            </Text>
          </View>

          {lease.fire_safety_notes ? (
            <View style={s.notice}>
              <View style={s.inlineHeading}>
                <ShieldAlert size={16} color={colors.amberDark} />
                <Text style={[s.fieldLabel, { color: colors.amberDark }]}>An toàn & PCCC</Text>
              </View>
              <Text style={s.muted}>{lease.fire_safety_notes}</Text>
            </View>
          ) : null}

          {lease.house_rules ? (
            <View style={s.cardMuted}>
              <Text style={s.fieldLabel}>Nội quy khu trọ</Text>
              <Text style={s.muted}>{lease.house_rules}</Text>
            </View>
          ) : null}

          {!lease.wifi_name && !lease.emergency_phone && !lease.fire_safety_notes && !lease.house_rules ? (
            <Text style={s.muted}>Chủ trọ chưa thêm hướng dẫn cho phòng này.</Text>
          ) : null}
        </View>
      ))}

      {selectedLease ? (
        <View style={s.card}>
          <View style={s.inlineHeading}>
            <CalendarDays size={19} color={colors.primary} />
            <Text style={s.heading}>Kế hoạch hợp đồng</Text>
          </View>
          <Text style={s.muted}>
            Gửi chủ trọ ngày bạn muốn gia hạn hoặc dự kiến trả phòng. Đây là yêu cầu trao đổi, chưa tự thay đổi hợp đồng.
          </Text>
          <View style={s.grid}>
            <Pressable
              accessibilityRole="button"
              accessibilityState={{ selected: leaseRequestType === 'renew' }}
              onPress={() => setLeaseRequestType('renew')}
              style={[s.chip, leaseRequestType === 'renew' && s.chipActive]}
            >
              <Text style={[s.chipText, leaseRequestType === 'renew' && s.chipTextActive]}>Xin gia hạn</Text>
            </Pressable>
            <Pressable
              accessibilityRole="button"
              accessibilityState={{ selected: leaseRequestType === 'move_out' }}
              onPress={() => setLeaseRequestType('move_out')}
              style={[s.chip, leaseRequestType === 'move_out' && s.chipActive]}
            >
              <Text style={[s.chipText, leaseRequestType === 'move_out' && s.chipTextActive]}>Báo dự kiến trả phòng</Text>
            </Pressable>
          </View>

          <View style={s.fieldGroup}>
            <Text style={s.fieldLabel}>Ngày dự kiến (YYYY-MM-DD) *</Text>
            <TextInput
              style={s.input}
              accessibilityLabel="Ngày dự kiến"
              placeholder="Ví dụ: 2027-06-30"
              placeholderTextColor={colors.inkMuted}
              maxLength={10}
              value={leaseRequestDate}
              onChangeText={setLeaseRequestDate}
            />
          </View>

          <View style={s.fieldGroup}>
            <Text style={s.fieldLabel}>Ghi chú thêm</Text>
            <TextInput
              style={[s.input, s.multiline]}
              accessibilityLabel="Ghi chú cho chủ trọ"
              placeholder="Nội dung muốn trao đổi cùng chủ trọ (không bắt buộc)"
              placeholderTextColor={colors.inkMuted}
              multiline
              maxLength={1000}
              value={leaseRequestNote}
              onChangeText={setLeaseRequestNote}
            />
          </View>

          <Action
            label={busy ? 'Đang gửi yêu cầu...' : 'Gửi yêu cầu'}
            disabled={busy || !/^\d{4}-\d{2}-\d{2}$/.test(leaseRequestDate)}
            onPress={onCreateLeaseRequest}
          />

          {(data.lease_requests ?? []).map((item) => (
            <View style={s.cardMuted} key={item.id}>
              <View style={s.line}>
                <Text style={s.heading}>
                  {item.request_type === 'renew' ? 'Xin gia hạn' : 'Báo trả phòng'} · {date(item.requested_date)}
                </Text>
                <Text style={s.caption}>
                  {item.status === 'pending' ? 'Đang chờ' : item.status === 'accepted' ? 'Đã đồng ý' : 'Từ chối'}
                </Text>
              </View>
              {item.owner_reply ? <Text style={s.muted}>Phản hồi: {item.owner_reply}</Text> : null}
            </View>
          ))}
        </View>
      ) : null}

      <Action label="Đăng xuất" variant="danger" icon={LogOut} disabled={busy} onPress={onLogout} />
    </>
  );
}
