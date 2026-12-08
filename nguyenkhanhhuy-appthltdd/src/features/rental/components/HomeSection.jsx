// Home dashboard: room overview, quick shortcuts, featured Pass đồ items, and recent community activity.
import {
  ArrowRight,
  BookOpen,
  CreditCard,
  Home,
  PackageCheck,
  ShoppingBag,
  Tag,
  UsersRound,
  WalletCards,
  Wrench,
} from 'lucide-react-native';
import { Image, Pressable, ScrollView, Text, View } from 'react-native';
import { resolveAssetUrl } from '../../../api/http-client';
import { itemConditionLabels } from '../config';
import s from '../styles';
import { colors } from '../theme';
import { date, money, status } from '../utils';
import Action from './Action';

export default function HomeSection({
  data,
  activeLeases,
  latest,
  communityUpdates,
  open,
  onStartPassPost,
  onPayInvoice,
}) {
  const primaryLease = activeLeases[0];
  const passItems = (data?.community_posts ?? [])
    .filter((post) => post.kind === 'market' && post.status === 'active')
    .slice(0, 5);
  const unpaidCount = (data?.alerts ?? []).length;

  return (
    <>
      <View style={[s.hero, s.homeHero]}>
        <View style={s.heroTopRow}>
          <View style={s.heroPill}>
            <Home size={14} color={colors.white} />
            <Text style={s.heroPillText}>
              {primaryLease ? `${primaryLease.building} · Phòng ${primaryLease.code}` : 'Cư dân Nhà Trọ'}
            </Text>
          </View>
          {unpaidCount > 0 ? (
            <View style={[s.heroPill, { backgroundColor: 'rgba(251, 191, 36, 0.25)' }]}>
              <Text style={s.heroPillText}>{unpaidCount} phiếu cần chú ý</Text>
            </View>
          ) : null}
        </View>
        <Text style={s.heroTitle}>Xin chào, {data.name}</Text>
        <Text style={s.heroText}>Cập nhật nhanh hóa đơn, góc pass đồ và thông báo từ dãy trọ của bạn.</Text>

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
            accessibilityLabel="Xem góc pass đồ"
            onPress={() => open('/cong-dong')}
            style={({ pressed }) => [s.heroStatBox, pressed && { opacity: 0.85 }]}
          >
            <Text style={s.heroStatLabel}>Góc Pass đồ</Text>
            <Text style={s.heroStatValue}>{passItems.length} món</Text>
            <Text style={s.heroStatLabel} numberOfLines={1}>Đang pass trong dãy</Text>
          </Pressable>
        </View>

        {latest && !latest.paid_at ? (
          <Action
            label={`Thanh toán kỳ ${latest.period.slice(0, 7)} · ${money(latest.total)}`}
            variant="amber"
            icon={CreditCard}
            onPress={() => onPayInvoice?.(latest)}
            style={{ marginTop: 4 }}
          />
        ) : null}
      </View>

      {/* Quick Actions */}
      <View style={s.quickGrid}>
        <Pressable
          accessibilityRole="button"
          accessibilityLabel="Đăng pass đồ ngay"
          onPress={onStartPassPost}
          style={({ pressed }) => [s.quickTile, pressed && { opacity: 0.82 }]}
        >
          <View style={[s.quickIconWrap, { backgroundColor: colors.amberSoft }]}>
            <ShoppingBag size={20} color={colors.amber} />
          </View>
          <Text style={s.heading}>Pass đồ ngay</Text>
          <Text style={s.caption}>Đăng ảnh đồ cần thanh lý</Text>
        </Pressable>

        <Pressable
          accessibilityRole="button"
          accessibilityLabel="Xem tài chính và hóa đơn"
          onPress={() => open('/tai-chinh')}
          style={({ pressed }) => [s.quickTile, pressed && { opacity: 0.82 }]}
        >
          <View style={[s.quickIconWrap, { backgroundColor: colors.blueSoft }]}>
            <WalletCards size={20} color={colors.blue} />
          </View>
          <Text style={s.heading}>Tài chính</Text>
          <Text style={s.caption}>Hóa đơn & chia tiền phòng</Text>
        </Pressable>

        <Pressable
          accessibilityRole="button"
          accessibilityLabel="Báo hỏng sửa chữa"
          onPress={() => open('/thong-bao')}
          style={({ pressed }) => [s.quickTile, pressed && { opacity: 0.82 }]}
        >
          <View style={[s.quickIconWrap, { backgroundColor: colors.dangerSoft }]}>
            <Wrench size={20} color={colors.danger} />
          </View>
          <Text style={s.heading}>Báo hỏng</Text>
          <Text style={s.caption}>Gửi sự cố & theo dõi thợ</Text>
        </Pressable>

        <Pressable
          accessibilityRole="button"
          accessibilityLabel="Mở sổ tay phòng và hợp đồng"
          onPress={() => open('/ca-nhan')}
          style={({ pressed }) => [s.quickTile, pressed && { opacity: 0.82 }]}
        >
          <View style={[s.quickIconWrap, { backgroundColor: colors.primarySoft }]}>
            <BookOpen size={20} color={colors.primary} />
          </View>
          <Text style={s.heading}>Sổ tay phòng</Text>
          <Text style={s.caption}>Wi-Fi, PCCC & hợp đồng</Text>
        </Pressable>
      </View>

      {/* Featured Pass đồ Strip */}
      {passItems.length ? (
        <View style={{ gap: 10 }}>
          <View style={s.sectionHeading}>
            <Text style={s.sectionTitle}>Đang pass trong dãy</Text>
            <Pressable
              accessibilityRole="button"
              accessibilityLabel="Xem tất cả tin pass đồ"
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
                  {thumbUri ? (
                    <Image
                      source={{ uri: thumbUri }}
                      resizeMode="cover"
                      style={{ width: '100%', height: 122, borderRadius: 12, backgroundColor: colors.surfaceMuted }}
                    />
                  ) : (
                    <View
                      style={{
                        width: '100%',
                        height: 96,
                        borderRadius: 12,
                        backgroundColor: colors.amberSoft,
                        alignItems: 'center',
                        justifyContent: 'center',
                        gap: 4,
                      }}
                    >
                      <ShoppingBag size={24} color={colors.amber} />
                      <Text style={[s.caption, { color: colors.amberDark }]}>Pass đồ dãy trọ</Text>
                    </View>
                  )}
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

      {/* Recent Community Updates */}
      <View style={s.sectionHeading}>
        <Text style={s.sectionTitle}>Hoạt động mới quanh bạn</Text>
        <Action label="Mở cộng đồng" variant="soft" size="sm" onPress={() => open('/cong-dong')} />
      </View>

      {communityUpdates.length ? (
        communityUpdates.map((update) => {
          const isParcel = update.updateType === 'parcel';
          const isMarket = !isParcel && update.kind === 'market';
          const statusLabel = isParcel
            ? update.status === 'open'
              ? 'Đang tìm người nhận'
              : 'Đã có người nhận'
            : update.status === 'pending'
              ? 'Chờ chủ trọ duyệt'
              : update.status === 'rejected'
                ? 'Cần chỉnh sửa'
                : isMarket
                  ? 'Pass đồ mới'
                  : 'Tin cộng đồng';
          const title = isParcel ? 'Nhờ nhận hộ đồ' : update.title;
          const preview = isParcel ? update.description : update.body;
          const thumbUri = !isParcel && update.images?.[0]
            ? resolveAssetUrl(update.images[0].url || update.images[0].uri)
            : '';

          return (
            <Pressable
              key={`${update.updateType}-${update.id}`}
              accessibilityRole="button"
              accessibilityLabel={`Mở cộng đồng: ${title}`}
              onPress={() => open('/cong-dong')}
              style={({ pressed }) => [
                s.card,
                isParcel ? s.parcelCard : isMarket ? s.passCard : null,
                pressed && { opacity: 0.85 },
              ]}
            >
              <View style={s.line}>
                <View style={s.inlineHeading}>
                  {isParcel ? (
                    <PackageCheck color={colors.teal} size={18} />
                  ) : isMarket ? (
                    <ShoppingBag color={colors.amber} size={18} />
                  ) : (
                    <UsersRound color={colors.indigo} size={18} />
                  )}
                  <Text style={[s.caption, { color: isParcel ? colors.tealDark : isMarket ? colors.amberDark : colors.indigo }]}>
                    {statusLabel}
                  </Text>
                </View>
                <Text style={s.caption}>{date(update.created_at)}</Text>
              </View>

              <View style={{ flexDirection: 'row', gap: 12, alignItems: 'center' }}>
                <View style={{ flex: 1, gap: 4 }}>
                  <Text style={s.heading} numberOfLines={1}>{title}</Text>
                  <Text numberOfLines={2} style={s.muted}>{preview}</Text>
                </View>
                {thumbUri ? (
                  <Image
                    source={{ uri: thumbUri }}
                    resizeMode="cover"
                    style={{ width: 64, height: 64, borderRadius: 12, backgroundColor: colors.surfaceMuted }}
                  />
                ) : null}
              </View>
            </Pressable>
          );
        })
      ) : (
        <View style={s.emptyBox}>
          <View style={s.emptyIconWrap}>
            <UsersRound size={24} color={colors.primary} />
          </View>
          <Text style={s.heading}>Chưa có tin mới trong dãy</Text>
          <Text style={[s.muted, { textAlign: 'center' }]}>
            Bài pass đồ, gom đơn và lời nhờ nhận hộ từ cư dân cùng dãy sẽ hiển thị tại đây.
          </Text>
          <Action label="Khám phá cộng đồng" size="sm" onPress={() => open('/cong-dong')} />
        </View>
      )}
    </>
  );
}
