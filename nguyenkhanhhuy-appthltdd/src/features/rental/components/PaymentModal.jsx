// In-app rent payment modal with QR code, payment methods, copyable transfer content, and instant confirmation.
import * as Clipboard from 'expo-clipboard';
import {
  Building,
  Check,
  CheckCircle2,
  Copy,
  CreditCard,
  QrCode,
  ShieldCheck,
  Smartphone,
  Wallet,
  X,
} from 'lucide-react-native';
import { useState } from 'react';
import { Modal, Pressable, ScrollView, Text, TextInput, View } from 'react-native';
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

export default function PaymentModal({ visible, invoice, roomCode, busy, onClose, onConfirm }) {
  const [method, setMethod] = useState('bank_transfer');
  const [reference, setReference] = useState('');
  const [note, setNote] = useState('');
  const [copiedKey, setCopiedKey] = useState('');

  if (!visible || !invoice) return null;

  const cleanRoom = String(roomCode || 'PHONG').replace(/[^A-Za-z0-9]/g, '').toUpperCase() || 'PHONG';
  const periodCode = String(invoice.period || '').slice(0, 7).replace('-', '');
  const transferContent = `NT-${cleanRoom}-${periodCode}-HD${invoice.id}`;
  const qrPayload = `NHATRO|${method.toUpperCase()}|${transferContent}|${invoice.total}VND`;

  async function copyText(key, value) {
    try {
      await Clipboard.setStringAsync(String(value));
      setCopiedKey(key);
      setTimeout(() => setCopiedKey((current) => (current === key ? '' : current)), 2000);
    } catch {
      // Ignore clipboard restriction on unsupported environments.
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
          {/* Modal Header */}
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
              <View style={[s.quickIconWrap, { backgroundColor: colors.primarySoft }]}>
                <CreditCard size={19} color={colors.primary} />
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
              disabled={busy}
              onPress={onClose}
              style={s.iconButton}
            >
              <X size={20} color={colors.ink} />
            </Pressable>
          </View>

          <ScrollView keyboardShouldPersistTaps="handled" contentContainerStyle={{ padding: 16, gap: 14 }}>
            {/* Amount Summary */}
            <View style={[s.card, { borderLeftWidth: 4, borderLeftColor: colors.primary }]}>
              <View style={s.line}>
                <Text style={s.caption}>Tổng số tiền cần thanh toán</Text>
                <Text style={s.caption}>Hạn {date(invoice.due_on)}</Text>
              </View>
              <Text style={[s.financeTotal, { color: colors.primary }]}>{money(invoice.total)}</Text>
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
            </View>

            {/* Payment Method Selector */}
            <View style={s.card}>
              <Text style={s.fieldLabel}>Chọn phương thức thanh toán</Text>
              <View style={s.grid}>
                {paymentMethods.map((item) => {
                  const selected = method === item.key;
                  const Icon = METHOD_ICONS[item.key] ?? CreditCard;
                  return (
                    <Pressable
                      key={item.key}
                      accessibilityRole="button"
                      accessibilityState={{ selected }}
                      onPress={() => setMethod(item.key)}
                      style={({ pressed }) => [
                        {
                          flexGrow: 1,
                          flexBasis: '46%',
                          minHeight: 66,
                          padding: 12,
                          borderRadius: radius.md,
                          borderWidth: 1.5,
                          borderColor: selected ? colors.primary : colors.border,
                          backgroundColor: selected ? colors.primarySoft : colors.surfaceMuted,
                          gap: 4,
                        },
                        pressed && { opacity: 0.82 },
                      ]}
                    >
                      <View style={s.line}>
                        <Icon size={18} color={selected ? colors.primary : colors.inkMuted} />
                        {selected ? <CheckCircle2 size={16} color={colors.primary} /> : null}
                      </View>
                      <Text style={[s.fieldLabel, selected && { color: colors.primary }]}>{item.label}</Text>
                      <Text style={s.caption} numberOfLines={1}>{item.sub}</Text>
                    </Pressable>
                  );
                })}
              </View>
            </View>

            {/* Dynamic QR & Transfer Content */}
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

            {/* Optional Reference & Note */}
            <View style={s.card}>
              <View style={s.fieldGroup}>
                <Text style={s.fieldLabel}>Mã giao dịch ngân hàng / ví (tuỳ chọn)</Text>
                <TextInput
                  style={s.input}
                  accessibilityLabel="Mã giao dịch"
                  placeholder={`Để trống hệ thống tự gắn mã ${transferContent}`}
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
                  Biên lai điện tử và mã giao dịch sẽ được lưu ngay vào cơ sở dữ liệu và đồng bộ lên trang quản trị của chủ trọ.
                </Text>
              </View>

              <Action
                label={busy ? 'Đang xử lý thanh toán...' : `Xác nhận thanh toán · ${money(invoice.total)}`}
                icon={CreditCard}
                disabled={busy}
                onPress={() =>
                  onConfirm(invoice, {
                    payment_method: method,
                    payment_reference: reference.trim() || transferContent,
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
