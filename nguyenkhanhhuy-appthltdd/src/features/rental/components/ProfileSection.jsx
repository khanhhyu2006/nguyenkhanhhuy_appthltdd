// Màn hình cá nhân: hồ sơ cư dân, hợp đồng, sổ tay phòng, tài sản, CCCD, tạm trú và đăng xuất.
import * as Clipboard from 'expo-clipboard';
import {
  BadgeCheck,
  BellRing,
  BookOpen,
  Camera,
  Check,
  ChevronDown,
  ChevronUp,
  Copy,
  Eye,
  EyeOff,
  FileText,
  ImagePlus,
  KeyRound,
  LogOut,
  Package,
  Phone,
  ShieldAlert,
  Wifi,
  X,
} from 'lucide-react-native';
import { useState } from 'react';
import { Image, Linking, Platform, Pressable, Text, TextInput, View } from 'react-native';
import { resolveAssetUrl } from '../../../api/http-client';
import { captureCameraImage, pickLibraryImages } from '../image-picker';
import s from '../styles';
import { colors } from '../theme';
import { assetConditionLabels, residenceStatusLabels } from '../config';
import { date, formatDateInput, formatIsoToDisplayDate, money, parseDisplayDateToIso } from '../utils';
import Action from './Action';
import ImageLightbox from './ImageLightbox';

function getInitials(name) {
  const parts = String(name || 'NT').trim().split(/\s+/).filter(Boolean);
  if (parts.length === 1) return parts[0].slice(0, 2).toUpperCase();
  return (parts[0][0] + parts[parts.length - 1][0]).toUpperCase();
}

