// Màn hình thông báo và sửa chữa: tin chung, cảnh báo hợp đồng/điện nước và tiến độ báo hỏng.
import {
  AlertTriangle,
  BellRing,
  CalendarClock,
  Camera,
  CheckCircle2,
  Clock,
  Image as ImageIcon,
  ImagePlus,
  Megaphone,
  Pin,
  TrendingUp,
  Wrench,
  X,
} from 'lucide-react-native';
import { useState } from 'react';
import { Image, Platform, Pressable, ScrollView, Text, TextInput, View } from 'react-native';
import { resolveAssetUrl } from '../../../api/http-client';
import {
  MAX_REPAIR_IMAGES,
  repairStatus,
  repairTimeSlots,
  repairTimelineSteps,
} from '../config';
import { captureCameraImage, pickLibraryImages } from '../image-picker';
import s from '../styles';
import { colors } from '../theme';
import { date, formatDateInput, formatIsoToDisplayDate, money, offsetDate, parseDisplayDateToIso } from '../utils';
import Action from './Action';
import ImageLightbox from './ImageLightbox';

export default function NoticesSection({
  data,
  endingSoon,
  alerts,
  activeLeases,
  selectedLease,
  setRepairLease,
  repairTitle,
  setRepairTitle,
  repairDescription,
  setRepairDescription,
  repairPreferredDate,
  setRepairPreferredDate,
  repairPreferredTimeSlot,
  setRepairPreferredTimeSlot,
  repairImages,
  setRepairImages,
  busy,
  onCreateRepair,
  onOpenFinance,
  onOpenProfile,
  onOpenRepairs,
  onBack,
  showRepairPage = false,
  onError,
}) {
  const [lightbox, setLightbox] = useState({ visible: false, images: [], index: 0, title: '' });
  const quickDates = [
    { label: 'Hôm nay', value: formatIsoToDisplayDate(data?.today || offsetDate(0)) },
    { label: 'Ngày mai', value: formatIsoToDisplayDate(offsetDate(1)) },
    { label: 'Ngày kia', value: formatIsoToDisplayDate(offsetDate(2)) },
  ];
  const dateValid = !repairPreferredDate.trim() || Boolean(parseDisplayDateToIso(repairPreferredDate));
  const announcements = data.announcements ?? [];
  const repairPicked = repairImages ?? [];
  const remainingRepairSlots = Math.max(0, MAX_REPAIR_IMAGES - repairPicked.length);
  const alertsTotal = alerts.reduce((sum, item) => sum + Number(item.total || 0), 0);
  const overdueCount = alerts.filter((item) => item.due_on < data.today).length;

  async function handlePickRepairImages() {
    const incoming = await pickLibraryImages({
      remainingSlots: remainingRepairSlots,
      maxCount: MAX_REPAIR_IMAGES,
      onError,
    });
    if (incoming.length) {
      setRepairImages((current) => [...current, ...incoming].slice(0, MAX_REPAIR_IMAGES));
    }
  }

  async function handleTakeRepairPhoto() {
    const shot = await captureCameraImage({
      remainingSlots: remainingRepairSlots,
      maxCount: MAX_REPAIR_IMAGES,
      onError,
    });
    if (shot) {
      setRepairImages((current) => [...current, shot].slice(0, MAX_REPAIR_IMAGES));
    }
  }

  return (
    <>
      {!showRepairPage ? (
        <>
      <View style={s.noticesHero}>
        <View style={s.heroTopRow}>
          <View style={s.heroPill}>
            <BellRing size={14} color={colors.white} />
            <Text style={s.heroPillText}>Trung tâm Thông báo &amp; Hỗ trợ</Text>
          </View>
          <View style={s.heroPill}>
            <Text style={s.heroPillText}>{(data.repairs ?? []).filter((r) => r.status !== 'completed').length} sửa chữa đang xử lý</Text>
          </View>
        </View>
        <Text style={[s.heroTitle, { fontSize: 21, lineHeight: 27 }]}>Theo dõi thông báo, hóa đơn đến hạn &amp; báo hỏng</Text>
        <Text style={[s.heroText, { color: '#FFE4E6' }]}>
          {announcements.length} thông báo từ chủ trọ · {alerts.length} hóa đơn cần chú ý
        </Text>
      </View>

      {announcements.length ? (
        <View style={{ gap: 10 }}>
          {announcements.map((item) => {
            const isUrgent = item.priority === 'urgent';
            const isImportant = item.priority === 'important';
            const borderColor = isUrgent ? colors.danger : isImportant ? colors.amber : colors.primary;
            return (
              <View key={`ann-${item.id}`} style={[s.card, { borderLeftWidth: 4, borderLeftColor: borderColor }]}>
                <View style={s.line}>
                  <View style={s.inlineHeading}>
                    <Megaphone size={17} color={borderColor} />
                    <Text style={[s.caption, { color: borderColor }]}>
                      {item.building ? `Thông báo ${item.building}` : 'Thông báo toàn khu trọ'}
                      {isUrgent ? ' · Khẩn' : isImportant ? ' · Quan trọng' : ''}
                    </Text>
                  </View>
                  {item.is_pinned ? (
                    <View style={s.inlineHeading}>
                      <Pin size={13} color={colors.amberDark} />
                      <Text style={[s.caption, { color: colors.amberDark }]}>Đã ghim</Text>
                    </View>
                  ) : null}
                </View>
                <Text style={s.heading}>{item.title}</Text>
                <Text style={s.bodyText}>{item.body}</Text>
                {item.created_at ? <Text style={s.caption}>Đăng ngày {date(item.created_at)}</Text> : null}
              </View>
            );
          })}
        </View>
      ) : null}

      {endingSoon.map((lease) => (
        <View key={lease.id} style={s.notice}>
          <View style={s.inlineHeading}>
            <CalendarClock size={18} color={colors.amberDark} />
            <Text style={[s.heading, { color: colors.amberDark }]}>Phòng {lease.code} sắp hết hợp đồng</Text>
          </View>
          <Text style={s.muted}>Ngày kết thúc dự kiến: {date(lease.ends_on)}.</Text>
          <Action label="Xin gia hạn ở mục Cá nhân" variant="amberSoft" size="sm" onPress={onOpenProfile} />
        </View>
      ))}

      {alerts.length ? (
        <View style={[s.card, { borderLeftWidth: 4, borderLeftColor: overdueCount > 0 ? colors.danger : colors.amber }]}>
          <View style={s.line}>
            <View style={s.inlineHeading}>
              <AlertTriangle size={18} color={overdueCount > 0 ? colors.danger : colors.amber} />
              <Text style={overdueCount > 0 ? s.error : s.heading}>
                {overdueCount > 0 ? `${overdueCount} phiếu thu đã quá hạn` : `${alerts.length} phiếu thu sắp đến hạn`}
              </Text>
            </View>
            <Text style={s.heading}>{money(alertsTotal)}</Text>
          </View>
          <Text style={s.muted}>Xem chi tiết điện nước và thanh toán trực tiếp tại màn hình Tài chính.</Text>
          <Action label="Mở Tài chính để thanh toán" variant="soft" size="sm" onPress={onOpenFinance} />
        </View>
      ) : null}

      {(data.usage_alerts ?? []).map((alert) => (
        <View key={alert.label} style={[s.card, { borderLeftWidth: 4, borderLeftColor: colors.amber }]}>
          <View style={s.inlineHeading}>
            <TrendingUp size={18} color={colors.amber} />
            <Text style={s.heading}>
              {alert.label}{alert.period ? ` kỳ ${alert.period}` : ''} tăng {alert.percent}% so với 3 kỳ trước
            </Text>
          </View>
          {alert.current !== undefined ? (
            <Text style={s.bodyText}>
              Đã dùng: <Text style={s.heading}>{alert.current} {alert.unit}</Text>
              {alert.cost !== undefined ? ` (${money(alert.cost)})` : ''}
              {alert.average !== undefined ? ` · Trung bình trước: ${alert.average} ${alert.unit}` : ''}
            </Text>
          ) : null}
          <Text style={s.muted}>Kiểm tra lại thiết bị tiêu thụ hoặc đường ống nước để tránh thất thoát.</Text>
        </View>
      ))}

      <View style={s.card}>
        <View style={s.inlineHeading}>
          <View style={[s.quickIconWrap, { backgroundColor: colors.dangerSoft }]}>
            <Wrench size={19} color={colors.danger} />
          </View>
          <View style={{ flex: 1 }}>
            <Text style={s.heading}>Báo hỏng &amp; bảo trì</Text>
            <Text style={s.caption}>Gửi yêu cầu sửa chữa và theo dõi tiến độ tại trang riêng</Text>
          </View>
        </View>
        <Action label="Mở trang bảo trì" variant="soft" icon={Wrench} onPress={onOpenRepairs} />
      </View>

      {(data.repairs ?? []).length ? (
        <View style={{ gap: 10 }}>
          <Text style={s.sectionTitle}>Lịch sử báo hỏng &amp; bảo trì</Text>
          {(data.repairs ?? []).map((repair) => {
            const done = repair.status === 'completed';
            const hasSchedule = Boolean(repair.preferred_date || repair.preferred_time_slot);
            const activeStepIndex = Math.max(
              0,
              repairTimelineSteps.findIndex((step) => step.key === repair.status),
            );
            const repairPhotos = Array.isArray(repair.images) ? repair.images : [];
            return (
              <View key={repair.id} style={s.card}>
                <View style={s.line}>
                  <Text style={[s.heading, { flex: 1 }]}>{repair.title}</Text>
                  <View
                    style={[
                      s.badge,
                      done
                        ? { backgroundColor: colors.successSoft, borderColor: '#86EFAC' }
                        : { backgroundColor: colors.blueSoft, borderColor: colors.blueBorder },
                    ]}
                  >
                    <Text style={[s.badgeText, { color: done ? colors.success : colors.blue }]}>
                      {repairStatus[repair.status] ?? repair.status}
                    </Text>
                  </View>
                </View>

                {/* Các bước xử lý yêu cầu sửa chữa */}
                <View style={{ flexDirection: 'row', alignItems: 'center', gap: 4, paddingVertical: 4 }}>
                  {repairTimelineSteps.map((step, stepIdx) => {
                    const reached = stepIdx <= activeStepIndex;
                    return (
                      <View key={step.key} style={{ flex: 1, alignItems: 'center', gap: 4 }}>
                        <View
                          style={{
                            width: '100%',
                            height: 5,
                            borderRadius: 99,
                            backgroundColor: reached ? (done ? colors.success : colors.primary) : colors.border,
                          }}
                        />
                        <View style={{ flexDirection: 'row', alignItems: 'center', gap: 3 }}>
                          {reached ? (
                            <CheckCircle2 size={11} color={done ? colors.success : colors.primary} />
                          ) : null}
                          <Text
                            style={[
                              s.caption,
                              {
                                fontSize: 10.5,
                                color: reached ? (done ? colors.success : colors.primary) : colors.inkMuted,
                              },
                            ]}
                          >
                            {step.label}
                          </Text>
                        </View>
                      </View>
                    );
                  })}
                </View>

                <Text style={s.bodyText}>{repair.description}</Text>

                {repairPhotos.length ? (
                  <ScrollView horizontal showsHorizontalScrollIndicator={false} contentContainerStyle={s.imageThumbRow}>
                    {repairPhotos.map((img, idx) => (
                      <Pressable
                        key={img.id ?? `${repair.id}-img-${idx}`}
                        accessibilityRole="button"
                        accessibilityLabel={`Xem ảnh báo hỏng ${idx + 1}`}
                        onPress={() => setLightbox({ visible: true, images: repairPhotos, index: idx, title: repair.title })}
                        style={s.thumbWrap}
                      >
                        <Image
                          source={{ uri: resolveAssetUrl(img.url || img.uri) }}
                          resizeMode="cover"
                          style={s.thumbImage}
                        />
                      </Pressable>
                    ))}
                  </ScrollView>
                ) : null}

                {hasSchedule ? (
                  <View style={[s.inlineHeading, { backgroundColor: colors.primarySoft, paddingHorizontal: 10, paddingVertical: 7, borderRadius: 10 }]}>
                    <Clock size={15} color={colors.primary} />
                    <Text style={[s.caption, { color: colors.primary }]}>
                      Lịch hẹn có mặt: {repair.preferred_date ? date(repair.preferred_date) : 'Linh hoạt'}
                      {repair.preferred_time_slot ? ` · ${repair.preferred_time_slot}` : ''}
                    </Text>
                  </View>
                ) : null}
                <Text style={s.caption}>Ngày gửi: {date(repair.created_at)}</Text>
              </View>
            );
          })}
        </View>
      ) : null}
        </>
      ) : (
        <>
      <View style={s.noticesHero}>
        <View style={s.heroTopRow}>
          <View style={s.heroPill}>
            <Wrench size={14} color={colors.white} />
            <Text style={s.heroPillText}>Yêu cầu sửa chữa</Text>
          </View>
          <Action label="Quay lại thông báo" variant="soft" size="sm" onPress={onBack} />
        </View>
        <Text style={[s.heroTitle, { fontSize: 21, lineHeight: 27 }]}>Báo hỏng &amp; bảo trì</Text>
        <Text style={[s.heroText, { color: '#FFE4E6' }]}>Mô tả sự cố, hẹn thời gian có mặt và theo dõi tiến độ xử lý.</Text>
      </View>

      <View style={s.card}>
        <View style={s.inlineHeading}>
          <View style={[s.quickIconWrap, { backgroundColor: colors.dangerSoft }]}>
            <Wrench size={19} color={colors.danger} />
          </View>
          <View style={{ flex: 1 }}>
            <Text style={s.heading}>Gửi yêu cầu báo hỏng &amp; bảo trì</Text>
            <Text style={s.caption}>Hẹn trước ngày giờ bạn có mặt tại phòng để chủ trọ / thợ đến đúng lúc</Text>
          </View>
        </View>

        {selectedLease ? (
          <>
            {activeLeases.length > 1 ? (
              <View style={s.grid}>
                {activeLeases.map((lease) => {
                  const selected = selectedLease.id === lease.id;
                  return (
                    <Pressable
                      key={lease.id}
                      accessibilityRole="button"
                      accessibilityState={{ selected }}
                      onPress={() => setRepairLease(lease.id)}
                      style={[s.chip, selected && s.chipActive]}
                    >
                      <Text style={[s.chipText, selected && s.chipTextActive]}>
                        {lease.building} · {lease.code}
                      </Text>
                    </Pressable>
                  );
                })}
              </View>
            ) : (
              <Text style={s.caption}>Phòng đang chọn: {selectedLease.building} · {selectedLease.code}</Text>
            )}

            <View style={s.fieldGroup}>
              <Text style={s.fieldLabel}>Thiết bị hoặc hạng mục cần sửa *</Text>
              <TextInput
                style={s.input}
                accessibilityLabel="Thiết bị cần sửa"
                placeholder="Ví dụ: Vòi nước lavabo bị rò"
                placeholderTextColor={colors.inkMuted}
                maxLength={120}
                value={repairTitle}
                onChangeText={setRepairTitle}
              />
            </View>

            <View style={s.fieldGroup}>
              <Text style={s.fieldLabel}>Mô tả chi tiết *</Text>
              <TextInput
                style={[s.input, s.multiline]}
                accessibilityLabel="Mô tả sự cố"
                placeholder="Mô tả vị trí và mức độ hư hỏng để thợ chuẩn bị đúng dụng cụ"
                placeholderTextColor={colors.inkMuted}
                multiline
                maxLength={1000}
                value={repairDescription}
                onChangeText={setRepairDescription}
              />
            </View>

            {/* Chọn ngày và khung giờ hẹn */}
            <View style={[s.cardMuted, { gap: 10 }]}>
              <View style={s.inlineHeading}>
                <Clock size={17} color={colors.primary} />
                <Text style={s.fieldLabel}>Hẹn giờ bạn có mặt tại phòng (tuỳ chọn)</Text>
              </View>

              <View style={s.grid}>
                {quickDates.map((option) => {
                  const selected = repairPreferredDate === option.value;
                  return (
                    <Pressable
                      key={option.label}
                      accessibilityRole="button"
                      accessibilityState={{ selected }}
                      onPress={() => setRepairPreferredDate(selected ? '' : option.value)}
                      style={[s.chip, selected && s.chipActive]}
                    >
                      <Text style={[s.chipText, selected && s.chipTextActive]}>
                        {option.label} ({option.value.slice(0, 5)})
                      </Text>
                    </Pressable>
                  );
                })}
              </View>

              <TextInput
                style={s.input}
                accessibilityLabel="Ngày hẹn có mặt tại phòng"
                placeholder="Hoặc nhập ngày khác (DD/MM/YYYY)"
                placeholderTextColor={colors.inkMuted}
                keyboardType="number-pad"
                maxLength={10}
                value={repairPreferredDate}
                onChangeText={(value) => setRepairPreferredDate(formatDateInput(value))}
              />
              {!dateValid ? (
                <Text style={s.error}>Nhập đúng định dạng ngày DD/MM/YYYY (ví dụ: {formatIsoToDisplayDate(offsetDate(1))}).</Text>
              ) : null}

              <Text style={s.caption}>Chọn nhanh khung giờ bạn ở phòng:</Text>
              <View style={s.grid}>
                {repairTimeSlots.map((slot) => {
                  const selected = repairPreferredTimeSlot === slot;
                  return (
                    <Pressable
                      key={slot}
                      accessibilityRole="button"
                      accessibilityState={{ selected }}
                      onPress={() => setRepairPreferredTimeSlot(selected ? '' : slot)}
                      style={[s.chip, selected && s.chipActive]}
                    >
                      <Text style={[s.chipText, selected && s.chipTextActive]}>{slot}</Text>
                    </Pressable>
                  );
                })}
              </View>

              <TextInput
                style={s.input}
                accessibilityLabel="Khung giờ hẹn cụ thể"
                placeholder="Hoặc nhập giờ cụ thể (ví dụ: 19:30 sau giờ làm)"
                placeholderTextColor={colors.inkMuted}
                maxLength={40}
                value={repairPreferredTimeSlot}
                onChangeText={setRepairPreferredTimeSlot}
              />
            </View>

            {/* Ảnh đính kèm yêu cầu sửa chữa */}
            <View style={s.imagePickerBox}>
              <View style={s.line}>
                <View style={s.inlineHeading}>
                  <ImageIcon size={18} color={colors.amberDark} />
                  <Text style={[s.fieldLabel, { color: colors.amberDark }]}>Ảnh hiện trường (tuỳ chọn)</Text>
                </View>
                <Text style={[s.caption, { color: colors.amberDark }]}>
                  {repairPicked.length}/{MAX_REPAIR_IMAGES} ảnh
                </Text>
              </View>
              <Text style={s.muted}>
                Gửi kèm ảnh vị trí hư hỏng giúp chủ trọ và thợ chuẩn bị đúng vật tư sửa chữa.
              </Text>
              <View style={s.grid}>
                <Action
                  label={repairPicked.length ? 'Thêm ảnh' : 'Chọn ảnh'}
                  variant="amberSoft"
                  size="sm"
                  icon={ImagePlus}
                  disabled={busy || remainingRepairSlots <= 0}
                  onPress={handlePickRepairImages}
                  style={{ flex: 1 }}
                />
                {Platform.OS !== 'web' ? (
                  <Action
                    label="Chụp ảnh"
                    variant="outline"
                    size="sm"
                    icon={Camera}
                    disabled={busy || remainingRepairSlots <= 0}
                    onPress={handleTakeRepairPhoto}
                    style={{ flex: 1 }}
                  />
                ) : null}
              </View>
              {repairPicked.length ? (
                <ScrollView horizontal showsHorizontalScrollIndicator={false} contentContainerStyle={s.imageThumbRow}>
                  {repairPicked.map((img, idx) => (
                    <View key={`${img.uri}-${idx}`} style={s.thumbWrap}>
                      <Pressable
                        accessibilityRole="button"
                        accessibilityLabel={`Xem trước ảnh báo hỏng ${idx + 1}`}
                        onPress={() => setLightbox({ visible: true, images: repairPicked, index: idx, title: repairTitle || 'Ảnh báo hỏng' })}
                        style={{ flex: 1 }}
                      >
                        <Image source={{ uri: img.uri }} resizeMode="cover" style={s.thumbImage} />
                      </Pressable>
                      <Pressable
                        accessibilityRole="button"
                        accessibilityLabel={`Xóa ảnh báo hỏng ${idx + 1}`}
                        onPress={() => setRepairImages((current) => current.filter((_, i) => i !== idx))}
                        hitSlop={8}
                        style={s.thumbRemove}
                      >
                        <X size={14} color={colors.white} />
                      </Pressable>
                    </View>
                  ))}
                </ScrollView>
              ) : null}
            </View>

            <Action
              label={busy ? 'Đang gửi báo bảo trì...' : 'Gửi yêu cầu bảo trì'}
              icon={Wrench}
              disabled={busy || !repairTitle.trim() || !repairDescription.trim() || !dateValid}
              onPress={onCreateRepair}
            />
          </>
        ) : (
          <Text style={s.muted}>Bạn cần có hợp đồng đang hiệu lực để gửi yêu cầu sửa chữa.</Text>
        )}
      </View>
        </>
      )}

      <ImageLightbox
        visible={lightbox.visible}
        images={lightbox.images}
        index={lightbox.index}
        title={lightbox.title}
        onChangeIndex={(next) => setLightbox((prev) => ({ ...prev, index: next }))}
        onClose={() => setLightbox((prev) => ({ ...prev, visible: false }))}
      />
    </>
  );
}
