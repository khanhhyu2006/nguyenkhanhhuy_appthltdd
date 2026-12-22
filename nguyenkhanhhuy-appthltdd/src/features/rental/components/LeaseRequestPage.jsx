import { useState } from 'react';
import { CalendarDays, FileText } from 'lucide-react-native';
import { Pressable, Text, TextInput, View } from 'react-native';
import Action from './Action';
import s from '../styles';
import { colors } from '../theme';
import { date, formatDateInput, parseDisplayDateToIso } from '../utils';

const statusLabels = { pending: 'Đang chờ chủ trọ', accepted: 'Đã đồng ý', rejected: 'Chưa được chấp nhận' };

/** Trang riêng để gửi đề nghị gia hạn hoặc báo ngày dự kiến trả phòng. */
export default function LeaseRequestPage({ activeLeases, requests, busy, onSubmit }) {
  const [leaseId, setLeaseId] = useState(activeLeases[0]?.id ?? null);
  const [requestType, setRequestType] = useState('renew');
  const [requestedDate, setRequestedDate] = useState('');
  const [note, setNote] = useState('');
  const lease = activeLeases.find((item) => item.id === leaseId) ?? activeLeases[0] ?? null;

  const requestedDateIso = parseDisplayDateToIso(requestedDate);

  async function submit() {
    if (!lease || !requestedDateIso) return;
    const succeeded = await onSubmit({
      lease_id: lease.id,
      request_type: requestType,
      requested_date: requestedDateIso,
      note: note.trim() || null,
    });
    if (succeeded) setNote('');
  }

  return (
    <View style={{ gap: 12 }}>
      <View style={[s.card, { borderTopWidth: 3, borderTopColor: colors.violet }]}>
        <View style={s.inlineHeading}>
          <CalendarDays size={20} color={colors.violet} />
          <Text style={s.sectionTitle}>Kế hoạch hợp đồng</Text>
        </View>
        <Text style={s.muted}>Gửi chủ trọ ngày bạn muốn gia hạn hoặc dự kiến trả phòng. Yêu cầu cần được chủ trọ xác nhận và chưa tự thay đổi hợp đồng.</Text>

        {!lease ? (
          <Text style={s.muted}>Bạn cần có hợp đồng đang hiệu lực để gửi yêu cầu.</Text>
        ) : (
          <>
            {activeLeases.length > 1 ? (
              <View style={s.fieldGroup}>
                <Text style={s.fieldLabel}>Chọn hợp đồng</Text>
                <View style={s.grid}>
                  {activeLeases.map((item) => {
                    const selected = lease.id === item.id;
                    return (
                      <Pressable key={item.id} accessibilityRole="button" accessibilityState={{ selected }} onPress={() => setLeaseId(item.id)} style={[s.chip, selected && s.chipActive]}>
                        <Text style={[s.chipText, selected && s.chipTextActive]}>{item.building} · {item.code}</Text>
                      </Pressable>
                    );
                  })}
                </View>
              </View>
            ) : (
              <View style={s.cardMuted}>
                <View style={s.inlineHeading}><FileText size={17} color={colors.primary} /><Text style={s.fieldLabel}>{lease.building} · Phòng {lease.code}</Text></View>
              </View>
            )}

            <View style={s.fieldGroup}>
              <Text style={s.fieldLabel}>Loại yêu cầu</Text>
              <View style={s.grid}>
                {[
                  ['renew', 'Xin gia hạn'],
                  ['move_out', 'Báo dự kiến trả phòng'],
                ].map(([key, label]) => {
                  const selected = requestType === key;
                  return (
                    <Pressable key={key} accessibilityRole="button" accessibilityState={{ selected }} onPress={() => setRequestType(key)} style={[s.chip, selected && s.chipActive]}>
                      <Text style={[s.chipText, selected && s.chipTextActive]}>{label}</Text>
                    </Pressable>
                  );
                })}
              </View>
            </View>

            {requestType === 'move_out' ? (
              <Text style={s.noticeText}>
                {lease.allow_last_month_offset !== false
                  ? `Phòng ${lease.code}: cần báo trước ít nhất ${lease.move_out_notice_days ?? 30} ngày để đủ điều kiện cấn trừ tiền cọc vào tháng cuối.`
                  : `Phòng ${lease.code} không áp dụng cấn trừ tiền cọc vào tháng cuối.`}
              </Text>
            ) : null}

            <View style={s.fieldGroup}>
              <Text style={s.fieldLabel}>Ngày dự kiến (DD/MM/YYYY) *</Text>
              <TextInput
                style={s.input}
                accessibilityLabel="Ngày dự kiến"
                placeholder="Ví dụ: 30/06/2027"
                placeholderTextColor={colors.inkMuted}
                keyboardType="number-pad"
                maxLength={10}
                value={requestedDate}
                onChangeText={(value) => setRequestedDate(formatDateInput(value))}
              />
              {requestedDate && !requestedDateIso ? <Text style={s.error}>Nhập đúng ngày theo định dạng DD/MM/YYYY (ví dụ: 30/06/2027).</Text> : null}
            </View>
            <View style={s.fieldGroup}>
              <Text style={s.fieldLabel}>Ghi chú thêm</Text>
              <TextInput style={[s.input, s.multiline]} accessibilityLabel="Ghi chú cho chủ trọ" placeholder="Nội dung muốn trao đổi (không bắt buộc)" placeholderTextColor={colors.inkMuted} multiline maxLength={1000} value={note} onChangeText={setNote} />
            </View>
            <Action label={busy ? 'Đang gửi yêu cầu...' : 'Gửi yêu cầu'} disabled={busy || !requestedDateIso} onPress={submit} />
          </>
        )}
      </View>

      <View style={s.card}>
        <Text style={s.heading}>Lịch sử yêu cầu</Text>
        {requests.length ? requests.map((item) => (
          <View style={s.cardMuted} key={item.id}>
            <View style={s.line}>
              <Text style={s.fieldLabel}>{item.request_type === 'renew' ? 'Xin gia hạn' : 'Báo trả phòng'} · {date(item.requested_date)}</Text>
              <Text style={s.caption}>{statusLabels[item.status] ?? item.status}</Text>
            </View>
            {item.note ? <Text style={s.muted}>{item.note}</Text> : null}
            {item.owner_reply ? <Text style={s.muted}>Phản hồi: {item.owner_reply}</Text> : null}
          </View>
        )) : <Text style={s.muted}>Bạn chưa gửi yêu cầu gia hạn hoặc trả phòng nào.</Text>}
      </View>
    </View>
  );
}