export function ResidenceRegistrationForm({ lease, profile, tenantName, busy, onSubmit }) {
  const [fullName, setFullName] = useState(profile?.full_name || tenantName || '');
  const [birthDate, setBirthDate] = useState(() => formatIsoToDisplayDate(profile?.date_of_birth));
  const [gender, setGender] = useState(profile?.gender || '');
  const [phone, setPhone] = useState(profile?.phone || '');
  const [permanentAddress, setPermanentAddress] = useState(profile?.permanent_address || '');
  const [cccdNumber, setCccdNumber] = useState(profile?.cccd_number || '');
  const [cccdIssueDate, setCccdIssueDate] = useState(() => formatIsoToDisplayDate(profile?.cccd_issued_on));
  const [cccdIssuePlace, setCccdIssuePlace] = useState(profile?.cccd_issued_place || '');
  const [residenceExpiry, setResidenceExpiry] = useState(() => formatIsoToDisplayDate(profile?.residence_expires_on));
  const [cccdFront, setCccdFront] = useState(null);
  const [cccdBack, setCccdBack] = useState(null);
  const [lightbox, setLightbox] = useState({ visible: false, images: [], index: 0, title: '' });
  const [error, setError] = useState('');

  async function pickCccdPhoto(side, useCamera = false) {
    setError('');
    if (useCamera) {
      const photo = await captureCameraImage({ remainingSlots: 1, maxCount: 1, onError: setError });
      if (photo) {
        if (side === 'front') setCccdFront(photo);
        else setCccdBack(photo);
      }
      return;
    }
    const items = await pickLibraryImages({ remainingSlots: 1, maxCount: 1, onError: setError });
    if (items.length) {
      if (side === 'front') setCccdFront(items[0]);
      else setCccdBack(items[0]);
    }
  }

  async function submit() {
    setError('');
    if (!lease) {
      setError('Không tìm thấy hợp đồng đang hiệu lực để đăng ký tạm trú.');
      return;
    }
    if (!fullName.trim() || !birthDate.trim() || !gender || !phone.trim() || !permanentAddress.trim()
      || !cccdNumber.trim() || !cccdIssueDate.trim() || !cccdIssuePlace.trim()) {
      setError('Vui lòng điền đầy đủ thông tin có dấu *.');
      return;
    }
    const birthIso = parseDisplayDateToIso(birthDate);
    if (!birthIso) {
      setError('Ngày sinh chưa đúng định dạng DD/MM/YYYY (ví dụ: 22/05/1998).');
      return;
    }
    const issueIso = parseDisplayDateToIso(cccdIssueDate);
    if (!issueIso) {
      setError('Ngày cấp CCCD chưa đúng định dạng DD/MM/YYYY (ví dụ: 22/05/2020).');
      return;
    }
    let expiryIso = null;
    if (residenceExpiry.trim()) {
      expiryIso = parseDisplayDateToIso(residenceExpiry);
      if (!expiryIso) {
        setError('Ngày dự kiến hết tạm trú chưa đúng định dạng DD/MM/YYYY (ví dụ: 31/12/2027).');
        return;
      }
    }
    const ok = await onSubmit?.({
      lease_id: lease.id,
      full_name: fullName.trim(),
      date_of_birth: birthIso,
      gender,
      phone: phone.trim(),
      permanent_address: permanentAddress.trim(),
      cccd_number: cccdNumber.trim(),
      cccd_issued_on: issueIso,
      cccd_issued_place: cccdIssuePlace.trim(),
      residence_expires_on: expiryIso,
      cccd_front_image: cccdFront,
      cccd_back_image: cccdBack,
    });
    if (ok) {
      setCccdFront(null);
      setCccdBack(null);
    } else {
      setError('Chưa gửi được hồ sơ. Hãy kiểm tra ngày tháng hoặc ảnh CCCD rồi thử lại.');
    }
  }

  return (
    <View style={[s.card, { borderTopWidth: 3, borderTopColor: colors.emerald }]}>
      <View style={s.inlineHeading}>
        <BadgeCheck size={19} color={colors.emerald} />
        <Text style={s.heading}>Tự khai thông tin đăng ký tạm trú</Text>
      </View>
      <Text style={s.muted}>
        Điền thông tin của bạn để gửi chủ trọ kiểm tra và thực hiện khai báo. Hồ sơ sẽ ở trạng thái chờ xử lý đến khi chủ trọ cập nhật.
      </Text>
      <Text style={s.caption}>Phòng {lease.building} · {lease.code}</Text>
      {profile ? (
        <View style={s.notice}>
          <Text style={s.fieldLabel}>Trạng thái: {residenceStatusLabels[profile.residence_status] ?? profile.residence_status}</Text>
          <Text style={s.caption}>Bạn có thể cập nhật thông tin và gửi lại nếu cần chỉnh sửa.</Text>
        </View>
      ) : null}
      {lease ? (
        <>
          <View style={s.fieldGroup}>
            <Text style={s.fieldLabel}>Họ và tên theo CCCD *</Text>
            <TextInput style={s.input} value={fullName} onChangeText={setFullName} maxLength={120} accessibilityLabel="Họ và tên theo CCCD" />
          </View>
          <View style={s.grid}>
            <View style={[s.fieldGroup, { flex: 1 }]}>
              <Text style={s.fieldLabel}>Ngày sinh (DD/MM/YYYY) *</Text>
              <TextInput
                style={s.input}
                value={birthDate}
                onChangeText={(value) => setBirthDate(formatDateInput(value))}
                placeholder="22/05/1998"
                placeholderTextColor={colors.inkMuted}
                keyboardType="number-pad"
                maxLength={10}
                accessibilityLabel="Ngày sinh"
              />
            </View>
            <View style={[s.fieldGroup, { flex: 1 }]}>
              <Text style={s.fieldLabel}>Giới tính *</Text>
              <View style={s.grid}>
                {[
                  ['male', 'Nam'],
                  ['female', 'Nữ'],
                  ['other', 'Khác'],
                ].map(([key, label]) => (
                  <Pressable
                    key={key}
                    accessibilityRole="button"
                    accessibilityState={{ selected: gender === key }}
                    onPress={() => setGender(key)}
                    style={[s.chip, gender === key && s.chipActive]}
                  >
                    <Text style={[s.chipText, gender === key && s.chipTextActive]}>{label}</Text>
                  </Pressable>
                ))}
              </View>
            </View>
          </View>
          <View style={s.fieldGroup}>
            <Text style={s.fieldLabel}>Số điện thoại *</Text>
            <TextInput style={s.input} value={phone} onChangeText={setPhone} keyboardType="phone-pad" maxLength={30} accessibilityLabel="Số điện thoại" />
          </View>
          <View style={s.fieldGroup}>
            <Text style={s.fieldLabel}>Địa chỉ thường trú *</Text>
            <TextInput
              style={[s.input, s.multiline]}
              value={permanentAddress}
              onChangeText={setPermanentAddress}
              placeholder="Số nhà, đường, phường/xã, quận/huyện, tỉnh/thành phố"
              multiline
              maxLength={500}
              accessibilityLabel="Địa chỉ thường trú"
            />
          </View>
          <View style={s.fieldGroup}>
            <Text style={s.fieldLabel}>Số CCCD *</Text>
            <TextInput style={s.input} value={cccdNumber} onChangeText={setCccdNumber} keyboardType="number-pad" maxLength={30} accessibilityLabel="Số CCCD" />
          </View>
          <View style={s.grid}>
            <View style={[s.fieldGroup, { flex: 1 }]}>
              <Text style={s.fieldLabel}>Ngày cấp (DD/MM/YYYY) *</Text>
              <TextInput
                style={s.input}
                value={cccdIssueDate}
                onChangeText={(value) => setCccdIssueDate(formatDateInput(value))}
                placeholder="22/05/2020"
                placeholderTextColor={colors.inkMuted}
                keyboardType="number-pad"
                maxLength={10}
                accessibilityLabel="Ngày cấp CCCD"
              />
            </View>
            <View style={[s.fieldGroup, { flex: 1 }]}>
              <Text style={s.fieldLabel}>Nơi cấp *</Text>
              <TextInput style={s.input} value={cccdIssuePlace} onChangeText={setCccdIssuePlace} maxLength={150} accessibilityLabel="Nơi cấp CCCD" />
            </View>
          </View>
          <View style={s.fieldGroup}>
            <Text style={s.fieldLabel}>Ngày dự kiến hết tạm trú (DD/MM/YYYY, không bắt buộc)</Text>
            <TextInput
              style={s.input}
              value={residenceExpiry}
              onChangeText={(value) => setResidenceExpiry(formatDateInput(value))}
              placeholder="31/12/2027"
              placeholderTextColor={colors.inkMuted}
              keyboardType="number-pad"
              maxLength={10}
              accessibilityLabel="Ngày dự kiến hết tạm trú"
            />
          </View>

          <View style={[s.cardMuted, { gap: 10 }]}>
            <View style={s.inlineHeading}>
              <ImagePlus size={17} color={colors.emerald} />
              <Text style={s.fieldLabel}>Ảnh CCCD đối chiếu (mặt trước &amp; mặt sau)</Text>
            </View>
            <Text style={s.caption}>
              Ảnh được lưu riêng tư để chủ trọ đối chiếu khi khai báo tạm trú. Hỗ trợ JPG, PNG hoặc WEBP (tối đa 5MB/ảnh).
            </Text>
            <View style={{ flexDirection: 'row', flexWrap: 'wrap', gap: 10 }}>
              {[
                { key: 'front', label: 'Mặt trước', picked: cccdFront, savedUrl: profile?.cccd_front_url, clear: () => setCccdFront(null) },
                { key: 'back', label: 'Mặt sau', picked: cccdBack, savedUrl: profile?.cccd_back_url, clear: () => setCccdBack(null) },
              ].map((side) => {
                const previewUri = side.picked?.uri || (side.savedUrl ? resolveAssetUrl(side.savedUrl) : '');
                return (
                  <View key={side.key} style={{ flex: 1, minWidth: 140, gap: 6, padding: 10, borderRadius: 12, backgroundColor: colors.white, borderWidth: 1, borderColor: colors.border }}>
                    <Text style={s.fieldLabel}>{side.label}</Text>
                    {previewUri ? (
                      <Pressable
                        accessibilityRole="button"
                        accessibilityLabel={`Xem lớn ảnh CCCD ${side.label}`}
                        onPress={() => setLightbox({ visible: true, images: [{ url: previewUri }], index: 0, title: `CCCD · ${side.label}` })}
                        style={{ position: 'relative', borderRadius: 8, overflow: 'hidden', borderWidth: 1, borderColor: colors.border }}
                      >
                        <Image source={{ uri: previewUri }} resizeMode="cover" style={{ width: '100%', height: 104 }} />
                        {side.picked ? (
                          <Pressable
                            accessibilityRole="button"
                            accessibilityLabel={`Bỏ ảnh ${side.label} đã chọn`}
                            onPress={side.clear}
                            style={{ position: 'absolute', top: 6, right: 6, width: 24, height: 24, borderRadius: 12, backgroundColor: 'rgba(15,23,42,0.72)', alignItems: 'center', justifyContent: 'center' }}
                          >
                            <X size={14} color={colors.white} />
                          </Pressable>
                        ) : null}
                      </Pressable>
                    ) : (
                      <View style={{ height: 84, borderRadius: 8, borderWidth: 1, borderStyle: 'dashed', borderColor: colors.border, alignItems: 'center', justifyContent: 'center', padding: 8 }}>
                        <Text style={[s.caption, { textAlign: 'center' }]}>Chưa có ảnh {side.label.toLowerCase()}</Text>
                      </View>
                    )}
                    <View style={{ flexDirection: 'row', gap: 6 }}>
                      <Pressable
                        accessibilityRole="button"
                        onPress={() => pickCccdPhoto(side.key, false)}
                        style={[s.chip, { flex: 1, justifyContent: 'center', minHeight: 34, paddingHorizontal: 8 }]}
                      >
                        <ImagePlus size={14} color={colors.primary} />
                        <Text style={[s.caption, { color: colors.primary, fontWeight: '700' }]}>Chọn ảnh</Text>
                      </Pressable>
                      {Platform.OS !== 'web' ? (
                        <Pressable
                          accessibilityRole="button"
                          onPress={() => pickCccdPhoto(side.key, true)}
                          style={[s.chip, { justifyContent: 'center', minHeight: 34, paddingHorizontal: 10 }]}
                        >
                          <Camera size={14} color={colors.primary} />
                        </Pressable>
                      ) : null}
                    </View>
                  </View>
                );
              })}
            </View>
          </View>

          {error ? <Text style={s.error}>{error}</Text> : null}
          <Action
            label={busy ? 'Đang gửi hồ sơ...' : profile ? 'Cập nhật & gửi lại hồ sơ' : 'Gửi thông tin đăng ký tạm trú'}
            icon={BadgeCheck}
            disabled={busy}
            onPress={submit}
          />
        </>
      ) : (
        <Text style={s.muted}>Bạn cần có hợp đồng đang hiệu lực để gửi thông tin đăng ký tạm trú.</Text>
      )}
      <ImageLightbox
        visible={lightbox.visible}
        images={lightbox.images}
        index={lightbox.index}
        title={lightbox.title}
        onChangeIndex={(next) => setLightbox((prev) => ({ ...prev, index: next }))}
        onClose={() => setLightbox((prev) => ({ ...prev, visible: false }))}
      />
    </View>
  );
}

