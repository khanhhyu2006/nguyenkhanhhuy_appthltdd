// Trang chủ: thông tin phòng, lối tắt, thông báo mới nhất và các món đồ thanh lý nổi bật.
import {
  ArrowRight,
  BadgeCheck,
  BookOpen,
  CreditCard,
  CalendarDays,
  Home,
  Megaphone,
  ShoppingBag,
  Tag,
  WalletCards,
  Wrench,
} from 'lucide-react-native';
import { Image, ImageBackground, Pressable, ScrollView, Text, View } from 'react-native';
import { resolveAssetUrl } from '../../../api/http-client';
import { itemConditionLabels } from '../config';
import s from '../styles';
import { colors } from '../theme';
import { money, status } from '../utils';
import Action from './Action';

const heroHomeImage = require('../../../../assets/images/hero-home.jpg');
const passPlaceholderImage = require('../../../../assets/images/pass-placeholder.jpg');

export default function HomeSection({
  data,
  activeLeases,
  latest,
  open,
  onStartPassPost,
  onPayInvoice,
}) {
  const primaryLease = activeLeases[0];
  const passItems = (data?.community_posts ?? [])
    .filter((post) => post.kind === 'market' && post.status === 'active')
    .slice(0, 4);
  const unpaidCount = (data?.alerts ?? []).length;
  const featuredAnnouncement = (data?.announcements ?? [])[0] ?? null;

  return (
    <>
      <ImageBackground
        source={heroHomeImage}
        resizeMode="cover"
        style={s.heroImageBg}
        imageStyle={s.heroImageInner}
      >
        <View style={s.heroScrim}>
          <View style={s.heroTopRow}>
            <View style={s.heroPill}>
              <Home size={14} color={colors.white} />
              <Text style={s.heroPillText}>
                {primaryLease ? `${primaryLease.building} · Phòng ${primaryLease.code}` : 'Cư dân Nhà Trọ'}
              </Text>
            </View>
            {unpaidCount > 0 ? (
              <View style={[s.heroPill, { backgroundColor: 'rgba(217, 119, 6, 0.42)', borderColor: 'rgba(253, 230, 138, 0.5)' }]}>
                <Text style={s.heroPillText}>{unpaidCount} phiếu cần chú ý</Text>
              </View>
            ) : null}
          </View>
          <Text style={s.heroTitle}>Xin chào, {data.name}</Text>
          <Text style={s.heroText}>Cập nhật nhanh hóa đơn, góc thanh lý đồ và thông báo từ dãy trọ của bạn.</Text>

          <View style={s.heroStatsRow}>
            <Pressable
              accessibilityRole="button"
              accessibilityLabel="Xem hóa đơn mới nhất"
              onPress={() => open('/tai-chinh')}
              style={({ pressed }) => [s.heroStatBox, pressed && { opacity: 0.85 }]}
            >
              <Text style={s.heroStatLabel}>Kỳ gần nhất</Text>
              <Text style={s.heroStatValue} numberOfLines={1}>
                {latest ? money(latest.total) : 'Chưa có'}
              </Text>
              <Text style={s.heroStatLabel} numberOfLines={1}>
                {latest ? status(latest, data.today) : 'Đang cập nhật'}
              </Text>
            </Pressable>

            <Pressable
              accessibilityRole="button"
              accessibilityLabel="Xem góc thanh lý đồ"
              onPress={() => open('/cong-dong')}
              style={({ pressed }) => [s.heroStatBox, pressed && { opacity: 0.85 }]}
            >
              <Text style={s.heroStatLabel}>Góc thanh lý đồ</Text>
              <Text style={s.heroStatValue}>{passItems.length} món</Text>
              <Text style={s.heroStatLabel} numberOfLines={1}>Đang pass trong dãy</Text>
            </Pressable>
          </View>

          {latest && !latest.paid_at && latest.payment_status !== 'pending_confirmation' ? (
            <Action
              label={`Thanh toán kỳ ${latest.period.slice(0, 7)} · ${money(latest.total)}`}
              variant="amber"
              icon={CreditCard}
              onPress={() => onPayInvoice?.(latest)}
              style={{ marginTop: 4 }}
            />
          ) : null}
        </View>
      </ImageBackground>

      {/* Thao tác nhanh */}
      <View style={s.quickGrid}>
        <Pressable
          accessibilityRole="button"
          accessibilityLabel="Đăng tin thanh lý đồ ngay"
          onPress={onStartPassPost}
          style={({ pressed }) => [
            s.quickTile,
            { backgroundColor: colors.amberSoft, borderColor: colors.amberBorder },
            pressed && { opacity: 0.82 },
          ]}
        >
          <View style={[s.quickIconWrap, { backgroundColor: colors.white }]}>
            <ShoppingBag size={20} color={colors.amber} />
          </View>
          <Text style={[s.heading, { color: colors.amberDark }]}>Đồ thanh lý mới</Text>
          <Text style={[s.caption, { color: colors.amberDark }]}>Đăng ảnh đồ cần thanh lý</Text>
        </Pressable>

        <Pressable
          accessibilityRole="button"
          accessibilityLabel="Xem tài chính và hóa đơn"
          onPress={() => open('/tai-chinh')}
          style={({ pressed }) => [
            s.quickTile,
            { backgroundColor: colors.emeraldSoft, borderColor: colors.emeraldBorder },
            pressed && { opacity: 0.82 },
          ]}
        >
          <View style={[s.quickIconWrap, { backgroundColor: colors.white }]}>
            <WalletCards size={20} color={colors.emerald} />
          </View>
          <Text style={[s.heading, { color: colors.emeraldDark }]}>Tài chính</Text>
          <Text style={[s.caption, { color: colors.emeraldDark }]}>Hóa đơn & chia tiền phòng</Text>
        </Pressable>

        <Pressable
          accessibilityRole="button"
          accessibilityLabel="Báo hỏng sửa chữa"
          onPress={() => open('/bao-tri')}
          style={({ pressed }) => [
            s.quickTile,
            { backgroundColor: colors.roseSoft, borderColor: colors.roseBorder },
            pressed && { opacity: 0.82 },
          ]}
        >
          <View style={[s.quickIconWrap, { backgroundColor: colors.white }]}>
            <Wrench size={20} color={colors.rose} />
          </View>
          <Text style={[s.heading, { color: colors.roseDark }]}>Báo hỏng</Text>
          <Text style={[s.caption, { color: colors.roseDark }]}>Gửi sự cố & theo dõi thợ</Text>
        </Pressable>

        <Pressable
          accessibilityRole="button"
          accessibilityLabel="Mở sổ tay phòng và hợp đồng"
          onPress={() => open('/ca-nhan')}
          style={({ pressed }) => [
            s.quickTile,
            { backgroundColor: colors.violetSoft, borderColor: colors.violetBorder },
            pressed && { opacity: 0.82 },
          ]}
        >
          <View style={[s.quickIconWrap, { backgroundColor: colors.white }]}>
            <BookOpen size={20} color={colors.violet} />
          </View>
          <Text style={[s.heading, { color: colors.violetDark }]}>Sổ tay phòng</Text>
          <Text style={[s.caption, { color: colors.violetDark }]}>Wi-Fi, PCCC & hợp đồng</Text>
        </Pressable>

        <Pressable
          accessibilityRole="button"
          accessibilityLabel="Đăng ký tạm trú"
          onPress={() => open('/tam-tru')}
          style={({ pressed }) => [
            s.quickTile,
            { backgroundColor: colors.blueSoft, borderColor: colors.blueBorder },
            pressed && { opacity: 0.82 },
          ]}
        >
          <View style={[s.quickIconWrap, { backgroundColor: colors.white }]}>
            <BadgeCheck size={20} color={colors.blue} />
          </View>
          <Text style={[s.heading, { color: colors.blue }]}>Đăng ký tạm trú</Text>
          <Text style={[s.caption, { color: colors.blue }]}>Khai thông tin cư trú</Text>
        </Pressable>

        <Pressable
          accessibilityRole="button"
          accessibilityLabel="Mở kế hoạch hợp đồng"
          onPress={() => open('/yeu-cau-hop-dong')}
          style={({ pressed }) => [
            s.quickTile,
            { backgroundColor: colors.amberSoft, borderColor: colors.amberBorder },
            pressed && { opacity: 0.82 },
          ]}
        >
          <View style={[s.quickIconWrap, { backgroundColor: colors.white }]}>
            <CalendarDays size={20} color={colors.amberDark} />
          </View>
          <Text style={[s.heading, { color: colors.amberDark }]}>Kế hoạch hợp đồng</Text>
          <Text style={[s.caption, { color: colors.amberDark }]}>Xin gia hạn hoặc báo trả phòng</Text>
        </Pressable>
      </View>

      {/* Danh sách món đồ thanh lý nổi bật */}
      {passItems.length ? (
        <View style={{ gap: 10 }}>
          <View style={s.sectionHeading}>
            <Text style={s.sectionTitle}>Đang pass trong dãy</Text>
            <Pressable
              accessibilityRole="button"
              accessibilityLabel="Xem tất cả tin thanh lý đồ"
              onPress={() => open('/cong-dong')}
              style={s.inlineHeading}
            >
              <Text style={[s.caption, { color: colors.primary }]}>Xem tất cả</Text>
              <ArrowRight size={15} color={colors.primary} />
            </Pressable>
          </View>

          <ScrollView horizontal showsHorizontalScrollIndicator={false} contentContainerStyle={{ gap: 12, paddingVertical: 2 }}>
            {passItems.map((item) => {
              const firstImage = item.images?.[0];
              const thumbUri = firstImage ? resolveAssetUrl(firstImage.url || firstImage.uri) : '';
              return (
                <Pressable
                  key={`pass-preview-${item.id}`}
                  accessibilityRole="button"
                  accessibilityLabel={`Xem món pass ${item.title}`}
                  onPress={() => open('/cong-dong')}
                  style={({ pressed }) => [
                    s.card,
                    { width: 224, padding: 12, gap: 8 },
                    pressed && { opacity: 0.86 },
                  ]}
                >
                  <View style={{ position: 'relative' }}>
                    <Image
                      source={thumbUri ? { uri: thumbUri } : passPlaceholderImage}
                      resizeMode="cover"
                      style={{ width: '100%', height: 128, borderRadius: 12, backgroundColor: colors.surfaceMuted }}
                    />
                    {item.price !== null && item.price !== undefined ? (
                      <View
                        style={{
                          position: 'absolute',
                          bottom: 8,
                          left: 8,
                          backgroundColor: Number(item.price) === 0 ? 'rgba(21, 128, 61, 0.92)' : 'rgba(15, 23, 42, 0.84)',
                          paddingHorizontal: 8,
                          paddingVertical: 4,
                          borderRadius: 999,
                        }}
                      >
                        <Text style={{ color: colors.white, fontSize: 11.5, fontWeight: '800' }}>
                          {Number(item.price) === 0 ? 'Miễn phí' : money(item.price)}
                        </Text>
                      </View>
                    ) : null}
                  </View>
                  <Text numberOfLines={1} style={s.heading}>{item.title}</Text>
                  <View style={s.line}>
                    <View style={[s.inlineHeading, { gap: 4 }]}>
                      <Tag size={13} color={Number(item.price) === 0 ? colors.success : colors.amberDark} />
                      <Text style={{ fontSize: 13.5, fontWeight: '800', color: Number(item.price) === 0 ? colors.success : colors.amberDark }}>
                        {item.price !== null && item.price !== undefined
                          ? Number(item.price) === 0
                            ? 'Miễn phí'
                            : money(item.price)
                          : 'Thương lượng'}
                      </Text>
                    </View>
                    {item.item_condition && itemConditionLabels[item.item_condition] ? (
                      <Text style={s.caption}>{itemConditionLabels[item.item_condition]}</Text>
                    ) : null}
                  </View>
                </Pressable>
              );
            })}
          </ScrollView>
        </View>
      ) : null}

      {featuredAnnouncement ? (
        <Pressable
          accessibilityRole="button"
          accessibilityLabel={`Xem thông báo: ${featuredAnnouncement.title}`}
          onPress={() => open('/thong-bao')}
          style={({ pressed }) => [
            s.card,
            { borderLeftWidth: 4, borderLeftColor: colors.rose },
            pressed && { opacity: 0.86 },
          ]}
        >
          <View style={s.line}>
            <View style={s.inlineHeading}>
              <Megaphone size={17} color={colors.rose} />
              <Text style={[s.caption, { color: colors.rose }]}>
                {featuredAnnouncement.building ? `Thông báo ${featuredAnnouncement.building}` : 'Thông báo từ chủ trọ'}
              </Text>
            </View>
            <Text style={[s.caption, { color: colors.primary }]}>Xem tất cả →</Text>
          </View>
          <Text style={s.heading} numberOfLines={1}>{featuredAnnouncement.title}</Text>
          <Text style={s.muted} numberOfLines={2}>{featuredAnnouncement.body}</Text>
        </Pressable>
      ) : null}
    </>
  );
}
