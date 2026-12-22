// Màn hình cộng đồng: thanh lý đồ, gom đơn, tìm người ở ghép và sang nhượng phòng.
import * as ImagePicker from 'expo-image-picker';
import {
  Camera,
  CheckCircle2,
  ChevronDown,
  ChevronUp,
  Image as ImageIcon,
  ImagePlus,
  MessageSquare,
  Pencil,
  Search,
  Send,
  ShoppingBag,
  Sparkles,
  Tag,
  Trash2,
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
  { key: 'market', label: 'Thanh lý đồ' },
  { key: 'group_buy', label: 'Gom đơn' },
  { key: 'roommate', label: 'Ở ghép' },
  { key: 'sublease', label: 'Sang nhượng' },
];

export default function CommunitySection({
  data,
  activeLeases,
  communityLease,
  setCommunityLeaseId,
  busy,
  composerOpen,
  setComposerOpen,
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
  onCreatePost,
  onUpdatePost,
  onJoinPost,
  onClosePost,
  onCommentPost,
  onUpdateComment,
  onDeleteComment,
  onError,
}) {
  const [activeFilter, setActiveFilter] = useState('all');
  const [searchQuery, setSearchQuery] = useState('');
  const [lightbox, setLightbox] = useState({ visible: false, images: [], index: 0, title: '' });
  const [openComments, setOpenComments] = useState({});
  const [commentDrafts, setCommentDrafts] = useState({});
  const [editingPostId, setEditingPostId] = useState(null);
  const [editPostDraft, setEditPostDraft] = useState({ title: '', body: '', price: '', item_condition: 'good' });
  const [editingCommentId, setEditingCommentId] = useState(null);
  const [editCommentDraft, setEditCommentDraft] = useState('');

  function startEditPost(post) {
    setEditingPostId(post.id);
    setEditPostDraft({
      title: post.title || '',
      body: post.body || '',
      price: post.price !== null && post.price !== undefined ? String(post.price) : '',
      item_condition: post.item_condition || 'good',
    });
  }

  async function saveEditPost(post) {
    if (!editPostDraft.title.trim() || !editPostDraft.body.trim()) {
      onError?.('Vui lòng nhập đầy đủ tiêu đề và mô tả bài đăng.');
      return;
    }
    const parsed = editPostDraft.price !== '' ? Number(editPostDraft.price) : null;
    if (editPostDraft.price !== '' && (Number.isNaN(parsed) || parsed < 0)) {
      onError?.('Giá tiền phải là số không âm.');
      return;
    }
    const ok = await onUpdatePost?.(post, {
      title: editPostDraft.title.trim(),
      body: editPostDraft.body.trim(),
      price: parsed,
      item_condition: post.kind === 'market' ? editPostDraft.item_condition : null,
    });
    if (ok) {
      setEditingPostId(null);
    }
  }

  function startEditComment(comment) {
    setEditingCommentId(comment.id);
    setEditCommentDraft(comment.body || '');
  }

  async function saveEditComment(post, comment) {
    const text = editCommentDraft.trim();
    if (text.length < 2) {
      onError?.('Bình luận phải có ít nhất 2 ký tự.');
      return;
    }
    const ok = await onUpdateComment?.(post, comment, text);
    if (ok) {
      setEditingCommentId(null);
      setEditCommentDraft('');
    }
  }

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
  const marketCount = useMemo(
    () => posts.filter((post) => post.kind === 'market' && post.status === 'active').length,
    [posts],
  );

  const normalizedQuery = searchQuery.trim().toLowerCase();
  const filteredPosts = useMemo(() => {
    return posts.filter((post) => {
      if (activeFilter !== 'all' && post.kind !== activeFilter) return false;
      if (!normalizedQuery) return true;
      return (
        (post.title || '').toLowerCase().includes(normalizedQuery) ||
        (post.body || '').toLowerCase().includes(normalizedQuery)
      );
    });
  }, [posts, activeFilter, normalizedQuery]);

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
              <Text style={s.heroPillText}>{marketCount} món đang được rao bán</Text>
            </View>
          </View>
          <Text style={s.heroTitle}>Thanh lý đồ & kết nối cư dân cùng dãy</Text>
          <Text style={s.heroText}>
            Chia sẻ món đồ không còn dùng, gom đơn tiện lợi và kết nối cư dân cùng dãy. Không đăng số điện thoại hay thông tin thanh toán công khai.
          </Text>
          {communityLease ? (
            <View style={[s.grid, { marginTop: 4 }]}>
              <Action
                label="Đăng tin thanh lý đồ"
                variant="amber"
                icon={ShoppingBag}
                onPress={openPassComposer}
                style={{ flex: 1 }}
              />
            </View>
          ) : null}
        </View>
      </ImageBackground>

      {!activeLeases.length ? (
        <View style={s.notice}>
          <Text style={s.heading}>Chưa có dãy trọ hoạt động</Text>
          <Text style={s.muted}>Bạn cần hợp đồng đang hiệu lực để xem và đăng tin thanh lý đồ trong cộng đồng.</Text>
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
          {/* Biểu mẫu thu gọn để đăng tin cộng đồng hoặc thanh lý đồ */}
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
                  <Text style={s.heading}>{isPassPost ? 'Đăng tin thanh lý đồ' : 'Chia sẻ với dãy trọ'}</Text>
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

                {/* Chọn ảnh món đồ */}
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
                          ? 'Đăng tin thanh lý đồ ngay'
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

          {/* Tìm kiếm và lọc theo danh mục */}
          <View style={{ gap: 10 }}>
            <View style={s.passwordRow}>
              <View style={{ paddingLeft: 12 }}>
                <Search size={18} color={colors.inkMuted} />
              </View>
              <TextInput
                style={s.passwordInput}
                accessibilityLabel="Tìm kiếm tin thanh lý đồ và tin cộng đồng"
                placeholder="Tìm đồ thanh lý, gom đơn, ở ghép..."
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
                const count = option.key === 'market' ? marketCount : null;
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

          {/* Danh sách tin thanh lý đồ và tin cộng đồng */}
            <View style={{ gap: 12 }}>
              <View style={s.sectionHeading}>
                <Text style={s.sectionTitle}>
                  {activeFilter === 'market' ? 'Góc thanh lý đồ dãy trọ' : 'Bài viết trong dãy'}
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
                      {/* Huy hiệu đầu tin */}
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

                      {/* Bộ sưu tập ảnh món đồ */}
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

                      {/* Tiêu đề và giá (hoặc form chỉnh sửa inline) */}
                      {editingPostId === post.id ? (
                        <View style={[s.cardMuted, { gap: 8 }]}>
                          <Text style={s.fieldLabel}>Chỉnh sửa bài đăng</Text>
                          <TextInput
                            style={s.input}
                            accessibilityLabel="Sửa tiêu đề bài đăng"
                            value={editPostDraft.title}
                            onChangeText={(value) => setEditPostDraft((prev) => ({ ...prev, title: value }))}
                            maxLength={150}
                            placeholder="Tiêu đề"
                            placeholderTextColor={colors.inkMuted}
                          />
                          {isMarket ? (
                            <>
                              <TextInput
                                style={s.input}
                                accessibilityLabel="Sửa giá bán"
                                value={editPostDraft.price}
                                onChangeText={(value) => setEditPostDraft((prev) => ({ ...prev, price: value.replace(/\D/g, '') }))}
                                keyboardType="number-pad"
                                placeholder="Giá (0 = tặng miễn phí)"
                                placeholderTextColor={colors.inkMuted}
                              />
                              <View style={s.grid}>
                                {itemConditions.map((cond) => {
                                  const active = editPostDraft.item_condition === cond.key;
                                  return (
                                    <Pressable
                                      key={cond.key}
                                      accessibilityRole="button"
                                      accessibilityState={{ selected: active }}
                                      onPress={() => setEditPostDraft((prev) => ({ ...prev, item_condition: cond.key }))}
                                      style={[s.chip, active && s.chipAmberActive]}
                                    >
                                      <Text style={[s.chipText, active && s.chipTextActive]}>{cond.label}</Text>
                                    </Pressable>
                                  );
                                })}
                              </View>
                            </>
                          ) : null}
                          <TextInput
                            style={[s.input, s.multiline]}
                            accessibilityLabel="Sửa nội dung bài đăng"
                            value={editPostDraft.body}
                            onChangeText={(value) => setEditPostDraft((prev) => ({ ...prev, body: value }))}
                            multiline
                            maxLength={3000}
                            placeholder="Mô tả chi tiết"
                            placeholderTextColor={colors.inkMuted}
                          />
                          <View style={s.grid}>
                            <Action label={busy ? 'Đang lưu...' : 'Lưu thay đổi'} size="sm" disabled={busy} onPress={() => saveEditPost(post)} style={{ flex: 1 }} />
                            <Action label="Hủy" variant="outline" size="sm" disabled={busy} onPress={() => setEditingPostId(null)} style={{ flex: 1 }} />
                          </View>
                        </View>
                      ) : (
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
                      )}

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

                      {/* Thông tin bổ sung và thao tác */}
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

                      {['active', 'pending', 'rejected'].includes(post.status) && isMine && editingPostId !== post.id ? (
                        <View style={s.grid}>
                          <Action
                            label="Chỉnh sửa"
                            variant="soft"
                            size="sm"
                            icon={Pencil}
                            disabled={busy}
                            onPress={() => startEditPost(post)}
                            style={{ flex: 1 }}
                          />
                          {post.status === 'active' || post.status === 'pending' ? (
                            <Action
                              label={isMarket ? 'Đánh dấu đã pass' : 'Đóng tin'}
                              variant="outline"
                              size="sm"
                              disabled={busy}
                              onPress={() => onClosePost(post)}
                              style={{ flex: 1 }}
                            />
                          ) : null}
                        </View>
                      ) : null}

                              {/* Luồng bình luận thu gọn */}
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
                                        gap: 4,
                                        paddingBottom: 6,
                                        borderBottomWidth: 1,
                                        borderBottomColor: colors.border,
                                      }}
                                    >
                                      <View style={s.line}>
                                        <Text style={s.fieldLabel}>
                                          {isMyComment ? 'Bạn' : comment.author_name || 'Cư dân'}
                                        </Text>
                                        <Text style={s.caption}>
                                          {date(comment.created_at)}{comment.edited ? ' · đã sửa' : ''}
                                        </Text>
                                      </View>
                                      {editingCommentId === comment.id ? (
                                        <View style={{ gap: 6 }}>
                                          <TextInput
                                            style={[s.input, { minHeight: 38, paddingVertical: 6 }]}
                                            accessibilityLabel="Sửa bình luận"
                                            value={editCommentDraft}
                                            onChangeText={setEditCommentDraft}
                                            maxLength={500}
                                          />
                                          <View style={{ flexDirection: 'row', gap: 8 }}>
                                            <Action label="Lưu" size="sm" disabled={busy || editCommentDraft.trim().length < 2} onPress={() => saveEditComment(post, comment)} />
                                            <Action label="Hủy" variant="outline" size="sm" disabled={busy} onPress={() => setEditingCommentId(null)} />
                                          </View>
                                        </View>
                                      ) : (
                                        <>
                                          <Text style={s.bodyText}>{comment.body}</Text>
                                          {isMyComment ? (
                                            <View style={{ flexDirection: 'row', gap: 12, marginTop: 2 }}>
                                              <Pressable accessibilityRole="button" onPress={() => startEditComment(comment)} style={{ flexDirection: 'row', alignItems: 'center', gap: 4, paddingVertical: 2 }}>
                                                <Pencil size={12} color={colors.primary} />
                                                <Text style={[s.caption, { color: colors.primary, fontWeight: '700' }]}>Sửa</Text>
                                              </Pressable>
                                              <Pressable accessibilityRole="button" disabled={busy} onPress={() => onDeleteComment?.(post, comment)} style={{ flexDirection: 'row', alignItems: 'center', gap: 4, paddingVertical: 2 }}>
                                                <Trash2 size={12} color={colors.danger} />
                                                <Text style={[s.caption, { color: colors.danger, fontWeight: '700' }]}>Thu hồi</Text>
                                              </Pressable>
                                            </View>
                                          ) : null}
                                        </>
                                      )}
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
                      : 'Các tin thanh lý đồ, gom đơn và chia sẻ trong dãy sẽ hiển thị tại đây.'}
                  </Text>
                  <Action label="Đăng tin thanh lý đồ ngay" variant="amber" size="sm" icon={ShoppingBag} onPress={openPassComposer} />
                </View>
              )}
            </View>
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
