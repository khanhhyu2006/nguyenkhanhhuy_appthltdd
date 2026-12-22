// Profile screen: resident card, active leases, room handbook with Wi-Fi copy & quick call, room inventory, CCCD/residence status, and sign out.
import * as Clipboard from 'expo-clipboard';
import {
  BadgeCheck,
  BookOpen,
  CalendarDays,
  Check,
  ChevronDown,
  ChevronUp,
  Copy,
  Eye,
  EyeOff,
  FileText,
  KeyRound,
  LogOut,
  Package,
  Phone,
  ShieldAlert,
  Wifi,
} from 'lucide-react-native';
import { useState } from 'react';
import { Linking, Pressable, Text, TextInput, View } from 'react-native';
import s from '../styles';
import { colors } from '../theme';
import { assetConditionLabels, residenceStatusLabels } from '../config';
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
  onChangePassword,
  onLogout,
}) {
  const [copiedId, setCopiedId] = useState(null);
  const [passwordOpen, setPasswordOpen] = useState(false);
  const [currentPassword, setCurrentPassword] = useState('');
  const [newPassword, setNewPassword] = useState('');
  const [confirmPassword, setConfirmPassword] = useState('');
  const [showPasswords, setShowPasswords] = useState(false);
  const [passwordError, setPasswordError] = useState('');

  async function submitPasswordChange() {
    setPasswordError('');
    if (!currentPassword) {
      setPasswordError('Vui lòng nhập mật khẩu hiện tại.');
      return;
    }
    if (newPassword.length < 8) {
      setPasswordError('Mật khẩu mới phải có ít nhất 8 ký tự.');
      return;
    }
    if (newPassword !== confirmPassword) {
      setPasswordError('Xác nhận mật khẩu mới chưa khớp.');
      return;
    }
    if (newPassword === currentPassword) {
      setPasswordError('Mật khẩu mới phải khác mật khẩu hiện tại.');
      return;
    }
    const ok = await onChangePassword?.({
      current_password: currentPassword,
      new_password: newPassword,
      new_password_confirmation: confirmPassword,
    });
    if (ok) {
      setCurrentPassword('');
      setNewPassword('');
      setConfirmPassword('');
      setPasswordError('');
      setPasswordOpen(false);
    }
  }

  async function copyWifiPassword(leaseId, password) {
    try {
      await Clipboard.setStringAsync(password);
      setCopiedId(leaseId);
      setTimeout(() => setCopiedId((prev) => (prev === leaseId ? null : prev)), 2000);
    } catch {
      // Ignore clipboard failures on restricted environments.
    }
  }

  async function callPhone(rawPhone) {
    const clean = String(rawPhone || '').replace(/[^\d+]/g, '');
    if (!clean) return;
    try {
      await Linking.openURL(`tel:${clean}`);
    } catch {
      // Ignore dialer errors on web/desktop browsers without tel handlers.
    }
  }

  return (
    <>
      <View style={s.profileHero}>
        <View style={[s.avatar, { backgroundColor: '#7C3AED', borderWidth: 2, borderColor: '#DDD6FE' }]}>
          <Text style={s.avatarText}>{getInitials(data.name)}</Text>
        </View>
        <View style={{ flex: 1, gap: 3 }}>
          <Text style={[s.heading, { fontSize: 18, color: colors.white }]}>{data.name}</Text>
          <Text style={[s.muted, { color: '#EDE9FE' }]}>{email}</Text>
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
                <Text style={s.muted}>Cọc ban đầu: {money(lease.deposit)}</Text>
              </View>
              <View style={[s.cardMuted, { gap: 4 }]}>
                <View style={s.line}>
                  <Text style={s.fieldLabel}>Số dư cọc còn lại</Text>
                  <Text style={[s.heading, { color: colors.primary }]}>
                    {money(lease.deposit_balance ?? lease.deposit)}
                  </Text>
                </View>
                <Text style={s.caption}>
                  {lease.allow_last_month_offset !== false
                    ? `Được cấn trừ tháng cuối khi báo nghỉ trước ${lease.move_out_notice_days ?? 30} ngày`
                    : 'Không áp dụng cấn trừ tiền cọc tháng cuối'}
                  {lease.auto_offset_overdue
                    ? ` · Tự động trừ cọc khi quá hạn trên ${lease.overdue_offset_days ?? 10} ngày`
                    : ''}
                </Text>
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
        <View style={[s.card, { borderTopWidth: 3, borderTopColor: colors.teal }]} key={`guide-${lease.id}`}>
          <View style={s.inlineHeading}>
            <BookOpen size={19} color={colors.teal} />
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

          <View style={s.line}>
            <View style={[s.inlineHeading, { flex: 1 }]}>
              <Phone size={16} color={colors.teal} />
              <Text style={s.bodyText}>
                {lease.emergency_contact_name || lease.emergency_phone
                  ? `${lease.emergency_contact_name || 'Ban quản lý'}${lease.emergency_phone ? ` · ${lease.emergency_phone}` : ''}`
                  : 'Chưa có số liên hệ khẩn cấp.'}
              </Text>
            </View>
            {lease.emergency_phone ? (
              <Pressable
                accessibilityRole="button"
                accessibilityLabel="Gọi nhanh chủ trọ"
                onPress={() => callPhone(lease.emergency_phone)}
                style={[s.chip, { minHeight: 34, paddingHorizontal: 10, paddingVertical: 5, borderColor: colors.tealBorder, backgroundColor: colors.tealSoft }]}
              >
                <Phone size={13} color={colors.tealDark} />
                <Text style={[s.caption, { color: colors.tealDark }]}>Gọi ngay</Text>
              </Pressable>
            ) : null}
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

      {/* Feature 2B: Room Inventory Assets synced from Web Admin */}
      {activeLeases.some((lease) => (lease.assets ?? []).length > 0) ? (
        activeLeases
          .filter((lease) => (lease.assets ?? []).length > 0)
          .map((lease) => (
            <View style={[s.card, { borderTopWidth: 3, borderTopColor: colors.amber }]} key={`assets-${lease.id}`}>
              <View style={s.line}>
                <View style={s.inlineHeading}>
                  <Package size={19} color={colors.amber} />
                  <Text style={s.heading}>Nội thất bàn giao · {lease.building} {lease.code}</Text>
                </View>
                <Text style={s.caption}>{lease.assets.length} mục</Text>
              </View>
              {lease.assets.map((asset) => (
                <View key={`asset-${asset.id}`} style={s.cardMuted}>
                  <View style={s.line}>
                    <Text style={s.fieldLabel}>
                      {asset.name} × {asset.quantity}
                    </Text>
                    <View
                      style={[
                        s.badge,
                        asset.condition === 'damaged'
                          ? { backgroundColor: colors.dangerSoft, borderColor: colors.dangerBorder }
                          : asset.condition === 'fair'
                            ? { backgroundColor: colors.amberSoft, borderColor: colors.amberBorder }
                            : { backgroundColor: colors.successSoft, borderColor: '#86EFAC' },
                      ]}
                    >
                      <Text
                        style={[
                          s.badgeText,
                          {
                            color:
                              asset.condition === 'damaged'
                                ? colors.danger
                                : asset.condition === 'fair'
                                  ? colors.amberDark
                                  : colors.success,
                          },
                        ]}
                      >
                        {assetConditionLabels[asset.condition] ?? asset.condition}
                      </Text>
                    </View>
                  </View>
                  {asset.note ? <Text style={s.caption}>{asset.note}</Text> : null}
                </View>
              ))}
            </View>
          ))
      ) : null}

      {/* Feature 2C: Resident CCCD & Temporary Residence Declaration Status */}
      {activeLeases.some((lease) => (lease.resident_profiles ?? []).length > 0) ? (
        activeLeases
          .filter((lease) => (lease.resident_profiles ?? []).length > 0)
          .map((lease) => (
            <View style={[s.card, { borderTopWidth: 3, borderTopColor: colors.emerald }]} key={`residents-${lease.id}`}>
              <View style={s.inlineHeading}>
                <BadgeCheck size={19} color={colors.emerald} />
                <Text style={s.heading}>Hồ sơ CCCD &amp; Tạm trú · {lease.code}</Text>
              </View>
              {lease.resident_profiles.map((profile) => {
                const declared = profile.residence_status === 'declared';
                const expired = profile.residence_status === 'expired';
                return (
                  <View key={`res-${profile.id}`} style={s.cardMuted}>
                    <View style={s.line}>
                      <Text style={s.fieldLabel}>
                        {profile.full_name} ({profile.role_type === 'roommate' ? 'Ở ghép' : 'Người thuê chính'})
                      </Text>
                      <View
                        style={[
                          s.badge,
                          declared
                            ? { backgroundColor: colors.successSoft, borderColor: '#86EFAC' }
                            : { backgroundColor: colors.dangerSoft, borderColor: colors.dangerBorder },
                        ]}
                      >
                        <Text style={[s.badgeText, { color: declared ? colors.success : colors.danger }]}>
                          {residenceStatusLabels[profile.residence_status] ?? profile.residence_status}
                        </Text>
                      </View>
                    </View>
                    <Text style={s.caption}>
                      CCCD: {profile.cccd_masked}
                      {profile.residence_expires_on
                        ? ` · ${expired ? 'Đã hết hạn' : 'Hạn tạm trú'}: ${date(profile.residence_expires_on)}`
                        : ''}
                    </Text>
                  </View>
                );
              })}
            </View>
          ))
      ) : null}

      {selectedLease ? (
        <View style={[s.card, { borderTopWidth: 3, borderTopColor: colors.violet }]}>
          <View style={s.inlineHeading}>
            <CalendarDays size={19} color={colors.violet} />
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
          {leaseRequestType === 'move_out' ? (
            <Text style={s.noticeText}>
              {selectedLease.allow_last_month_offset !== false
                ? `Quy tắc phòng ${selectedLease.code}: Báo nghỉ trước ít nhất ${selectedLease.move_out_notice_days ?? 30} ngày sẽ đủ điều kiện cấn trừ trực tiếp tiền cọc vào tháng tiền nhà cuối cùng.`
                : `Phòng ${selectedLease.code} hiện không bật chế độ cấn trừ tiền cọc vào tháng cuối.`}
            </Text>
          ) : null}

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

      {/* Collapsible Account Password Change Card */}
      <View style={[s.card, { borderTopWidth: 3, borderTopColor: colors.primary }]}>
        <Pressable
          accessibilityRole="button"
          accessibilityState={{ expanded: passwordOpen }}
          onPress={() => {
            setPasswordError('');
            setPasswordOpen((open) => !open);
          }}
          style={s.line}
        >
          <View style={s.inlineHeading}>
            <KeyRound size={19} color={colors.primary} />
            <View>
              <Text style={s.heading}>Đổi mật khẩu tài khoản</Text>
              <Text style={s.caption}>Thay mật khẩu ban đầu do chủ trọ cấp để bảo mật hơn</Text>
            </View>
          </View>
          {passwordOpen ? <ChevronUp size={20} color={colors.inkMuted} /> : <ChevronDown size={20} color={colors.inkMuted} />}
        </Pressable>

        {passwordOpen ? (
          <>
            <View style={s.divider} />
            {passwordError ? (
              <View style={s.errorBanner}>
                <Text style={s.error}>{passwordError}</Text>
              </View>
            ) : null}

            <View style={s.fieldGroup}>
              <Text style={s.fieldLabel}>Mật khẩu hiện tại *</Text>
              <View style={s.passwordRow}>
                <TextInput
                  style={s.passwordInput}
                  accessibilityLabel="Mật khẩu hiện tại"
                  placeholder="Nhập mật khẩu đang dùng"
                  placeholderTextColor={colors.inkMuted}
                  secureTextEntry={!showPasswords}
                  maxLength={72}
                  value={currentPassword}
                  onChangeText={setCurrentPassword}
                />
                <Pressable
                  accessibilityRole="button"
                  accessibilityLabel={showPasswords ? 'Ẩn mật khẩu' : 'Hiện mật khẩu'}
                  onPress={() => setShowPasswords((v) => !v)}
                  style={s.passwordToggle}
                >
                  {showPasswords ? <EyeOff size={18} color={colors.inkMuted} /> : <Eye size={18} color={colors.inkMuted} />}
                </Pressable>
              </View>
            </View>

            <View style={s.fieldGroup}>
              <Text style={s.fieldLabel}>Mật khẩu mới (tối thiểu 8 ký tự) *</Text>
              <TextInput
                style={s.input}
                accessibilityLabel="Mật khẩu mới"
                placeholder="Nhập mật khẩu mới"
                placeholderTextColor={colors.inkMuted}
                secureTextEntry={!showPasswords}
                maxLength={72}
                value={newPassword}
                onChangeText={setNewPassword}
              />
            </View>

            <View style={s.fieldGroup}>
              <Text style={s.fieldLabel}>Nhập lại mật khẩu mới *</Text>
              <TextInput
                style={s.input}
                accessibilityLabel="Nhập lại mật khẩu mới"
                placeholder="Nhập lại mật khẩu mới"
                placeholderTextColor={colors.inkMuted}
                secureTextEntry={!showPasswords}
                maxLength={72}
                value={confirmPassword}
                onChangeText={setConfirmPassword}
              />
            </View>

            <Action
              label={busy ? 'Đang cập nhật...' : 'Cập nhật mật khẩu'}
              icon={KeyRound}
              disabled={busy || !currentPassword || !newPassword || !confirmPassword}
              onPress={submitPasswordChange}
            />
          </>
        ) : null}
      </View>

      <Action label="Đăng xuất" variant="danger" icon={LogOut} disabled={busy} onPress={onLogout} />
    </>
  );
}
