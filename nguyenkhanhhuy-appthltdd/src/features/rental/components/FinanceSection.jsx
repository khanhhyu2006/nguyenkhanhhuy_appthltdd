// Finance screen: latest invoice summary, cost tiles, roommate bill splitter, and invoice history.
import { Calculator, CheckCircle2, CreditCard, Droplets, Home, Sparkles, WalletCards, Zap } from 'lucide-react-native';
import { Pressable, ScrollView, Text, TextInput, View } from 'react-native';
import { fees, paymentMethodLabels } from '../config';
import s from '../styles';
import { colors } from '../theme';
import { date, money, status } from '../utils';
import Action from './Action';

const FEE_ICONS = {
  rent: Home,
  electricity_cost: Zap,
  water_cost: Droplets,
  service_cost: Sparkles,
};

export default function FinanceSection({
  data,
  latest,
  invoices,
  page,
  fee,
  setFee,
  roommates,
  setRoommates,
  daysPresent,
  setDaysPresent,
  days,
  canSplitByDays,
  shares,
  room,
  busy,
  onLoadPage,
  onPayInvoice,
}) {
  const latestStatus = latest ? status(latest, data.today) : null;
  const isOverdue = latest && !latest.paid_at && latest.due_on < data.today;

  return (
    <>
      <View style={s.financeHero}>
        <View style={s.line}>
          <View style={s.inlineHeading}>
            <WalletCards color={colors.blue} size={20} />
            <Text style={s.financeLabel}>Khoản phải trả gần nhất</Text>
          </View>
          {latestStatus ? (
            <View
              style={[
                s.badge,
                latest.paid_at
                  ? { backgroundColor: colors.successSoft, borderColor: '#86EFAC' }
                  : isOverdue
                    ? { backgroundColor: colors.dangerSoft, borderColor: colors.dangerBorder }
                    : { backgroundColor: colors.amberSoft, borderColor: colors.amberBorder },
              ]}
            >
              <Text
                style={[
                  s.badgeText,
                  { color: latest.paid_at ? colors.success : isOverdue ? colors.danger : colors.amberDark },
                ]}
              >
                {latestStatus}
              </Text>
            </View>
          ) : null}
        </View>
        <Text style={s.financeTotal}>{latest ? money(latest.total) : 'Chưa có phiếu thu'}</Text>
        {latest ? (
          <Text style={s.muted}>
            Kỳ {latest.period.slice(0, 7)} · Hạn đóng {date(latest.due_on)}
          </Text>
        ) : null}
        {latest && !latest.paid_at ? (
          <Action
            label={`Thanh toán ngay · ${money(latest.total)}`}
            icon={CreditCard}
            disabled={busy}
            onPress={() => onPayInvoice?.(latest)}
            style={{ marginTop: 4 }}
          />
        ) : null}
      </View>

      <Text style={s.sectionTitle}>Chi tiết kỳ gần nhất</Text>
      <View style={s.grid}>
        {fees.map(([key, label, backgroundColor, iconColor]) => {
          const Icon = FEE_ICONS[key] ?? WalletCards;
          return (
            <View key={key} style={[s.tile, { backgroundColor }]}>
              <View style={s.inlineHeading}>
                <Icon size={16} color={iconColor} />
                <Text style={[s.caption, { color: iconColor }]}>{label}</Text>
              </View>
              <Text style={[s.heading, { fontSize: 16 }]}>{latest ? money(latest[key]) : '—'}</Text>
            </View>
          );
        })}
      </View>

      {latest ? (
        <View style={s.card}>
          <View style={s.inlineHeading}>
            <Calculator size={19} color={colors.primary} />
            <Text style={s.heading}>Chia tiền phòng kỳ mới nhất</Text>
          </View>
          <View style={s.fieldGroup}>
            <Text style={s.fieldLabel}>Số người ở ghép</Text>
            <TextInput
              style={s.input}
              accessibilityLabel="Số người ở ghép"
              placeholder="Ví dụ: 2 hoặc 3"
              placeholderTextColor={colors.inkMuted}
              keyboardType="number-pad"
              maxLength={2}
              value={roommates}
              onChangeText={setRoommates}
            />
          </View>

          {/^[1-9][0-9]?$/.test(roommates) && Number(roommates) >= 2 ? (
            <View style={s.cardMuted}>
              <Text style={s.heading}>
                Chia đều: {money(Math.floor(Number(latest.total) / Number(roommates)))} / người
              </Text>
              {Number(latest.total) % Number(roommates) ? (
                <Text style={s.caption}>
                  Còn lẻ {money(Number(latest.total) % Number(roommates))} để phân bổ
                </Text>
              ) : null}
            </View>
          ) : null}

          <View style={s.fieldGroup}>
            <Text style={s.fieldLabel}>Chia theo số ngày ở thực tế (tuỳ chọn)</Text>
            <TextInput
              style={s.input}
              accessibilityLabel="Số ngày ở của từng người"
              placeholder="Ví dụ: 30 25 15"
              placeholderTextColor={colors.inkMuted}
              maxLength={100}
              value={daysPresent}
              onChangeText={setDaysPresent}
            />
            <Text style={s.caption}>
              Cách nhau bằng dấu cách. Tiền phòng chia đều; điện, nước và dịch vụ chia theo số ngày ở.
            </Text>
          </View>

          {daysPresent.trim() && !canSplitByDays ? (
            <Text style={s.error}>
              Nhập đúng số người, mỗi người từ 0 đến 31 ngày và ít nhất một người có ngày ở.
            </Text>
          ) : null}

          {shares.length ? (
            <View style={s.cardMuted}>
              {shares.map((share, index) => (
                <View key={index} style={s.line}>
                  <Text style={s.muted}>Người {index + 1} · {days[index]} ngày</Text>
                  <Text style={s.heading}>{money(share)}</Text>
                </View>
              ))}
            </View>
          ) : null}
        </View>
      ) : null}

      <View style={{ gap: 10 }}>
        <Text style={s.sectionTitle}>Lịch sử phiếu thu</Text>
        <ScrollView horizontal showsHorizontalScrollIndicator={false} contentContainerStyle={s.chipRow}>
          <Pressable
            accessibilityRole="button"
            accessibilityState={{ selected: fee === null }}
            onPress={() => setFee(null)}
            style={[s.chip, fee === null && s.chipActive]}
          >
            <Text style={[s.chipText, fee === null && s.chipTextActive]}>Tất cả</Text>
          </Pressable>
          {fees.map(([key, label]) => (
            <Pressable
              key={key}
              accessibilityRole="button"
              accessibilityState={{ selected: fee === key }}
              onPress={() => setFee(key)}
              style={[s.chip, fee === key && s.chipActive]}
            >
              <Text style={[s.chipText, fee === key && s.chipTextActive]}>{label}</Text>
            </Pressable>
          ))}
        </ScrollView>
      </View>

      {invoices.length ? (
        invoices.map((invoice) => {
          const invStatus = status(invoice, data.today);
          const overdue = !invoice.paid_at && invoice.due_on < data.today;
          return (
            <View key={invoice.id} style={s.card}>
              <View style={s.line}>
                <View>
                  <Text style={s.heading}>Phòng {room(invoice)} · Kỳ {invoice.period.slice(0, 7)}</Text>
                  <Text style={s.caption}>Hạn đóng {date(invoice.due_on)}</Text>
                </View>
                <View
                  style={[
                    s.badge,
                    invoice.paid_at
                      ? { backgroundColor: colors.successSoft, borderColor: '#86EFAC' }
                      : overdue
                        ? { backgroundColor: colors.dangerSoft, borderColor: colors.dangerBorder }
                        : { backgroundColor: colors.amberSoft, borderColor: colors.amberBorder },
                  ]}
                >
                  <Text
                    style={[
                      s.badgeText,
                      { color: invoice.paid_at ? colors.success : overdue ? colors.danger : colors.amberDark },
                    ]}
                  >
                    {invStatus}
                  </Text>
                </View>
              </View>

              <View style={s.divider} />

              {fees
                .filter(([key]) => !fee || key === fee)
                .map(([key, label]) => (
                  <View key={key} style={s.line}>
                    <Text style={s.muted}>
                      {label}
                      {key === 'electricity_cost'
                        ? ` · ${invoice.electricity} kWh`
                        : key === 'water_cost'
                          ? ` · ${invoice.water} m³`
                          : ''}
                    </Text>
                    <Text style={s.heading}>{money(invoice[key])}</Text>
                  </View>
                ))}

              {!fee ? (
                <>
                  <View style={s.divider} />
                  <View style={s.line}>
                    <Text style={s.heading}>Tổng cộng</Text>
                    <Text style={[s.heading, { color: colors.primary, fontSize: 17 }]}>{money(invoice.total)}</Text>
                  </View>
                </>
              ) : null}

              {invoice.paid_at ? (
                <View style={[s.cardMuted, { gap: 4, backgroundColor: colors.successSoft, borderColor: '#BBF7D0' }]}>
                  <View style={s.inlineHeading}>
                    <CheckCircle2 size={15} color={colors.success} />
                    <Text style={[s.caption, { color: colors.success }]}>
                      Đã thanh toán {date(invoice.paid_at)}
                      {invoice.payment_method ? ` · ${paymentMethodLabels[invoice.payment_method] ?? invoice.payment_method}` : ''}
                    </Text>
                  </View>
                  {invoice.payment_reference ? (
                    <Text style={[s.caption, { color: colors.inkSecondary }]}>Mã giao dịch: {invoice.payment_reference}</Text>
                  ) : null}
                </View>
              ) : (
                <Action
                  label={`Thanh toán phiếu này · ${money(invoice.total)}`}
                  icon={CreditCard}
                  size="sm"
                  disabled={busy}
                  onPress={() => onPayInvoice?.(invoice)}
                />
              )}
            </View>
          );
        })
      ) : (
        <View style={s.emptyBox}>
          <Text style={s.heading}>Chưa có phiếu thu</Text>
          <Text style={s.muted}>Khi chủ trọ lập hóa đơn hàng tháng, thông tin sẽ hiển thị tại đây.</Text>
        </View>
      )}

      {page && (page.current_page > 1 || page.current_page < page.last_page) ? (
        <View style={s.grid}>
          {page.current_page > 1 ? (
            <Action label="Trang trước" variant="outline" disabled={busy} onPress={() => onLoadPage(page.current_page - 1)} style={{ flex: 1 }} />
          ) : null}
          {page.current_page < page.last_page ? (
            <Action label="Trang sau" variant="soft" disabled={busy} onPress={() => onLoadPage(page.current_page + 1)} style={{ flex: 1 }} />
          ) : null}
        </View>
      ) : null}
    </>
  );
}
