// Màn hình tài chính: biểu đồ điện nước sáu tháng, ước tính hóa đơn, chia tiền ở ghép và lịch sử phiếu thu.
import * as Clipboard from 'expo-clipboard';
import {
  BarChart3,
  Calculator,
  Check,
  CheckCircle2,
  ChevronDown,
  ChevronUp,
  Copy,
  CreditCard,
  Droplets,
  Home,
  Share2,
  ShieldCheck,
  SlidersHorizontal,
  Sparkles,
  WalletCards,
  Zap,
} from 'lucide-react-native';
import { useMemo, useState } from 'react';
import { Pressable, ScrollView, Text, TextInput, View } from 'react-native';
import { depositTransactionLabels, fees, paymentMethodLabels } from '../config';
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
  activeLease,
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
  onShareReceipt,
}) {
  const [chartMetric, setChartMetric] = useState('electricity');
  const [estElectric, setEstElectric] = useState('');
  const [estWater, setEstWater] = useState('');
  const [estService, setEstService] = useState('');
  const [splitCopied, setSplitCopied] = useState(false);
  const [expandedInvoices, setExpandedInvoices] = useState({});

  function toggleInvoice(invoiceId) {
    setExpandedInvoices((prev) => ({ ...prev, [invoiceId]: !prev[invoiceId] }));
  }

  const latestStatus = latest ? status(latest, data.today) : null;
  const latestPending = latest?.payment_status === 'pending_confirmation';
  const isOverdue = latest && !latest.paid_at && !latestPending && latest.due_on < data.today;

  const chartSeries = useMemo(() => {
    const sorted = [...invoices]
      .filter((item) => item && item.period)
      .sort((a, b) => String(a.period).localeCompare(String(b.period)))
      .slice(-6);
    const maxVal = Math.max(1, ...sorted.map((item) => Number(item[chartMetric] || 0)));
    return sorted.map((item, idx) => {
      const val = Number(item[chartMetric] || 0);
      const prevVal = idx > 0 ? Number(sorted[idx - 1][chartMetric] || 0) : null;
      const diffPct = prevVal && prevVal > 0 ? Math.round(((val - prevVal) / prevVal) * 100) : null;
      return {
        id: item.id,
        label: String(item.period).slice(5, 7) + '/' + String(item.period).slice(2, 4),
        value: val,
        pct: val > 0 ? Math.max(10, Math.round((val / maxVal) * 100)) : 4,
        diffPct,
      };
    });
  }, [invoices, chartMetric]);

  const estimate = useMemo(() => {
    if (!activeLease) return null;
    const rent = Number(activeLease.rent || latest?.rent || 0);
    const eRate = Number(activeLease.electricity_rate || 0);
    const wRate = Number(activeLease.water_rate || 0);
    const eUnits = Math.max(0, Number(estElectric.replace(/\D/g, '') || 0));
    const wUnits = Math.max(0, Number(estWater.replace(/\D/g, '') || 0));
    const svc = Math.max(0, Number(estService.replace(/\D/g, '') || 0));
    const eCost = eUnits * eRate;
    const wCost = wUnits * wRate;
    return {
      rent,
      eRate,
      wRate,
      eCost,
      wCost,
      svc,
      total: rent + eCost + wCost + svc,
    };
  }, [activeLease, latest?.rent, estElectric, estWater, estService]);

  const equalRoommatesValid = /^[1-9][0-9]?$/.test(roommates) && Number(roommates) >= 2;

  async function copySplitSummary() {
    if (!latest) return;
    const roomName = room(latest) ? `Phòng ${room(latest)} · ` : '';
    const lines = [
      `Tiền phòng ${roomName}kỳ ${String(latest.period || '').slice(0, 7)}: ${money(latest.total)}`,
      `- Phòng: ${money(latest.rent)} | Điện (${latest.electricity} kWh): ${money(latest.electricity_cost)} | Nước (${latest.water} m³): ${money(latest.water_cost)} | DV: ${money(latest.service_cost)}`,
    ];
    if (shares.length) {
      shares.forEach((share, idx) => {
        lines.push(`• Người ${idx + 1} (${days[idx]} ngày): ${money(share)}`);
      });
    } else if (equalRoommatesValid) {
      const count = Number(roommates);
      lines.push(`• Chia đều ${count} người: ${money(Math.floor(Number(latest.total) / count))} / người`);
    }
    try {
      await Clipboard.setStringAsync(lines.join('\n'));
      setSplitCopied(true);
      setTimeout(() => setSplitCopied(false), 2000);
    } catch {
      // Bỏ qua lỗi bộ nhớ tạm trên môi trường bị hạn chế.
    }
  }

  return (
    <>
      <View style={s.financeHero}>
        <View style={s.line}>
          <View style={s.inlineHeading}>
            <WalletCards color="#A7F3D0" size={20} />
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
          <Text style={[s.muted, { color: '#D1FAE5' }]}>
            Kỳ {latest.period.slice(0, 7)} · Hạn đóng {date(latest.due_on)}
          </Text>
        ) : null}
        {latest && Number(latest.deposit_offset_amount) > 0 ? (
          <Text style={[s.caption, { color: '#A7F3D0' }]}>
            Đã cấn trừ từ tiền cọc: -{money(latest.deposit_offset_amount)}
          </Text>
        ) : null}
        {latestPending ? (
          <View style={[s.cardMuted, { backgroundColor: colors.amberSoft, borderColor: colors.amberBorder }]}>
            <Text style={[s.caption, { color: colors.amberDark }]}>Bạn đã báo chuyển tiền. Phiếu sẽ chuyển sang “Đã thu” sau khi chủ trọ xác nhận nhận được tiền.</Text>
          </View>
        ) : null}
        {latest && !latest.paid_at && !latestPending ? (
          <Action
            label={`Thanh toán ngay · ${money(latest.total)}`}
            variant="amber"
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

      {/* Biểu đồ cột điện và nước trong sáu tháng */}
      {chartSeries.length ? (
        <View style={[s.card, { borderTopWidth: 3, borderTopColor: colors.emerald }]}>
          <View style={s.line}>
            <View style={s.inlineHeading}>
              <BarChart3 size={19} color={colors.emerald} />
              <Text style={s.heading}>Biểu đồ điện – nước {chartSeries.length} kỳ gần nhất</Text>
            </View>
          </View>
          <View style={s.grid}>
            <Pressable
              accessibilityRole="button"
              accessibilityState={{ selected: chartMetric === 'electricity' }}
              onPress={() => setChartMetric('electricity')}
              style={[s.chip, chartMetric === 'electricity' && s.chipAmberActive]}
            >
              <Zap size={14} color={chartMetric === 'electricity' ? colors.white : colors.amberDark} />
              <Text style={[s.chipText, chartMetric === 'electricity' && s.chipTextActive]}>Điện (kWh)</Text>
            </Pressable>
            <Pressable
              accessibilityRole="button"
              accessibilityState={{ selected: chartMetric === 'water' }}
              onPress={() => setChartMetric('water')}
              style={[s.chip, chartMetric === 'water' && s.chipActive]}
            >
              <Droplets size={14} color={chartMetric === 'water' ? colors.white : colors.blue} />
              <Text style={[s.chipText, chartMetric === 'water' && s.chipTextActive]}>Nước (m³)</Text>
            </Pressable>
          </View>

          <View style={{ flexDirection: 'row', alignItems: 'flex-end', gap: 8, paddingTop: 10 }}>
            {chartSeries.map((bar) => (
              <View key={bar.id} style={{ flex: 1, alignItems: 'center', gap: 4 }}>
                <Text style={[s.caption, { fontSize: 11, color: colors.ink }]}>
                  {bar.value} {chartMetric === 'electricity' ? 'kWh' : 'm³'}
                </Text>
                <View
                  style={{
                    width: '100%',
                    maxWidth: 38,
                    height: 96,
                    backgroundColor: colors.surfaceMuted,
                    borderRadius: 10,
                    justifyContent: 'flex-end',
                    overflow: 'hidden',
                    borderWidth: 1,
                    borderColor: colors.border,
                  }}
                >
                  <View
                    style={{
                      width: '100%',
                      height: `${bar.pct}%`,
                      backgroundColor: chartMetric === 'electricity' ? colors.amber : colors.blue,
                      borderRadius: 8,
                    }}
                  />
                </View>
                <Text style={[s.caption, { fontSize: 11 }]}>{bar.label}</Text>
                {bar.diffPct !== null ? (
                  <Text
                    style={[
                      s.caption,
                      {
                        fontSize: 10,
                        color: bar.diffPct > 0 ? colors.danger : bar.diffPct < 0 ? colors.success : colors.inkMuted,
                      },
                    ]}
                  >
                    {bar.diffPct > 0 ? `+${bar.diffPct}%` : `${bar.diffPct}%`}
                  </Text>
                ) : null}
              </View>
            ))}
          </View>
        </View>
      ) : null}

      {/* Ước tính hóa đơn hằng tháng */}
      {estimate ? (
        <View style={s.card}>
          <View style={s.inlineHeading}>
            <SlidersHorizontal size={19} color={colors.tealDark} />
            <View style={{ flex: 1 }}>
              <Text style={s.heading}>Ước tính tiền phòng tháng này</Text>
              <Text style={s.caption}>
                Phòng {money(estimate.rent)} · Điện {money(estimate.eRate)}/kWh · Nước {money(estimate.wRate)}/m³
              </Text>
            </View>
          </View>
          <View style={s.grid}>
            <View style={{ flex: 1, minWidth: 100, gap: 4 }}>
              <Text style={s.caption}>Số điện dự kiến (kWh)</Text>
              <TextInput
                style={s.input}
                accessibilityLabel="Số điện dự kiến"
                placeholder="VD: 80"
                placeholderTextColor={colors.inkMuted}
                keyboardType="number-pad"
                maxLength={5}
                value={estElectric}
                onChangeText={setEstElectric}
              />
            </View>
            <View style={{ flex: 1, minWidth: 100, gap: 4 }}>
              <Text style={s.caption}>Số nước dự kiến (m³)</Text>
              <TextInput
                style={s.input}
                accessibilityLabel="Số nước dự kiến"
                placeholder="VD: 5"
                placeholderTextColor={colors.inkMuted}
                keyboardType="number-pad"
                maxLength={5}
                value={estWater}
                onChangeText={setEstWater}
              />
            </View>
            <View style={{ flex: 1, minWidth: 120, gap: 4 }}>
              <Text style={s.caption}>Dịch vụ khác (₫)</Text>
              <TextInput
                style={s.input}
                accessibilityLabel="Phí dịch vụ dự kiến"
                placeholder={latest ? String(latest.service_cost || 0) : '0'}
                placeholderTextColor={colors.inkMuted}
                keyboardType="number-pad"
                maxLength={8}
                value={estService}
                onChangeText={setEstService}
              />
            </View>
          </View>
          <View style={[s.cardMuted, { gap: 4 }]}>
            <View style={s.line}>
              <Text style={s.muted}>Điện + Nước tạm tính</Text>
              <Text style={s.heading}>{money(estimate.eCost + estimate.wCost)}</Text>
            </View>
            <View style={s.line}>
              <Text style={s.heading}>Tổng dự kiến cả tháng</Text>
              <Text style={[s.heading, { fontSize: 17, color: colors.tealDark }]}>{money(estimate.total)}</Text>
            </View>
          </View>
        </View>
      ) : null}

      {/* Chia hóa đơn cho người ở ghép và sao chép nhanh */}
      {latest ? (
        <View style={s.card}>
          <View style={s.line}>
            <View style={s.inlineHeading}>
              <Calculator size={19} color={colors.primary} />
              <Text style={s.heading}>Chia tiền phòng kỳ mới nhất</Text>
            </View>
            {equalRoommatesValid || shares.length ? (
              <Pressable
                accessibilityRole="button"
                accessibilityLabel="Sao chép kết quả chia tiền"
                onPress={copySplitSummary}
                style={[s.chip, { minHeight: 34, paddingHorizontal: 10, paddingVertical: 5 }]}
              >
                {splitCopied ? <Check size={14} color={colors.success} /> : <Copy size={14} color={colors.primary} />}
                <Text style={[s.caption, { color: splitCopied ? colors.success : colors.primary }]}>
                  {splitCopied ? 'Đã chép' : 'Chép gửi nhóm'}
                </Text>
              </Pressable>
            ) : null}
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

          {equalRoommatesValid ? (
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

      {(data.deposit_transactions ?? []).length ? (
        <View style={[s.card, { borderTopWidth: 3, borderTopColor: colors.emerald }]}>
          <View style={s.line}>
            <View style={s.inlineHeading}>
              <ShieldCheck size={19} color={colors.emerald} />
              <Text style={s.heading}>Sổ cái &amp; Biến động tiền cọc</Text>
            </View>
            {activeLease ? (
              <Text style={[s.caption, { color: colors.emeraldDark }]}>
                Số dư: {money(activeLease.deposit_balance ?? activeLease.deposit)}
              </Text>
            ) : null}
          </View>
          {(data.deposit_transactions ?? []).map((tx) => {
            const isCredit = Number(tx.amount) >= 0;
            return (
              <View key={`ledger-${tx.id}`} style={s.cardMuted}>
                <View style={s.line}>
                  <Text style={s.fieldLabel}>
                    {depositTransactionLabels[tx.type] ?? tx.type}
                    {tx.room_code ? ` · Phòng ${tx.room_code}` : ''}
                  </Text>
                  <Text style={[s.heading, { color: isCredit ? colors.success : colors.danger }]}>
                    {isCredit ? '+' : '-'}{money(Math.abs(Number(tx.amount)))}
                  </Text>
                </View>
                <Text style={s.muted}>{tx.reason}</Text>
                <View style={s.line}>
                  <Text style={s.caption}>Số dư sau GD: {money(tx.balance_after)}</Text>
                  <Text style={s.caption}>{date(tx.created_at)}</Text>
                </View>
              </View>
            );
          })}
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
          const paymentPending = invoice.payment_status === 'pending_confirmation';
          const overdue = !invoice.paid_at && !paymentPending && invoice.due_on < data.today;
          const expanded = Boolean(expandedInvoices[invoice.id]);
          const summaryAmount = fee ? invoice[fee] : invoice.total;
          return (
            <View key={invoice.id} style={s.card}>
              <Pressable
                accessibilityRole="button"
                accessibilityLabel={`Xem chi tiết phiếu thu Phòng ${room(invoice)} kỳ ${invoice.period.slice(0, 7)}`}
                accessibilityState={{ expanded }}
                onPress={() => toggleInvoice(invoice.id)}
                style={({ pressed }) => [s.line, pressed && { opacity: 0.78 }]}
              >
                <View style={{ flex: 1, gap: 2 }}>
                  <Text style={s.heading}>Phòng {room(invoice)} · Kỳ {invoice.period.slice(0, 7)}</Text>
                  <Text style={s.caption}>
                    Hạn {date(invoice.due_on)} · {expanded ? 'Chạm để thu gọn' : 'Chạm để xem chi tiết'}
                  </Text>
                </View>

                <View style={{ alignItems: 'flex-end', gap: 4 }}>
                  <Text style={[s.heading, { color: colors.primary, fontSize: 16 }]}>
                    {money(summaryAmount)}
                  </Text>
                  <View style={[s.inlineHeading, { gap: 6 }]}>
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
                    {expanded ? (
                      <ChevronUp size={18} color={colors.inkMuted} />
                    ) : (
                      <ChevronDown size={18} color={colors.inkMuted} />
                    )}
                  </View>
                </View>
              </Pressable>

              {expanded ? (
                <>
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
                      {Number(invoice.deposit_offset_amount) > 0 ? (
                        <View style={s.line}>
                          <Text style={[s.caption, { color: colors.success }]}>Đã cấn trừ từ tiền cọc</Text>
                          <Text style={[s.heading, { color: colors.success }]}>
                            -{money(invoice.deposit_offset_amount)}
                          </Text>
                        </View>
                      ) : null}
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
                  ) : paymentPending ? (
                    <View style={[s.cardMuted, { gap: 4, backgroundColor: colors.amberSoft, borderColor: colors.amberBorder }]}>
                      <Text style={[s.caption, { color: colors.amberDark }]}>Đã gửi báo thanh toán · đang chờ chủ trọ xác nhận đã nhận tiền.</Text>
                      {invoice.payment_method ? <Text style={[s.caption, { color: colors.inkSecondary }]}>{paymentMethodLabels[invoice.payment_method] ?? invoice.payment_method}</Text> : null}
                      {invoice.payment_reference ? <Text style={[s.caption, { color: colors.inkSecondary }]}>Mã giao dịch: {invoice.payment_reference}</Text> : null}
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
                  <Action
                    label={invoice.paid_at ? 'Chia sẻ / Tải biên lai' : 'Chia sẻ phiếu thu'}
                    variant="outline"
                    icon={Share2}
                    size="sm"
                    disabled={busy}
                    onPress={() => onShareReceipt?.(invoice)}
                  />
                </>
              ) : null}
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
