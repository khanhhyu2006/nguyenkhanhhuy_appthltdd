// Hộp thanh toán tiền phòng qua MoMo API v2, mã QR và xác nhận thủ công.
import * as Clipboard from 'expo-clipboard';
import {
  AlertCircle,
  Building,
  Check,
  CheckCircle2,
  Copy,
  CreditCard,
  ExternalLink,
  QrCode,
  RefreshCw,
  ShieldCheck,
  Smartphone,
  Wallet,
  X,
} from 'lucide-react-native';
import { useState } from 'react';
import { ActivityIndicator, Linking, Modal, Platform, Pressable, ScrollView, Text, TextInput, View } from 'react-native';
import { SafeAreaView } from 'react-native-safe-area-context';
import { fees, paymentMethods } from '../config';
import s from '../styles';
import { colors, radius } from '../theme';
import { date, money } from '../utils';
import Action from './Action';
import QrCodeBox from './QrCodeBox';

const METHOD_ICONS = {
  bank_transfer: Building,
  momo: Wallet,
  vnpay: QrCode,
  zalopay: Smartphone,
};

const MOMO_COLOR = '#A50064';
const MOMO_SOFT = '#FDF2F8';
const MOMO_BORDER = '#FBCFE8';

export default function PaymentModal({
  visible,
  invoice,
  roomCode,
  busy,
  onClose,
  onConfirm,
  onCreateMomo,
  onQueryMomo,
}) {
  const [method, setMethod] = useState('bank_transfer');
  const [reference, setReference] = useState('');
  const [note, setNote] = useState('');
  const [copiedKey, setCopiedKey] = useState('');
  const [momoSession, setMomoSession] = useState(null);
  const [momoLoading, setMomoLoading] = useState(false);
  const [momoError, setMomoError] = useState('');
  const [momoStatusNote, setMomoStatusNote] = useState('');

  if (!visible || !invoice) return null;

  const cleanRoom = String(roomCode || 'PHONG').replace(/[^A-Za-z0-9]/g, '').toUpperCase() || 'PHONG';
  const periodCode = String(invoice.period || '').slice(0, 7).replace('-', '');
  const transferContent = `NT-${cleanRoom}-${periodCode}-HD${invoice.id}`;
  const isMomo = method === 'momo';
  const qrPayload = isMomo && momoSession
    ? (momoSession.qr_code_url || momoSession.pay_url)
    : `NHATRO|${method.toUpperCase()}|${transferContent}|${invoice.total}VND`;

  async function requestMomoSession() {
    if (!onCreateMomo || momoLoading) return;
    setMomoLoading(true);
    setMomoError('');
    setMomoStatusNote('');
    try {
      const session = await onCreateMomo(invoice);
      setMomoSession(session);
    } catch (failure) {
      setMomoError(failure?.message || 'Không kết nối được cổng thanh toán MoMo.');
    } finally {
      setMomoLoading(false);
    }
  }

  function handleSelectMethod(nextMethod) {
    setMethod(nextMethod);
    if (nextMethod === 'momo' && !momoSession && !momoLoading) {
      requestMomoSession();
    }
  }

  async function handleOpenMomoApp() {
    if (!momoSession) return;
    const targetUrl = Platform.OS === 'web'
      ? (momoSession.pay_url || momoSession.short_link)
      : (momoSession.deeplink || momoSession.pay_url || momoSession.short_link);
    if (!targetUrl) {
      setMomoError('Không có đường dẫn mở cổng MoMo.');
      return;
    }
    try {
      await Linking.openURL(targetUrl);
    } catch {
      if (momoSession.pay_url && targetUrl !== momoSession.pay_url) {
        try {
          await Linking.openURL(momoSession.pay_url);
          return;
        } catch {
          // Tiếp tục để hiển thị thông báo lỗi bên dưới.
        }
      }
      setMomoError('Không thể mở ứng dụng hoặc trang thanh toán MoMo trên thiết bị này.');
    }
  }

  async function handleVerifyMomoStatus() {
    if (!onQueryMomo || !momoSession || momoLoading) return;
    setMomoLoading(true);
    setMomoError('');
    setMomoStatusNote('');
    try {
      const result = await onQueryMomo(invoice, momoSession.order_id);
      if (result && !result.paid) {
        setMomoStatusNote(result.message || 'Giao dịch MoMo chưa hoàn tất. Vui lòng hoàn tất trên ví MoMo rồi kiểm tra lại.');
      }
    } catch (failure) {
      setMomoError(failure?.message || 'Không kiểm tra được trạng thái giao dịch từ MoMo.');
    } finally {
      setMomoLoading(false);
    }
  }

  async function copyText(key, value) {
    try {
      await Clipboard.setStringAsync(String(value));
      setCopiedKey(key);
      setTimeout(() => setCopiedKey((current) => (current === key ? '' : current)), 2000);
    } catch {
      // Bỏ qua giới hạn bộ nhớ tạm trên môi trường không hỗ trợ.
    }
  }

  return (
    <Modal visible={visible} transparent animationType="slide" onRequestClose={onClose}>
      <View style={{ flex: 1, backgroundColor: 'rgba(10, 24, 20, 0.56)', justifyContent: 'flex-end' }}>
        <SafeAreaView
          edges={['bottom']}
          style={{
            backgroundColor: colors.bg,
            borderTopLeftRadius: 24,
            borderTopRightRadius: 24,
            maxHeight: '92%',
            width: '100%',
            maxWidth: 680,
            alignSelf: 'center',
            overflow: 'hidden',
          }}
        >
          {/* Tiêu đề hộp thoại */}
          <View
            style={{
              flexDirection: 'row',
              alignItems: 'center',
              justifyContent: 'space-between',
              paddingHorizontal: 20,
              paddingVertical: 14,
              backgroundColor: colors.surface,
              borderBottomWidth: 1,
              borderBottomColor: colors.border,
            }}
          >
            <View style={s.inlineHeading}>
              <View style={[s.quickIconWrap, { backgroundColor: isMomo ? MOMO_SOFT : colors.primarySoft }]}>
                <CreditCard size={19} color={isMomo ? MOMO_COLOR : colors.primary} />
              </View>
              <View>
                <Text style={s.heading}>Thanh toán tiền phòng</Text>
                <Text style={s.caption}>
                  Phòng {roomCode || '—'} · Kỳ {String(invoice.period || '').slice(0, 7)}
                </Text>
              </View>
            </View>
            <Pressable
              accessibilityRole="button"
              accessibilityLabel="Đóng cửa sổ thanh toán"
              disabled={busy || momoLoading}
              onPress={onClose}
              style={s.iconButton}
            >
              <X size={20} color={colors.ink} />
            </Pressable>
          </View>

          <ScrollView keyboardShouldPersistTaps="handled" contentContainerStyle={{ padding: 16, gap: 14 }}>
            {/* Tóm tắt số tiền */}
            <View style={[s.card, { borderLeftWidth: 4, borderLeftColor: isMomo ? MOMO_COLOR : colors.primary }]}>
              <View style={s.line}>
                <Text style={s.caption}>Tổng số tiền cần thanh toán</Text>
                <Text style={s.caption}>Hạn {date(invoice.due_on)}</Text>
              </View>
              <Text style={[s.financeTotal, { color: isMomo ? MOMO_COLOR : colors.primary }]}>{money(invoice.total)}</Text>
              <View style={s.divider} />
              {fees.map(([key, label]) => (
                <View key={key} style={s.line}>
                  <Text style={s.muted}>
                    {label}
                    {key === 'electricity_cost'
                      ? ` (${invoice.electricity} kWh)`
                      : key === 'water_cost'
                        ? ` (${invoice.water} m³)`
                        : ''}
                  </Text>
                  <Text style={s.fieldLabel}>{money(invoice[key])}</Text>
                </View>
              ))}
              {Number(invoice.deposit_offset_amount) > 0 ? (
                <View style={s.line}>
                  <Text style={[s.caption, { color: colors.success }]}>Đã cấn trừ từ tiền cọc</Text>
                  <Text style={[s.fieldLabel, { color: colors.success }]}>
                    -{money(invoice.deposit_offset_amount)}
                  </Text>
                </View>
              ) : null}
            </View>

            {/* Chọn phương thức thanh toán */}
            <View style={s.card}>
              <Text style={s.fieldLabel}>Chọn phương thức thanh toán</Text>
              <View style={s.grid}>
                {paymentMethods.map((item) => {
                  const selected = method === item.key;
                  const isItemMomo = item.key === 'momo';
                  const activeColor = isItemMomo ? MOMO_COLOR : colors.primary;
                  const activeBg = isItemMomo ? MOMO_SOFT : colors.primarySoft;
                  const Icon = METHOD_ICONS[item.key] ?? CreditCard;
                  return (
                    <Pressable
                      key={item.key}
                      accessibilityRole="button"
                      accessibilityState={{ selected }}
                      onPress={() => handleSelectMethod(item.key)}
                      style={({ pressed }) => [
                        {
                          flexGrow: 1,
                          flexBasis: '46%',
                          minHeight: 66,
                          padding: 12,
                          borderRadius: radius.md,
                          borderWidth: 1.5,
                          borderColor: selected ? activeColor : colors.border,
                          backgroundColor: selected ? activeBg : colors.surfaceMuted,
                          gap: 4,
                        },
                        pressed && { opacity: 0.82 },
                      ]}
                    >
                      <View style={s.line}>
                        <Icon size={18} color={selected ? activeColor : colors.inkMuted} />
                        {selected ? <CheckCircle2 size={16} color={activeColor} /> : null}
                      </View>
                      <Text style={[s.fieldLabel, selected && { color: activeColor }]}>{item.label}</Text>
                      <Text style={s.caption} numberOfLines={1}>{item.sub}</Text>
                    </Pressable>
                  );
                })}
              </View>
            </View>

            {/* Luồng thanh toán MoMo API v2 hoặc mã QR thông thường */}
            {isMomo ? (
              <View style={[s.card, { alignItems: 'center', gap: 12, borderColor: MOMO_BORDER }]}>
                <View style={[s.badge, { backgroundColor: MOMO_SOFT, borderColor: MOMO_BORDER, alignSelf: 'center' }]}>
                  <Text style={[s.badgeText, { color: MOMO_COLOR }]}>
                    Cổng thanh toán MoMo · Số tiền khóa sẵn {money(momoSession?.amount ?? invoice.total)}
                  </Text>
                </View>

                {momoLoading ? (
                  <View style={{ paddingVertical: 20, alignItems: 'center', gap: 10 }}>
                    <ActivityIndicator size="large" color={MOMO_COLOR} />
                    <Text style={s.muted}>
                      Đang kết nối API MoMo và điền sẵn số tiền {money(invoice.total)}...
                    </Text>
                  </View>
                ) : momoError ? (
                  <View style={{ width: '100%', gap: 10 }}>
                    <View style={s.errorBanner}>
                      <AlertCircle size={18} color={colors.danger} />
                      <Text style={[s.error, { flex: 1 }]}>{momoError}</Text>
                    </View>
                    <Action
                      label="Thử tạo lại mã MoMo"
                      icon={RefreshCw}
                      onPress={requestMomoSession}
                      style={{ backgroundColor: MOMO_COLOR }}
                    />
                  </View>
                ) : momoSession ? (
                  <>
                    <Text style={s.heading}>Quét mã MoMo hoặc bấm mở ví MoMo</Text>
                    <Text style={[s.caption, { textAlign: 'center', color: colors.inkSecondary }]}>
                      Số tiền {money(momoSession.amount)} đã được gắn trực tiếp vào đơn MoMo — bạn không cần nhập lại số tiền.
                    </Text>
                    <QrCodeBox value={qrPayload} size={178} />

                    <View style={[s.cardMuted, { width: '100%', gap: 6 }]}>
                      <View style={s.line}>
                        <Text style={s.caption}>Mã đơn MoMo</Text>
                        <Text selectable style={s.fieldLabel}>{momoSession.order_id}</Text>
                      </View>
                      <View style={s.line}>
                        <Text style={s.caption}>Số tiền cố định</Text>
                        <Text style={[s.heading, { color: MOMO_COLOR }]}>{money(momoSession.amount)}</Text>
                      </View>
                      <Text style={s.caption}>{momoSession.order_info}</Text>
                    </View>

                    {momoStatusNote ? (
                      <View style={[s.notice, { width: '100%' }]}>
                        <Text style={[s.caption, { color: colors.amberDark }]}>{momoStatusNote}</Text>
                      </View>
                    ) : null}

                    <View style={{ width: '100%', gap: 8 }}>
                      <Action
                        label={`Mở MoMo thanh toán · ${money(momoSession.amount)}`}
                        icon={ExternalLink}
                        disabled={busy || momoLoading}
                        onPress={handleOpenMomoApp}
                        style={{ backgroundColor: MOMO_COLOR }}
                      />
                      <Action
                        label="Kiểm tra kết quả từ MoMo"
                        variant="soft"
                        icon={RefreshCw}
                        disabled={busy || momoLoading}
                        onPress={handleVerifyMomoStatus}
                      />
                    </View>
                  </>
                ) : null}
              </View>
            ) : (
              <View style={[s.card, { alignItems: 'center', gap: 12 }]}>
                <Text style={s.heading}>Quét mã QR thanh toán nhanh</Text>
                <QrCodeBox value={qrPayload} size={172} />
                <View style={[s.cardMuted, { width: '100%', gap: 8 }]}>
                  <View style={s.line}>
                    <View style={{ flex: 1 }}>
                      <Text style={s.caption}>Nội dung chuyển khoản</Text>
                      <Text selectable style={s.heading}>{transferContent}</Text>
                    </View>
                    <Pressable
                      accessibilityRole="button"
                      accessibilityLabel="Sao chép nội dung chuyển khoản"
                      onPress={() => copyText('content', transferContent)}
                      style={[s.chip, { minHeight: 36, paddingHorizontal: 10, paddingVertical: 6 }]}
                    >
                      {copiedKey === 'content' ? <Check size={14} color={colors.success} /> : <Copy size={14} color={colors.primary} />}
                      <Text style={[s.caption, { color: copiedKey === 'content' ? colors.success : colors.primary }]}>
                        {copiedKey === 'content' ? 'Đã chép' : 'Chép mã'}
                      </Text>
                    </Pressable>
                  </View>

                  <View style={s.divider} />

                  <View style={s.line}>
                    <View style={{ flex: 1 }}>
                      <Text style={s.caption}>Số tiền chính xác</Text>
                      <Text selectable style={s.heading}>{money(invoice.total)}</Text>
                    </View>
                    <Pressable
                      accessibilityRole="button"
                      accessibilityLabel="Sao chép số tiền"
                      onPress={() => copyText('amount', String(invoice.total))}
                      style={[s.chip, { minHeight: 36, paddingHorizontal: 10, paddingVertical: 6 }]}
                    >
                      {copiedKey === 'amount' ? <Check size={14} color={colors.success} /> : <Copy size={14} color={colors.primary} />}
                      <Text style={[s.caption, { color: copiedKey === 'amount' ? colors.success : colors.primary }]}>
                        {copiedKey === 'amount' ? 'Đã chép' : 'Chép tiền'}
                      </Text>
                    </Pressable>
                  </View>
                </View>
              </View>
            )}

            {/* Mã tham chiếu và ghi chú tùy chọn */}
            <View style={s.card}>
              <Text style={s.caption}>
                {isMomo
                  ? 'Hoặc xác nhận thủ công nếu bạn đã chuyển MoMo qua máy khác:'
                  : 'Xác nhận thông tin giao dịch:'}
              </Text>
              <View style={s.fieldGroup}>
                <Text style={s.fieldLabel}>Mã giao dịch ngân hàng / ví (tuỳ chọn)</Text>
                <TextInput
                  style={s.input}
                  accessibilityLabel="Mã giao dịch"
                  placeholder={`Để trống hệ thống tự gắn mã ${momoSession?.order_id || transferContent}`}
                  placeholderTextColor={colors.inkMuted}
                  maxLength={100}
                  value={reference}
                  onChangeText={setReference}
                />
              </View>
              <View style={s.fieldGroup}>
                <Text style={s.fieldLabel}>Ghi chú cho chủ trọ (tuỳ chọn)</Text>
                <TextInput
                  style={s.input}
                  accessibilityLabel="Ghi chú thanh toán"
                  placeholder="Ví dụ: Đã chuyển khoản đủ tiền phòng và điện nước"
                  placeholderTextColor={colors.inkMuted}
                  maxLength={500}
                  value={note}
                  onChangeText={setNote}
                />
              </View>

              <View style={[s.cardMuted, { flexDirection: 'row', alignItems: 'center', gap: 8 }]}>
                <ShieldCheck size={17} color={colors.primary} />
                <Text style={[s.caption, { flex: 1, lineHeight: 17 }]}>
                  Gửi báo thanh toán chưa có nghĩa là phiếu đã thu. Chủ trọ sẽ kiểm tra giao dịch và xác nhận khi đã nhận được tiền.
                </Text>
              </View>

              <Action
                label={
                  busy
                    ? 'Đang xử lý thanh toán...'
                    : isMomo
                      ? `Báo đã chuyển MoMo · chờ chủ trọ xác nhận · ${money(invoice.total)}`
                      : `Báo đã chuyển khoản · chờ chủ trọ xác nhận · ${money(invoice.total)}`
                }
                variant={isMomo ? 'outline' : 'primary'}
                icon={CreditCard}
                disabled={busy || momoLoading}
                onPress={() =>
                  onConfirm(invoice, {
                    payment_method: method,
                    payment_reference: reference.trim() || momoSession?.order_id || transferContent,
                    payment_note: note.trim() || null,
                  })
                }
              />
            </View>
          </ScrollView>
        </SafeAreaView>
      </View>
    </Modal>
  );
}
