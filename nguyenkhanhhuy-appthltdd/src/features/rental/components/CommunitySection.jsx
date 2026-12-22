// Community screen: Pass đồ marketplace with product images, group-buy, roommate, sublease, and Parcel Buddy.
import * as ImagePicker from 'expo-image-picker';
import {
  Camera,
  CheckCircle2,
  ChevronDown,
  ChevronUp,
  Image as ImageIcon,
  ImagePlus,
  MessageSquare,
  PackageCheck,
  Search,
  Send,
  ShoppingBag,
  Sparkles,
  Tag,
  UsersRound,
  X,
} from 'lucide-react-native';
import { useMemo, useState } from 'react';
import { Image, ImageBackground, Platform, Pressable, ScrollView, Text, TextInput, View } from 'react-native';
import { resolveAssetUrl } from '../../../api/http-client';
import {
  communityKindMap,
  communityKinds,
  itemConditionLabels,
  itemConditions,
  MAX_POST_IMAGES,
} from '../config';
import s from '../styles';
import { colors } from '../theme';
import { date, money } from '../utils';
import Action from './Action';
import ImageLightbox from './ImageLightbox';

const heroCommunityImage = require('../../../../assets/images/hero-community.jpg');
const passPlaceholderImage = require('../../../../assets/images/pass-placeholder.jpg');

const FILTER_OPTIONS = [
  { key: 'all', label: 'Tất cả' },
  { key: 'market', label: 'Pass đồ' },
  { key: 'group_buy', label: 'Gom đơn' },
  { key: 'roommate', label: 'Ở ghép' },
  { key: 'sublease', label: 'Sang nhượng' },
  { key: 'parcels', label: 'Nhận hộ đồ' },
];

