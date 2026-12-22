import { useState } from 'react';
import { Pressable, Text, View } from 'react-native';
import s from '../styles';
import { ResidenceRegistrationForm } from './ProfileSection';

/** Trang riêng để người thuê khai thông tin tạm trú từ lối tắt ở trang chủ. */
export default function ResidenceRegistrationPage({ data, activeLeases, busy, onSubmit }) {
  const [leaseId, setLeaseId] = useState(activeLeases[0]?.id ?? null);
  const lease = activeLeases.find((item) => item.id === leaseId) ?? activeLeases[0] ?? null;
  const profile = lease?.resident_profiles?.find((item) => item.is_mine) ?? null;

  return (
    <View style={{ gap: 12 }}>
      <View style={s.card}>
        <Text style={s.sectionTitle}>Đăng ký tạm trú</Text>
        <Text style={s.muted}>Khai thông tin cá nhân để gửi chủ trọ kiểm tra và thực hiện đăng ký.</Text>
      </View>

      {activeLeases.length > 1 ? (
        <View style={s.card}>
          <Text style={s.fieldLabel}>Chọn phòng đang thuê</Text>
          <View style={s.grid}>
            {activeLeases.map((item) => {
              const selected = lease?.id === item.id;
              return (
                <Pressable
                  key={item.id}
                  accessibilityRole="button"
                  accessibilityState={{ selected }}
                  onPress={() => setLeaseId(item.id)}
                  style={[s.chip, selected && s.chipActive]}
                >
                  <Text style={[s.chipText, selected && s.chipTextActive]}>{item.building} · {item.code}</Text>
                </Pressable>
              );
            })}
          </View>
        </View>
      ) : null}

      <ResidenceRegistrationForm
        key={`${lease?.id ?? 'none'}-${profile?.id ?? 'new'}`}
        lease={lease}
        profile={profile}
        tenantName={data.name}
        busy={busy}
        onSubmit={onSubmit}
      />
    </View>
  );
}
