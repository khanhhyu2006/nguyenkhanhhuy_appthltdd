// Notices & Repairs screen: lease reminders, consumption spike alerts, repair submission, and due invoices.
import { AlertTriangle, BellRing, CalendarClock, TrendingUp, Wrench } from 'lucide-react-native';
import { Pressable, Text, TextInput, View } from 'react-native';
import { repairStatus } from '../config';
import s from '../styles';
import { colors } from '../theme';
import { date, money, status } from '../utils';
import Action from './Action';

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
  busy,
  room,
  onCreateRepair,
  onOpenFinance,
}) {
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

      {(data.usage_alerts ?? []).map((alert) => (
        <View key={alert.label} style={[s.card, { borderLeftWidth: 4, borderLeftColor: colors.amber }]}>
          <View style={s.inlineHeading}>
            <TrendingUp size={18} color={colors.amber} />
            <Text style={s.heading}>
              Chỉ số {alert.label} tăng {alert.percent}% so với trung bình 3 kỳ trước
            </Text>
          </View>
          <Text style={s.muted}>Kiểm tra lại thiết bị tiêu thụ hoặc đường ống nước để tránh thất thoát.</Text>
        </View>
      ))}

      <View style={s.card}>
        <View style={s.inlineHeading}>
          <View style={[s.quickIconWrap, { backgroundColor: colors.dangerSoft }]}>
            <Wrench size={19} color={colors.danger} />
          </View>
          <View>
            <Text style={s.heading}>Gửi yêu cầu báo hỏng</Text>
            <Text style={s.caption}>Chủ trọ sẽ tiếp nhận và cập nhật tiến độ sửa chữa</Text>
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
                placeholder="Mô tả vị trí, mức độ hư hỏng và thời gian bạn có mặt tại phòng"
                placeholderTextColor={colors.inkMuted}
                multiline
                maxLength={1000}
                value={repairDescription}
                onChangeText={setRepairDescription}
              />
            </View>

            <Action
              label={busy ? 'Đang gửi báo hỏng...' : 'Gửi báo hỏng'}
              icon={Wrench}
              disabled={busy || !repairTitle.trim() || !repairDescription.trim()}
              onPress={onCreateRepair}
            />
          </>
        ) : (
          <Text style={s.muted}>Bạn cần có hợp đồng đang hiệu lực để gửi yêu cầu sửa chữa.</Text>
        )}
      </View>

      {(data.repairs ?? []).length ? (
        <View style={{ gap: 10 }}>
          <Text style={s.sectionTitle}>Lịch sử báo hỏng</Text>
          {(data.repairs ?? []).map((repair) => {
            const done = repair.status === 'completed';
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
                <Text style={s.muted}>Hạn thanh toán: {date(invoice.due_on)}</Text>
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