export default function CommunitySection({
  data,
  activeLeases,
  communityLease,
  setCommunityLeaseId,
  busy,
  composerOpen,
  setComposerOpen,
  parcelComposerOpen,
  setParcelComposerOpen,
  communityKind,
  setCommunityKind,
  communityTitle,
  setCommunityTitle,
  communityBody,
  setCommunityBody,
  communityPrice,
  setCommunityPrice,
  communityCondition,
  setCommunityCondition,
  communityImages,
  setCommunityImages,
  parcelDescription,
  setParcelDescription,
  onCreatePost,
  onJoinPost,
  onClosePost,
  onCommentPost,
  onCreateParcel,
  onClaimParcel,
  onCompleteParcel,
  onCancelParcel,
  onError,
}) {
  const [activeFilter, setActiveFilter] = useState('all');
  const [searchQuery, setSearchQuery] = useState('');
  const [lightbox, setLightbox] = useState({ visible: false, images: [], index: 0, title: '' });
  const [openComments, setOpenComments] = useState({});
  const [commentDrafts, setCommentDrafts] = useState({});

  function toggleComments(postId) {
    setOpenComments((prev) => ({ ...prev, [postId]: !prev[postId] }));
  }

  async function submitComment(post) {
    const text = (commentDrafts[post.id] || '').trim();
    if (text.length < 2) {
      onError?.('Vui lòng nhập bình luận ít nhất 2 ký tự.');
      return;
    }
    const ok = await onCommentPost?.(post, text);
    if (ok) {
      setCommentDrafts((prev) => ({ ...prev, [post.id]: '' }));
      setOpenComments((prev) => ({ ...prev, [post.id]: true }));
    }
  }

  const posts = useMemo(() => data?.community_posts ?? [], [data?.community_posts]);
  const parcels = useMemo(() => data?.parcel_requests ?? [], [data?.parcel_requests]);
  const marketCount = useMemo(
    () => posts.filter((post) => post.kind === 'market' && post.status === 'active').length,
    [posts],
  );

  const normalizedQuery = searchQuery.trim().toLowerCase();
  const filteredPosts = useMemo(() => {
    if (activeFilter === 'parcels') return [];
    return posts.filter((post) => {
      if (activeFilter !== 'all' && post.kind !== activeFilter) return false;
      if (!normalizedQuery) return true;
      return (
        (post.title || '').toLowerCase().includes(normalizedQuery) ||
        (post.body || '').toLowerCase().includes(normalizedQuery)
      );
    });
  }, [posts, activeFilter, normalizedQuery]);

  const filteredParcels = useMemo(() => {
    if (activeFilter !== 'all' && activeFilter !== 'parcels') return [];
    if (!normalizedQuery) return parcels;
    return parcels.filter((parcel) => (parcel.description || '').toLowerCase().includes(normalizedQuery));
  }, [parcels, activeFilter, normalizedQuery]);

  const isPassPost = communityKind === 'market';
  const isModerated = communityKind === 'roommate' || communityKind === 'sublease';
  const remainingSlots = Math.max(0, MAX_POST_IMAGES - communityImages.length);

  async function pickFromLibrary() {
    if (remainingSlots <= 0) {
      onError?.(`Bạn chỉ có thể đính kèm tối đa ${MAX_POST_IMAGES} hình ảnh sản phẩm.`);
      return;
    }
    try {
      if (Platform.OS !== 'web') {
        const permission = await ImagePicker.requestMediaLibraryPermissionsAsync();
        if (!permission.granted) {
          onError?.('Vui lòng cấp quyền truy cập thư viện ảnh để chọn hình sản phẩm.');
          return;
        }
      }
      const result = await ImagePicker.launchImageLibraryAsync({
        mediaTypes: ['images'],
        allowsMultipleSelection: true,
        selectionLimit: remainingSlots,
        quality: 0.75,
      });
      if (result.canceled || !result.assets?.length) return;
      const incoming = result.assets.slice(0, remainingSlots).map((asset) => ({
        uri: asset.uri,
        fileName: asset.fileName || null,
        mimeType: asset.mimeType || 'image/jpeg',
        file: asset.file || null,
      }));
      setCommunityImages((current) => [...current, ...incoming].slice(0, MAX_POST_IMAGES));
    } catch {
      onError?.('Không thể mở thư viện ảnh trên thiết bị này.');
    }
  }

  async function takeProductPhoto() {
    if (remainingSlots <= 0) {
      onError?.(`Bạn chỉ có thể đính kèm tối đa ${MAX_POST_IMAGES} hình ảnh sản phẩm.`);
      return;
    }
    try {
      const permission = await ImagePicker.requestCameraPermissionsAsync();
      if (!permission.granted) {
        onError?.('Vui lòng cấp quyền máy ảnh để chụp hình sản phẩm.');
        return;
      }
      const result = await ImagePicker.launchCameraAsync({
        mediaTypes: ['images'],
        quality: 0.75,
      });
      if (result.canceled || !result.assets?.length) return;
      const asset = result.assets[0];
      setCommunityImages((current) => [
        ...current,
        {
          uri: asset.uri,
          fileName: asset.fileName || `camera-${Date.now()}.jpg`,
          mimeType: asset.mimeType || 'image/jpeg',
          file: asset.file || null,
        },
      ].slice(0, MAX_POST_IMAGES));
    } catch {
      onError?.('Không thể mở máy ảnh trên thiết bị này.');
    }
  }

  function removePickedImage(indexToRemove) {
    setCommunityImages((current) => current.filter((_, idx) => idx !== indexToRemove));
  }

  function openPassComposer() {
    setCommunityKind('market');
    setParcelComposerOpen(false);
    setComposerOpen(true);
  }

  function openLightbox(images, index, title) {
    setLightbox({ visible: true, images, index, title });
  }

  const parsedPrice = communityPrice ? Number(communityPrice) : null;

  return (
    <>
      <ImageBackground
        source={heroCommunityImage}
        resizeMode="cover"
        style={s.heroImageBg}
        imageStyle={s.heroImageInner}
      >
        <View style={s.heroScrimCommunity}>
          <View style={s.heroTopRow}>
            <View style={s.heroPill}>
              <UsersRound size={14} color={colors.white} />
              <Text style={s.heroPillText}>
                {communityLease ? `${communityLease.building} · ${communityLease.code}` : 'Cộng đồng dãy trọ'}
              </Text>
            </View>
            <View style={s.heroPill}>
              <ShoppingBag size={14} color={colors.white} />
              <Text style={s.heroPillText}>{marketCount} món đang pass</Text>
            </View>
          </View>
          <Text style={s.heroTitle}>Pass đồ & kết nối cư dân cùng dãy</Text>
          <Text style={s.heroText}>
            Chia sẻ món đồ không còn dùng, gom đơn tiện lợi và nhờ hàng xóm nhận hộ. Không đăng số điện thoại hay thông tin thanh toán công khai.
          </Text>
          {communityLease ? (
            <View style={[s.grid, { marginTop: 4 }]}>
              <Action
                label="Đăng pass đồ"
                variant="amber"
                icon={ShoppingBag}
                onPress={openPassComposer}
                style={{ flex: 1 }}
              />
              <Action
                label="Nhờ nhận hộ"
                variant="soft"
                icon={PackageCheck}
                onPress={() => {
                  setComposerOpen(false);
                  setParcelComposerOpen((open) => !open);
                }}
                style={{ flex: 1 }}
              />
            </View>
          ) : null}
        </View>
      </ImageBackground>

      {!activeLeases.length ? (
        <View style={s.notice}>
          <Text style={s.heading}>Chưa có dãy trọ hoạt động</Text>
          <Text style={s.muted}>Bạn cần hợp đồng đang hiệu lực để xem và đăng tin pass đồ trong cộng đồng.</Text>
        </View>
      ) : null}

      {activeLeases.length > 1 ? (
        <View style={s.card}>
          <Text style={s.fieldLabel}>Chọn dãy trọ đang tham gia</Text>
          <View style={s.grid}>
            {activeLeases.map((lease) => {
              const selected = communityLease?.id === lease.id;
              return (
                <Pressable
                  key={lease.id}
                  accessibilityRole="button"
                  accessibilityState={{ selected }}
                  onPress={() => setCommunityLeaseId(lease.id)}
                  style={[s.chip, selected && s.chipActive]}
                >
                  <Text style={[s.chipText, selected && s.chipTextActive]}>
                    {lease.building} · {lease.code}
                  </Text>
                </Pressable>
              );
            })}
          </View>
        </View>
      ) : null}

      {communityLease ? (
        <>
          {/* Collapsible Post / Pass đồ Composer */}
          <View style={[s.card, isPassPost && s.passCard]}>
            <Pressable
              accessibilityRole="button"
              accessibilityState={{ expanded: composerOpen }}
              onPress={() => setComposerOpen((open) => !open)}
              style={s.line}
            >
              <View style={s.inlineHeading}>
                <View style={[s.quickIconWrap, { backgroundColor: isPassPost ? colors.amberSoft : colors.primarySoft }]}>
                  {isPassPost ? <Tag size={19} color={colors.amber} /> : <Sparkles size={19} color={colors.primary} />}
                </View>
                <View>
                  <Text style={s.heading}>{isPassPost ? 'Đăng tin Pass đồ' : 'Chia sẻ với dãy trọ'}</Text>
                  <Text style={s.caption}>Thêm ảnh sản phẩm thực tế để cư dân dễ chọn mua</Text>
                </View>
              </View>
              {composerOpen ? <ChevronUp size={20} color={colors.inkMuted} /> : <ChevronDown size={20} color={colors.inkMuted} />}
            </Pressable>

            {composerOpen ? (
              <>
                <View style={s.divider} />
                <View style={s.fieldGroup}>
                  <Text style={s.fieldLabel}>Loại bài đăng</Text>
                  <View style={s.grid}>
                    {communityKinds.map((item) => {
                      const active = communityKind === item.key;
                      return (
                        <Pressable
                          key={item.key}
                          accessibilityRole="button"
                          accessibilityState={{ selected: active }}
                          onPress={() => setCommunityKind(item.key)}
                          style={[
                            s.chip,
                            active && (item.key === 'market' ? s.chipAmberActive : s.chipActive),
                          ]}
                        >
                          <Text style={[s.chipText, active && s.chipTextActive]}>{item.label}</Text>
                        </Pressable>
                      );
                    })}
                  </View>
                </View>

                <View style={s.fieldGroup}>
                  <Text style={s.fieldLabel}>{isPassPost ? 'Tên sản phẩm muốn pass *' : 'Tiêu đề bài đăng *'}</Text>
                  <TextInput
                    style={s.input}
                    accessibilityLabel={isPassPost ? 'Tên sản phẩm muốn pass' : 'Tiêu đề tin cộng đồng'}
                    placeholder={isPassPost ? 'Ví dụ: Quạt đứng Senko, bàn học gỗ gấp gọn...' : 'Nhập tiêu đề ngắn gọn, rõ ràng'}
                    placeholderTextColor={colors.inkMuted}
                    maxLength={150}
                    value={communityTitle}
                    onChangeText={setCommunityTitle}
                  />
                </View>

                {isPassPost ? (
                  <View style={s.fieldGroup}>
                    <Text style={s.fieldLabel}>Tình trạng sản phẩm</Text>
                    <View style={s.grid}>
                      {itemConditions.map((cond) => {
                        const selected = communityCondition === cond.key;
                        return (
                          <Pressable
                            key={cond.key}
                            accessibilityRole="button"
                            accessibilityState={{ selected }}
                            onPress={() => {
                              setCommunityCondition(cond.key);
                              if (cond.key === 'free') setCommunityPrice('0');
                              else if (communityPrice === '0') setCommunityPrice('');
                            }}
                            style={[s.chip, selected && s.chipAmberActive]}
                          >
                            <Text style={[s.chipText, selected && s.chipTextActive]}>{cond.label}</Text>
                          </Pressable>
                        );
                      })}
                    </View>
                  </View>
                ) : null}

                {isPassPost || communityKind === 'group_buy' ? (
                  <View style={s.fieldGroup}>
                    <View style={s.line}>
                      <Text style={s.fieldLabel}>{isPassPost ? 'Giá pass (₫)' : 'Giá tham khảo (₫)'}</Text>
                      {parsedPrice !== null ? (
                        <Text style={[s.caption, { color: parsedPrice === 0 ? colors.success : colors.amberDark }]}>
                          {parsedPrice === 0 ? 'Miễn phí' : money(parsedPrice)}
                        </Text>
                      ) : null}
                    </View>
                    <TextInput
                      style={s.input}
                      accessibilityLabel="Giá tham khảo"
                      placeholder={isPassPost ? 'Nhập 0 nếu tặng miễn phí (ví dụ: 250000)' : 'Giá tham khảo (không bắt buộc)'}
                      placeholderTextColor={colors.inkMuted}
                      keyboardType="number-pad"
                      maxLength={10}
                      value={communityPrice}
                      onChangeText={(value) => {
                        const digits = value.replace(/\D/g, '');
                        setCommunityPrice(digits);
                        if (isPassPost && digits === '0') setCommunityCondition('free');
                      }}
                    />
                  </View>
                ) : null}

                <View style={s.fieldGroup}>
                  <Text style={s.fieldLabel}>{isPassPost ? 'Mô tả sản phẩm *' : 'Nội dung chi tiết *'}</Text>
                  <TextInput
                    style={[s.input, s.multiline]}
                    accessibilityLabel="Nội dung tin cộng đồng"
                    placeholder={
                      isPassPost
                        ? 'Ghi rõ thời gian sử dụng, kích thước, tình trạng thực tế và khung giờ có thể xem đồ tại dãy...'
                        : 'Mô tả rõ ràng, lịch sự; không đăng số điện thoại hoặc thông tin riêng tư'
                    }
                    placeholderTextColor={colors.inkMuted}
                    multiline
                    maxLength={3000}
                    value={communityBody}
                    onChangeText={setCommunityBody}
                  />
                </View>

                {/* Product Photo Picker */}
                <View style={s.imagePickerBox}>
                  <View style={s.line}>
                    <View style={s.inlineHeading}>
                      <ImageIcon size={18} color={colors.amberDark} />
                      <Text style={[s.fieldLabel, { color: colors.amberDark }]}>
                        {isPassPost ? 'Hình ảnh sản phẩm' : 'Hình ảnh minh họa (tuỳ chọn)'}
                      </Text>
                    </View>
                    <Text style={[s.caption, { color: colors.amberDark }]}>
                      {communityImages.length}/{MAX_POST_IMAGES} ảnh
                    </Text>
                  </View>
                  <Text style={s.muted}>
                    Thêm ảnh chụp thật giúp cư dân cùng dãy yên tâm hơn (JPG, PNG, WEBP · tối đa 5MB/ảnh).
                  </Text>

                  <View style={s.grid}>
                    <Action
                      label={communityImages.length ? 'Thêm ảnh' : 'Chọn ảnh từ máy'}
                      variant="amberSoft"
                      size="sm"
                      icon={ImagePlus}
                      disabled={busy || remainingSlots <= 0}
                      onPress={pickFromLibrary}
                      style={{ flex: 1 }}
                    />
                    {Platform.OS !== 'web' ? (
                      <Action
                        label="Chụp ảnh"
                        variant="outline"
                        size="sm"
                        icon={Camera}
                        disabled={busy || remainingSlots <= 0}
                        onPress={takeProductPhoto}
                        style={{ flex: 1 }}
                      />
                    ) : null}
                  </View>

                  {communityImages.length ? (
                    <ScrollView horizontal showsHorizontalScrollIndicator={false} contentContainerStyle={s.imageThumbRow}>
                      {communityImages.map((img, idx) => (
                        <View key={`${img.uri}-${idx}`} style={s.thumbWrap}>
                          <Pressable
                            accessibilityRole="button"
                            accessibilityLabel={`Xem trước ảnh sản phẩm ${idx + 1}`}
                            onPress={() => openLightbox(communityImages, idx, communityTitle || 'Ảnh sản phẩm')}
                            style={{ flex: 1 }}
                          >
                            <Image source={{ uri: img.uri }} resizeMode="cover" style={s.thumbImage} />
                          </Pressable>
                          {idx === 0 ? (
                            <View style={s.thumbCoverBadge}>
                              <Text style={s.thumbCoverText}>Ảnh bìa</Text>
                            </View>
                          ) : null}
                          <Pressable
                            accessibilityRole="button"
                            accessibilityLabel={`Xóa ảnh ${idx + 1}`}
                            onPress={() => removePickedImage(idx)}
                            hitSlop={8}
                            style={s.thumbRemove}
                          >
                            <X size={14} color={colors.white} />
                          </Pressable>
                        </View>
                      ))}
                    </ScrollView>
                  ) : null}
                </View>

                {isModerated ? (
                  <Text style={s.noticeText}>
                    Tin tìm ở ghép / sang nhượng sẽ chờ chủ trọ duyệt trước khi hiển thị cho cư dân khác. Duyệt tin không tự thay đổi hợp đồng.
                  </Text>
                ) : null}

                <Action
                  label={
                    busy
                      ? 'Đang lưu bài đăng...'
                      : isModerated
                        ? 'Gửi chủ trọ duyệt'
                        : isPassPost
                          ? 'Đăng pass đồ ngay'
                          : 'Đăng tin'
                  }
                  variant={isPassPost ? 'amber' : 'primary'}
                  icon={isPassPost ? ShoppingBag : undefined}
                  disabled={busy || !communityTitle.trim() || !communityBody.trim()}
                  onPress={onCreatePost}
                />
              </>
            ) : null}
          </View>

          {/* Collapsible Parcel Buddy Composer */}
          {parcelComposerOpen ? (
            <View style={[s.card, s.parcelCard]}>
              <View style={s.line}>
                <View style={s.inlineHeading}>
                  <PackageCheck color={colors.teal} size={20} />
                  <Text style={s.heading}>Nhờ cư dân nhận hộ đồ</Text>
                </View>
                <Pressable
                  accessibilityRole="button"
                  accessibilityLabel="Đóng biểu mẫu nhờ nhận hộ"
                  onPress={() => setParcelComposerOpen(false)}
                  hitSlop={10}
                >
                  <X size={20} color={colors.inkMuted} />
                </Pressable>
              </View>
              <Text style={s.muted}>
                Gửi lời nhờ hàng xóm cùng dãy. Không dùng cho hàng giá trị cao hoặc cần chia sẻ mã OTP.
              </Text>
              <TextInput
                style={s.input}
                accessibilityLabel="Mô tả gói hàng"
                placeholder="Ví dụ: Gói hàng Shopee nhỏ, đã thanh toán, giao khoảng 15h"
                placeholderTextColor={colors.inkMuted}
                maxLength={240}
                value={parcelDescription}
                onChangeText={setParcelDescription}
              />
              <Action
                label={busy ? 'Đang gửi...' : 'Gửi lời nhờ nhận hộ'}
                icon={PackageCheck}
                disabled={busy || !parcelDescription.trim()}
                onPress={onCreateParcel}
              />
            </View>
          ) : null}

          {/* Search & Category Filter Pills */}
          <View style={{ gap: 10 }}>
            <View style={s.passwordRow}>
              <View style={{ paddingLeft: 12 }}>
                <Search size={18} color={colors.inkMuted} />
              </View>
              <TextInput
                style={s.passwordInput}
                accessibilityLabel="Tìm kiếm tin pass đồ và cộng đồng"
                placeholder="Tìm món đồ pass, gom đơn, nhận hộ..."
                placeholderTextColor={colors.inkMuted}
                value={searchQuery}
                onChangeText={setSearchQuery}
              />
              {searchQuery ? (
                <Pressable
                  accessibilityRole="button"
                  accessibilityLabel="Xóa từ khóa tìm kiếm"
                  onPress={() => setSearchQuery('')}
                  style={s.passwordToggle}
                >
                  <X size={18} color={colors.inkMuted} />
                </Pressable>
              ) : null}
            </View>

            <ScrollView horizontal showsHorizontalScrollIndicator={false} contentContainerStyle={s.chipRow}>
              {FILTER_OPTIONS.map((option) => {
                const selected = activeFilter === option.key;
                const count =
                  option.key === 'market'
                    ? marketCount
                    : option.key === 'parcels'
                      ? parcels.length
                      : null;
                return (
                  <Pressable
                    key={option.key}
                    accessibilityRole="button"
                    accessibilityState={{ selected }}
                    onPress={() => setActiveFilter(option.key)}
                    style={[
                      s.chip,
                      selected && (option.key === 'market' ? s.chipAmberActive : s.chipActive),
                    ]}
                  >
                    <Text style={[s.chipText, selected && s.chipTextActive]}>
                      {option.label}{count ? ` (${count})` : ''}
                    </Text>
                  </Pressable>
                );
              })}
            </ScrollView>
          </View>

          {/* Parcel Buddy Cards */}
          {filteredParcels.length ? (
            <View style={{ gap: 10 }}>
              <View style={s.sectionHeading}>
                <Text style={s.sectionTitle}>Nhờ nhận hộ trong dãy</Text>
                <Text style={s.caption}>{filteredParcels.length} yêu cầu</Text>
              </View>
              {filteredParcels.map((parcel) => {
                const isMine = parcel.author_id === data.user_id;
                const isClaimed = parcel.status === 'claimed';
                const statusInfo =
                  parcel.status === 'open'
                    ? { label: 'Đang tìm người nhận', bg: colors.tealSoft, border: colors.tealBorder, color: colors.tealDark }
                    : isClaimed
                      ? { label: 'Đã có người nhận hộ', bg: colors.amberSoft, border: colors.amberBorder, color: colors.amberDark }
                      : parcel.status === 'cancelled'
                        ? { label: 'Đã hủy', bg: colors.surfaceMuted, border: colors.border, color: colors.inkMuted }
                        : { label: 'Đã giao đồ', bg: colors.successSoft, border: '#86EFAC', color: colors.success };
                return (
                  <View key={`parcel-${parcel.id}`} style={[s.card, s.parcelCard]}>
                    <View style={s.line}>
                      <View style={[s.badge, { backgroundColor: statusInfo.bg, borderColor: statusInfo.border }]}>
                        <Text style={[s.badgeText, { color: statusInfo.color }]}>{statusInfo.label}</Text>
                      </View>
                      <Text style={s.caption}>{date(parcel.created_at)}</Text>
                    </View>
                    <View style={s.inlineHeading}>
                      <PackageCheck color={colors.teal} size={20} />
                      <Text style={[s.heading, { flex: 1 }]}>{parcel.description}</Text>
                    </View>
                    <Text style={s.muted}>
                      {isMine ? 'Lời nhờ của bạn' : 'Cư dân cùng dãy'}
                      {parcel.helper_id !== null && parcel.helper_id !== undefined ? ' · Đã có cư dân nhận hỗ trợ' : ''}
                    </Text>
                    {parcel.status === 'open' && !isMine ? (
                      <Action label="Mình nhận hộ" size="sm" icon={PackageCheck} disabled={busy} onPress={() => onClaimParcel(parcel)} />
                    ) : null}
                    {parcel.status === 'open' && isMine ? (
                      <Action label="Hủy lời nhờ" variant="outline" size="sm" icon={X} disabled={busy} onPress={() => onCancelParcel?.(parcel)} />
                    ) : null}
                    {isClaimed && (isMine || parcel.helper_id === data.user_id) ? (
                      <Action label="Xác nhận đã giao đồ" variant="soft" size="sm" icon={CheckCircle2} disabled={busy} onPress={() => onCompleteParcel(parcel)} />
                    ) : null}
                  </View>
                );
              })}
            </View>
          ) : null}

          {/* Pass đồ & Community Posts Feed */}
          {activeFilter !== 'parcels' ? (
            <View style={{ gap: 12 }}>
              <View style={s.sectionHeading}>
                <Text style={s.sectionTitle}>
                  {activeFilter === 'market' ? 'Góc Pass đồ dãy trọ' : 'Bài viết trong dãy'}
                </Text>
                <Text style={s.caption}>{filteredPosts.length} bài viết</Text>
              </View>

              {filteredPosts.length ? (
                filteredPosts.map((post) => {
                  const kindMeta = communityKindMap[post.kind] ?? communityKindMap.market;
                  const isMarket = post.kind === 'market';
                  const isMine = post.author_id === data.user_id;
                  const postImages = Array.isArray(post.images) ? post.images : [];
                  const statusLabel =
                    post.status === 'pending'
                      ? 'Chờ chủ trọ duyệt'
                      : post.status === 'rejected'
                        ? 'Cần chỉnh sửa'
                        : post.status === 'closed'
                          ? isMarket
                            ? 'Đã pass'
                            : 'Đã đóng'
                          : isMarket
                            ? 'Đang pass'
                            : 'Đang mở';
                  const statusBadgeStyle =
                    post.status === 'pending'
                      ? { bg: colors.amberSoft, border: colors.amberBorder, color: colors.amberDark }
                      : post.status === 'rejected'
                        ? { bg: colors.dangerSoft, border: colors.dangerBorder, color: colors.danger }
                        : post.status === 'closed'
                          ? { bg: colors.surfaceMuted, border: colors.border, color: colors.inkMuted }
                          : { bg: colors.successSoft, border: '#BBF7D0', color: colors.success };

                  return (
                    <View
                      key={`post-${post.id}`}
                      style={[
                        s.card,
                        s.postItem,
                        isMarket && post.status === 'active' && s.passCard,
                        post.status === 'closed' && { opacity: 0.78 },
                      ]}
                    >
                      {/* Header badges */}
                      <View style={s.line}>
                        <View style={s.inlineHeading}>
                          <View style={[s.badge, { backgroundColor: kindMeta.bg, borderColor: kindMeta.border }]}>
                            <Text style={[s.badgeText, { color: kindMeta.color }]}>{kindMeta.badge}</Text>
                          </View>
                          {post.item_condition && itemConditionLabels[post.item_condition] ? (
                            <View style={[s.badge, { backgroundColor: colors.surfaceMuted, borderColor: colors.border }]}>
                              <Text style={[s.badgeText, { color: colors.inkSecondary }]}>
                                {itemConditionLabels[post.item_condition]}
                              </Text>
                            </View>
                          ) : null}
                        </View>
                        <View style={[s.badge, { backgroundColor: statusBadgeStyle.bg, borderColor: statusBadgeStyle.border }]}>
                          <Text style={[s.badgeText, { color: statusBadgeStyle.color }]}>{statusLabel}</Text>
                        </View>
                      </View>

                      {/* Product Images Gallery */}
                      {postImages.length === 1 ? (
                        <Pressable
                          accessibilityRole="button"
                          accessibilityLabel={`Phóng to ảnh sản phẩm ${post.title}`}
                          onPress={() => openLightbox(postImages, 0, post.title)}
                          style={s.feedHeroImageWrap}
                        >
                          <Image
                            source={{ uri: resolveAssetUrl(postImages[0].url || postImages[0].uri) }}
                            resizeMode="cover"
                            style={s.feedImage}
                          />
                        </Pressable>
                      ) : postImages.length > 1 ? (
                        <ScrollView horizontal showsHorizontalScrollIndicator={false} contentContainerStyle={s.feedGalleryRow}>
                          {postImages.map((img, idx) => (
                            <Pressable
                              key={img.id ?? `${post.id}-img-${idx}`}
                              accessibilityRole="button"
                              accessibilityLabel={`Xem ảnh ${idx + 1} của ${post.title}`}
                              onPress={() => openLightbox(postImages, idx, post.title)}
                              style={s.feedMultiImageWrap}
                            >
                              <Image
                                source={{ uri: resolveAssetUrl(img.url || img.uri) }}
                                resizeMode="cover"
                                style={s.feedImage}
                              />
                              <View style={s.imageCountPill}>
                                <Text style={s.imageCountText}>{idx + 1}/{postImages.length}</Text>
                              </View>
                            </Pressable>
                          ))}
                        </ScrollView>
                      ) : isMarket ? (
                        <View style={[s.feedHeroImageWrap, { height: 150 }]}>
                          <Image source={passPlaceholderImage} resizeMode="cover" style={s.feedImage} />
                        </View>
                      ) : null}

                      {/* Title & Price */}
                      <View style={{ gap: 6 }}>
                        <Text style={[s.heading, { fontSize: 16.5 }]}>{post.title}</Text>
                        {post.price !== null && post.price !== undefined ? (
                          <View style={[s.priceTag, Number(post.price) === 0 && s.priceTagFree]}>
                            <Tag size={14} color={Number(post.price) === 0 ? colors.success : colors.amberDark} />
                            <Text style={Number(post.price) === 0 ? s.priceTextFree : s.priceText}>
                              {Number(post.price) === 0 ? 'Tặng miễn phí' : money(post.price)}
                            </Text>
                          </View>
                        ) : null}
                        <Text style={s.bodyText}>{post.body}</Text>
                      </View>

                      {['roommate', 'sublease'].includes(post.kind) ? (
                        <Text style={s.rentDetails}>
                          Giá phòng người đăng: phòng {money(post.room_rent)} · điện {money(post.electricity_rate)}/kWh · nước {money(post.water_rate)}/m³. Vui lòng xác nhận lại với chủ trọ trước khi thỏa thuận.
                        </Text>
                      ) : null}

                      {post.moderation_note ? (
                        <View style={s.errorBanner}>
                          <Text style={s.error}>Chủ trọ góp ý: {post.moderation_note}</Text>
                        </View>
                      ) : null}

                      <View style={s.divider} />

                      {/* Meta & Actions */}
                      <View style={s.line}>
                        <Text style={s.caption}>
                          {isMine ? 'Tin của bạn' : `${post.room_code ? `Phòng ${post.room_code} · ` : ''}Cư dân cùng dãy`} · {date(post.created_at)}
                        </Text>
                        <Text style={s.caption}>{post.participants_count ?? 0} người quan tâm</Text>
                      </View>

                      {post.status === 'active' && !isMine && !post.joined_by_me ? (
                        <Action
                          label={
                            post.kind === 'group_buy'
                              ? 'Đăng ký cùng đơn'
                              : isMarket
                                ? 'Tôi muốn nhận pass'
                                : 'Tôi quan tâm'
                          }
                          variant={isMarket ? 'amber' : 'soft'}
                          size="sm"
                          disabled={busy}
                          onPress={() => onJoinPost(post)}
                        />
                      ) : null}

                      {post.joined_by_me ? (
                        <View style={[s.inlineHeading, { backgroundColor: colors.successSoft, padding: 10, borderRadius: 10 }]}>
                          <CheckCircle2 size={16} color={colors.success} />
                          <Text style={[s.caption, { color: colors.success }]}>Bạn đã đăng ký quan tâm bài viết này</Text>
                        </View>
                      ) : null}

                      {(post.status === 'active' || post.status === 'pending') && isMine ? (
                        <Action
                          label={isMarket ? 'Đánh dấu đã pass' : 'Đóng tin'}
                          variant="outline"
                          size="sm"
                          disabled={busy}
                          onPress={() => onClosePost(post)}
                        />
                      ) : null}

                      {/* Collapsible Direct Comments Thread */}
                      {post.status === 'active' || (post.comments ?? []).length > 0 ? (
                        <View style={{ gap: 8, marginTop: 2 }}>
                          <Pressable
                            accessibilityRole="button"
                            accessibilityState={{ expanded: Boolean(openComments[post.id]) }}
                            onPress={() => toggleComments(post.id)}
                            style={[s.chip, { alignSelf: 'flex-start', minHeight: 36, paddingHorizontal: 12, paddingVertical: 6 }]}
                          >
                            <MessageSquare size={14} color={colors.primary} />
                            <Text style={[s.caption, { color: colors.primary, fontWeight: '700' }]}>
                              Bình luận ({(post.comments ?? []).length})
                            </Text>
                            {openComments[post.id] ? (
                              <ChevronUp size={14} color={colors.primary} />
                            ) : (
                              <ChevronDown size={14} color={colors.primary} />
                            )}
                          </Pressable>

                          {openComments[post.id] ? (
                            <View style={[s.cardMuted, { gap: 8 }]}>
                              {(post.comments ?? []).length ? (
                                (post.comments ?? []).map((comment) => {
                                  const isMyComment = comment.author_id === data.user_id;
                                  return (
                                    <View
                                      key={`cmt-${comment.id}`}
                                      style={{
                                        gap: 2,
                                        paddingBottom: 6,
                                        borderBottomWidth: 1,
                                        borderBottomColor: colors.border,
                                      }}
                                    >
                                      <View style={s.line}>
                                        <Text style={s.fieldLabel}>
                                          {isMyComment ? 'Bạn' : comment.author_name || 'Cư dân'}
                                        </Text>
                                        <Text style={s.caption}>{date(comment.created_at)}</Text>
                                      </View>
                                      <Text style={s.bodyText}>{comment.body}</Text>
                                    </View>
                                  );
                                })
                              ) : (
                                <Text style={s.caption}>Chưa có bình luận. Hãy hỏi người đăng nếu bạn cần thêm thông tin.</Text>
                              )}

                              {post.status === 'active' ? (
                                <View style={{ flexDirection: 'row', alignItems: 'center', gap: 8 }}>
                                  <TextInput
                                    style={[s.input, { flex: 1, minHeight: 40, paddingVertical: 8 }]}
                                    accessibilityLabel={`Bình luận cho ${post.title}`}
                                    placeholder="Hỏi thêm về món đồ hoặc giờ nhận..."
                                    placeholderTextColor={colors.inkMuted}
                                    maxLength={500}
                                    value={commentDrafts[post.id] ?? ''}
                                    onChangeText={(value) =>
                                      setCommentDrafts((prev) => ({ ...prev, [post.id]: value }))
                                    }
                                  />
                                  <Pressable
                                    accessibilityRole="button"
                                    accessibilityLabel="Gửi bình luận"
                                    disabled={busy || (commentDrafts[post.id] ?? '').trim().length < 2}
                                    onPress={() => submitComment(post)}
                                    style={[
                                      s.chip,
                                      s.chipActive,
                                      { minHeight: 40, paddingHorizontal: 14 },
                                      (busy || (commentDrafts[post.id] ?? '').trim().length < 2) && { opacity: 0.5 },
                                    ]}
                                  >
                                    <Send size={15} color={colors.white} />
                                  </Pressable>
                                </View>
                              ) : null}
                            </View>
                          ) : null}
                        </View>
                      ) : null}
                    </View>
                  );
                })
              ) : (
                <View style={s.emptyBox}>
                  <View style={s.emptyIconWrap}>
                    <ShoppingBag size={24} color={colors.primary} />
                  </View>
                  <Text style={s.heading}>Chưa có bài đăng phù hợp</Text>
                  <Text style={[s.muted, { textAlign: 'center' }]}>
                    {activeFilter === 'market'
                      ? 'Hãy là người đầu tiên đăng pass món đồ không dùng tới trong dãy trọ nhé!'
                      : 'Các tin pass đồ, gom đơn và chia sẻ trong dãy sẽ hiển thị tại đây.'}
                  </Text>
                  <Action label="Đăng pass đồ ngay" variant="amber" size="sm" icon={ShoppingBag} onPress={openPassComposer} />
                </View>
              )}
            </View>
          ) : null}
        </>
      ) : null}

      <ImageLightbox
        visible={lightbox.visible}
        images={lightbox.images}
        index={lightbox.index}
        title={lightbox.title}
        onChangeIndex={(nextIndex) => setLightbox((prev) => ({ ...prev, index: nextIndex }))}
        onClose={() => setLightbox((prev) => ({ ...prev, visible: false }))}
      />
    </>
  );
}