export default function ProfileSection({
  data,
  email,
  activeLeases,
  busy,
  notificationState,
  onEnableNotifications,
  onSendTestNotification,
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
      // Bỏ qua lỗi bộ nhớ tạm trên môi trường bị hạn chế.
    }
  }

  async function callPhone(rawPhone) {
    const clean = String(rawPhone || '').replace(/[^\d+]/g, '');
    if (!clean) return;
    try {
      await Linking.openURL(`tel:${clean}`);
    } catch {
      // Bỏ qua lỗi gọi điện trên trình duyệt không hỗ trợ liên kết số điện thoại.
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

      {/* Tài sản trong phòng được đồng bộ từ trang quản trị */}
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

      {/* Hồ sơ CCCD và tình trạng khai báo tạm trú */}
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

      {/* Thông báo đẩy trên thiết bị */}
      <View style={[s.card, { borderTopWidth: 3, borderTopColor: colors.emerald }]}>
        <View style={s.line}>
          <View style={[s.inlineHeading, { flex: 1 }]}>
            <BellRing size={19} color={colors.emerald} />
            <View style={{ flex: 1 }}>
              <Text style={s.heading}>Thông báo đẩy trên thiết bị</Text>
              <Text style={s.caption}>
                {Platform.OS === 'web'
                  ? 'Thông báo đẩy hỗ trợ trên ứng dụng Android/iOS. Bản web sẽ cập nhật khi tải lại.'
                  : notificationState?.granted
                    ? notificationState?.token
                      ? 'Đã bật thông báo đẩy (hóa đơn mới, xác nhận thanh toán, sửa chữa).'
                      : 'Đã bật thông báo cục bộ trên máy (tự báo khi có thay đổi mới).'
                    : 'Chưa bật quyền nhận thông báo trên thiết bị này.'}
              </Text>
            </View>
          </View>
        </View>
        {Platform.OS !== 'web' ? (
          <View style={s.grid}>
            <Action
              label={notificationState?.granted ? 'Gửi thử thông báo' : 'Bật thông báo đẩy'}
              variant={notificationState?.granted ? 'soft' : 'primary'}
              size="sm"
              icon={BellRing}
              disabled={busy}
              onPress={() => (notificationState?.granted ? onSendTestNotification?.() : onEnableNotifications?.())}
              style={{ flex: 1 }}
            />
          </View>
        ) : null}
      </View>

      {/* Mục đổi mật khẩu có thể thu gọn */}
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
