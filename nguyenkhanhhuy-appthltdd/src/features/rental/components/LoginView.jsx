// Tenant portal sign-in screen with clear accessibility labels and password visibility toggle.
import { Building2, Eye, EyeOff, Lock, Mail, ShieldCheck } from 'lucide-react-native';
import { useState } from 'react';
import { ImageBackground, Pressable, Text, TextInput, View } from 'react-native';
import s from '../styles';
import { colors } from '../theme';
import Action from './Action';

const heroHomeImage = require('../../../../assets/images/hero-home.jpg');

export default function LoginView({ email, setEmail, password, setPassword, busy, onLogin }) {
  const [showPassword, setShowPassword] = useState(false);

  return (
    <View style={{ gap: 16 }}>
      <ImageBackground
        source={heroHomeImage}
        resizeMode="cover"
        style={s.heroImageBg}
        imageStyle={s.heroImageInner}
      >
        <View style={s.heroScrim}>
          <View style={s.heroTopRow}>
            <View style={s.heroPill}>
              <Building2 size={14} color={colors.white} />
              <Text style={s.heroPillText}>Cổng cư dân Nhà Trọ</Text>
            </View>
          </View>
          <Text style={s.heroTitle}>Quản lý phòng trọ gọn gàng ngay trên điện thoại</Text>
          <Text style={s.heroText}>
            Theo dõi hóa đơn điện nước, báo hỏng nhanh, trao đổi hợp đồng và pass đồ cùng cư dân trong dãy.
          </Text>
        </View>
      </ImageBackground>

      <View style={s.card}>
        <View style={{ gap: 4 }}>
          <Text style={s.sectionTitle}>Đăng nhập tài khoản người thuê</Text>
          <Text style={s.muted}>Tài khoản do chủ trọ cấp khi bạn đăng ký thuê phòng hoặc đăng ký ở ghép.</Text>
        </View>

        <View style={s.fieldGroup}>
          <Text style={s.fieldLabel}>Email người thuê</Text>
          <View style={s.passwordRow}>
            <View style={{ paddingLeft: 12 }}>
              <Mail size={18} color={colors.inkMuted} />
            </View>
            <TextInput
              style={s.passwordInput}
              accessibilityLabel="Email"
              placeholder="ten@email.com"
              placeholderTextColor={colors.inkMuted}
              keyboardType="email-address"
              autoCapitalize="none"
              autoComplete="email"
              textContentType="emailAddress"
              value={email}
              onChangeText={setEmail}
            />
          </View>
        </View>

        <View style={s.fieldGroup}>
          <Text style={s.fieldLabel}>Mật khẩu</Text>
          <View style={s.passwordRow}>
            <View style={{ paddingLeft: 12 }}>
              <Lock size={18} color={colors.inkMuted} />
            </View>
            <TextInput
              style={s.passwordInput}
              accessibilityLabel="Mật khẩu"
              placeholder="Nhập mật khẩu"
              placeholderTextColor={colors.inkMuted}
              secureTextEntry={!showPassword}
              autoComplete="password"
              textContentType="password"
              value={password}
              onChangeText={setPassword}
              onSubmitEditing={() => {
                if (!busy && email.trim() && password) onLogin();
              }}
            />
            <Pressable
              accessibilityRole="button"
              accessibilityLabel={showPassword ? 'Ẩn mật khẩu' : 'Hiện mật khẩu'}
              onPress={() => setShowPassword((value) => !value)}
              style={s.passwordToggle}
            >
              {showPassword ? <EyeOff size={18} color={colors.inkMuted} /> : <Eye size={18} color={colors.inkMuted} />}
            </Pressable>
          </View>
        </View>

        <Action
          label={busy ? 'Đang đăng nhập...' : 'Đăng nhập'}
          disabled={busy || !email.trim() || !password}
          onPress={onLogin}
        />

        <View style={[s.cardMuted, { flexDirection: 'row', alignItems: 'center', gap: 10 }]}>
          <ShieldCheck size={18} color={colors.primary} />
          <Text style={[s.caption, { flex: 1, lineHeight: 17 }]}>
            Phiên đăng nhập được bảo vệ bằng token bảo mật và chỉ hiển thị dữ liệu thuộc dãy trọ của bạn.
          </Text>
        </View>
      </View>
    </View>
  );
}
