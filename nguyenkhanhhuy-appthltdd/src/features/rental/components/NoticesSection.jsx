// Notices & Repairs screen: lease reminders, consumption spike alerts, repair submission with appointment time, and due invoices.
import { AlertTriangle, BellRing, CalendarClock, Clock, CreditCard, Droplets, TrendingUp, Wrench, Zap } from 'lucide-react-native';
import { Pressable, Text, TextInput, View } from 'react-native';
import { repairStatus, repairTimeSlots } from '../config';
import s from '../styles';
import { colors } from '../theme';
import { date, money, offsetDate, status } from '../utils';
import Action from './Action';

export default function NoticesSection({
  data,
  latest,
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
  busy,
  room,
  onCreateRepair,
  onOpenFinance,
  onPayInvoice,
}) {
  const quickDates = [
    { label: 'Hôm nay', value: data?.today || offsetDate(0) },
    { label: 'Ngày mai', value: offsetDate(1) },
    { label: 'Ngày kia', value: offsetDate(2) },
  ];
  const dateValid = !repairPreferredDate.trim() || /^\d{4}-\d{2}-\d{2}$/.test(repairPreferredDate.trim());

  return (
    <>
      {endingSoon.map((lease) => (
        <View key={lease.id} style={s.notice}>
          <View style={s.inlineHeading}>
            <CalendarClock size={18} color={colors.amberDark} />
            <Text style={[s.heading, { color: colors.amberDark }]}>Phòng {lease.code} sắp hết hợp đồng</Text>
          </View>
          <Text style={s.muted}>Ngày kết thúc dự kiến: {date(lease.ends_on)}. Bạn có thể gửi đề nghị gia hạn ở mục Cá nhân.</Text>
        </View>
      ))}

      {latest ? (
        <View style={s.card}>
          <View style={s.line}>
            <View style={s.inlineHeading}>
              <BellRing size={18} color={colors.primary} />
              <Text style={s.heading}>Chỉ số điện &amp; nước đã sử dụng</Text>
            </View>
            <Text style={s.caption}>
              Kỳ {String(latest.period || '').slice(0, 7)}{room(latest) ? ` · Phòng ${room(latest)}` : ''}
            </Text>
          </View>
          <View style={s.grid}>
            <View style={[s.tile, { backgroundColor: '#FEF3C7' }]}>
              <View style={s.inlineHeading}>
                <Zap size={16} color="#92400E" />
                <Text style={[s.caption, { color: '#92400E' }]}>Điện đã dùng</Text>
              </View>
              <Text style={[s.heading, { fontSize: 18, color: '#78350F' }]}>{latest.electricity} kWh</Text>
              <Text style={[s.caption, { color: '#92400E' }]}>{money(latest.electricity_cost)}</Text>
            </View>
            <View style={[s.tile, { backgroundColor: '#E0F2FE' }]}>
              <View style={s.inlineHeading}>
                <Droplets size={16} color="#075985" />
                <Text style={[s.caption, { color: '#075985' }]}>Nước đã dùng</Text>
              </View>
              <Text style={[s.heading, { fontSize: 18, color: '#0C4A6E' }]}>{latest.water} m³</Text>
              <Text style={[s.caption, { color: '#075985' }]}>{money(latest.water_cost)}</Text>
            </View>
          </View>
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

            {/* Appointment Date & Time Slot Picker */}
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
                        {option.label} ({date(option.value).slice(0, 5)})
                      </Text>
                    </Pressable>
                  );
                })}
              </View>

              <TextInput
                style={s.input}
                accessibilityLabel="Ngày hẹn có mặt tại phòng"
                placeholder="Hoặc nhập ngày khác (YYYY-MM-DD)"
                placeholderTextColor={colors.inkMuted}
                maxLength={10}
                value={repairPreferredDate}
                onChangeText={setRepairPreferredDate}
              />
              {!dateValid ? (
                <Text style={s.error}>Nhập đúng định dạng ngày YYYY-MM-DD (ví dụ: {offsetDate(1)}).</Text>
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

      {(data.repairs ?? []).length ? (
        <View style={{ gap: 10 }}>
          <Text style={s.sectionTitle}>Lịch sử báo hỏng &amp; bảo trì</Text>
          {(data.repairs ?? []).map((repair) => {
            const done = repair.status === 'completed';
            const hasSchedule = Boolean(repair.preferred_date || repair.preferred_time_slot);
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
                <Text style={s.bodyText}>{repair.description}</Text>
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

      <View style={{ gap: 10 }}>
        <View style={s.sectionHeading}>
          <Text style={s.sectionTitle}>Nhắc hạn thanh toán</Text>
          <Action label="Tài chính" variant="soft" size="sm" onPress={onOpenFinance} />
        </View>
        <Text style={s.caption}>Hiển thị các phiếu quá hạn hoặc đến hạn trong vòng 7 ngày tới.</Text>
        {alerts.length ? (
          alerts.map((invoice) => {
            const overdue = invoice.due_on < data.today;
            return (
              <View
                key={invoice.id}
                style={[s.card, { borderLeftWidth: 4, borderLeftColor: overdue ? colors.danger : colors.amber }]}
              >
                <View style={s.line}>
                  <View style={s.inlineHeading}>
                    {overdue ? <AlertTriangle size={18} color={colors.danger} /> : <BellRing size={18} color={colors.amber} />}
                    <Text style={overdue ? s.error : s.heading}>
                      {status(invoice, data.today)} · Phòng {room(invoice)}
                    </Text>
                  </View>
                  <Text style={s.heading}>{money(invoice.total)}</Text>
                </View>
                <Text style={s.muted}>
                  Kỳ {String(invoice.period || '').slice(0, 7)} · Hạn thanh toán: {date(invoice.due_on)}
                </Text>
                <View style={s.cardMuted}>
                  <View style={s.line}>
                    <View style={s.inlineHeading}>
                      <Zap size={14} color="#92400E" />
                      <Text style={s.caption}>Điện: {invoice.electricity} kWh ({money(invoice.electricity_cost)})</Text>
                    </View>
                    <View style={s.inlineHeading}>
                      <Droplets size={14} color="#075985" />
                      <Text style={s.caption}>Nước: {invoice.water} m³ ({money(invoice.water_cost)})</Text>
                    </View>
                  </View>
                </View>
                {!invoice.paid_at ? (
                  <Action
                    label={`Thanh toán ngay · ${money(invoice.total)}`}
                    icon={CreditCard}
                    size="sm"
                    disabled={busy}
                    onPress={() => onPayInvoice?.(invoice)}
                  />
                ) : null}
              </View>
            );
          })
        ) : (
          <View style={s.cardMuted}>
            <Text style={s.muted}>Hiện không có phiếu thu nào sắp đến hạn hoặc quá hạn.</Text>
          </View>
        )}
      </View>
    </>
  );
}
