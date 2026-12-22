// App shell: owns tenant session state, live Laravel API sync, navigation chrome, and route sections.
import AsyncStorage from '@react-native-async-storage/async-storage';
import { router, usePathname } from 'expo-router';
import { StatusBar } from 'expo-status-bar';
import {
  AlertCircle,
  Bell,
  Building2,
  CheckCircle2,
  LogOut,
  RefreshCw,
  WifiOff,
  X,
} from 'lucide-react-native';
import { useEffect, useState } from 'react';
import { Pressable, RefreshControl, ScrollView, Text, View } from 'react-native';
import { SafeAreaView } from 'react-native-safe-area-context';
import { apiBaseUrl } from '../../api/http-client';
import { tenantApi } from '../../api/tenant';
import Action from './components/Action';
import CommunitySection from './components/CommunitySection';
import FinanceSection from './components/FinanceSection';
import HomeSection from './components/HomeSection';
import LeaseRequestPage from './components/LeaseRequestPage';
import LoginView from './components/LoginView';
import NoticesSection from './components/NoticesSection';
import PaymentModal from './components/PaymentModal';
import ProfileSection from './components/ProfileSection';
import ResidenceRegistrationPage from './components/ResidenceRegistrationPage';
import { tabs } from './config';
import {
  registerForPushNotificationsAsync,
  sendTestNotification,
  subscribeNotificationResponses,
  syncOverviewNotifications,
} from './notifications';
import { shareInvoiceReceipt } from './receipt-share';
import s from './styles';
import { colors, pageThemes } from './theme';
import { parseDisplayDateToIso, splitInvoice } from './utils';

const SESSION_KEY = 'nha-tro.tenant-session.v1';

export function RentalHome({ children }) {
  const path = usePathname();
  const [email, setEmail] = useState('');
  const [password, setPassword] = useState('');
  const [token, setToken] = useState('');
  const [sessionReady, setSessionReady] = useState(false);
  const [data, setData] = useState(null);
  const [error, setError] = useState('');
  const [feedback, setFeedback] = useState('');
  const [busy, setBusy] = useState(false);
  const [refreshing, setRefreshing] = useState(false);

  const [fee, setFee] = useState(null);
  const [payingInvoice, setPayingInvoice] = useState(null);
  const [repairLease, setRepairLease] = useState(null);
  const [repairTitle, setRepairTitle] = useState('');
  const [repairDescription, setRepairDescription] = useState('');
  const [repairPreferredDate, setRepairPreferredDate] = useState('');
  const [repairPreferredTimeSlot, setRepairPreferredTimeSlot] = useState('');
  const [repairImages, setRepairImages] = useState([]);
  const [roommates, setRoommates] = useState('');
  const [daysPresent, setDaysPresent] = useState('');

  const [communityLeaseId, setCommunityLeaseId] = useState(null);
  const [composerOpen, setComposerOpen] = useState(false);
  const [communityKind, setCommunityKind] = useState('market');
  const [communityTitle, setCommunityTitle] = useState('');
  const [communityBody, setCommunityBody] = useState('');
  const [communityPrice, setCommunityPrice] = useState('');
  const [communityCondition, setCommunityCondition] = useState('good');
  const [communityImages, setCommunityImages] = useState([]);
  const [notificationState, setNotificationState] = useState({ supported: false, granted: false, token: null });

  // Restore saved live Sanctum session and load fresh data from MySQL via Laravel API.
  // Any legacy offline-demo session is automatically cleared so the app always uses real database data.
  useEffect(() => {
    let active = true;
    async function restoreSession() {
      try {
        const saved = await AsyncStorage.getItem(SESSION_KEY);
        if (!saved) return;
        const session = JSON.parse(saved);
        if (
          typeof session.token !== 'string' ||
          !session.token ||
          session.token === 'offline-demo' ||
          session.offlineDemo
        ) {
          await AsyncStorage.removeItem(SESSION_KEY);
          return;
        }
        if (!active) return;
        setEmail(session.email || '');
        setToken(session.token);
        try {
          const overview = await tenantApi.overview.get(session.token);
          if (active) setData(overview);
        } catch (failure) {
          if (!active) return;
          if (failure.status === 401) {
            await AsyncStorage.removeItem(SESSION_KEY);
            setToken('');
            setData(null);
          } else {
            setError(
              failure instanceof TypeError
                ? `Không kết nối được máy chủ dữ liệu (${apiBaseUrl}). Vui lòng kiểm tra server Laravel đã chạy.`
                : failure.message,
            );
          }
        }
      } catch {
        if (active) setError('Không thể khôi phục phiên đăng nhập đã lưu.');
      } finally {
        if (active) setSessionReady(true);
      }
    }
    restoreSession();
    return () => { active = false; };
  }, []);

  const tab = tabs.find((item) => item.path === path) ?? {
    path,
    label: {
      '/thong-bao': 'Thông báo',
      '/tam-tru': 'Đăng ký tạm trú',
      '/yeu-cau-hop-dong': 'Kế hoạch hợp đồng',
      '/bao-tri': 'Báo hỏng & bảo trì',
    }[path] ?? 'Trang chủ',
  };

  function showSuccess(message) {
    setFeedback(message);
  }

  async function run(action) {
    setBusy(true);
    setError('');
    setFeedback('');
    try {
      await action();
    } catch (failure) {
      if (failure.status === 401) {
        await AsyncStorage.removeItem(SESSION_KEY);
        setToken('');
        setData(null);
      }
      setError(
        failure instanceof TypeError
          ? `Không kết nối được máy chủ dữ liệu (${apiBaseUrl}). Vui lòng kiểm tra server Laravel đã chạy.`
          : failure.message,
      );
    } finally {
      setBusy(false);
    }
  }

  const refreshOverview = async (pageNumber = 1) => {
    const nextOverview = await tenantApi.overview.get(token, pageNumber);
    setData(nextOverview);
    syncOverviewNotifications(nextOverview?.user_id, nextOverview);
    return nextOverview;
  };
  const load = (pageNumber = 1) => run(() => refreshOverview(pageNumber));

  useEffect(() => {
    return subscribeNotificationResponses((targetRoute) => {
      if (targetRoute && path !== targetRoute) router.replace(targetRoute);
    });
  }, [path]);

  useEffect(() => {
    if (!token || !data?.user_id) return;
    let active = true;
    registerForPushNotificationsAsync().then((state) => {
      if (!active) return;
      setNotificationState(state);
      if (state.granted && state.token) {
        tenantApi.pushTokens.register(token, {
          token: state.token,
          platform: state.platform || 'android',
        }).catch(() => {});
      }
    });
    return () => { active = false; };
  }, [token, data?.user_id]);

  async function handlePullRefresh() {
    if (!token) return;
    setRefreshing(true);
    setError('');
    try {
      await refreshOverview(page?.current_page ?? 1);
    } catch (failure) {
      if (failure.status === 401) {
        await AsyncStorage.removeItem(SESSION_KEY);
        setToken('');
        setData(null);
      }
      setError(
        failure instanceof TypeError
          ? `Không kết nối được máy chủ dữ liệu (${apiBaseUrl}).`
          : failure.message,
      );
    } finally {
      setRefreshing(false);
    }
  }

  const open = (next, selectedFee = null) => {
    setFee(selectedFee);
    setFeedback('');
    if (path !== next) router.replace(next);
  };

  const page = data?.invoices;
  const invoices = page?.data ?? [];
  const alerts = data?.alerts ?? [];
  const hasNotifications =
    alerts.length > 0 ||
    (data?.usage_alerts?.length ?? 0) > 0 ||
    (data?.announcements?.length ?? 0) > 0;
  const latest = data?.latest_invoice;

  const days = daysPresent.trim().split(/\s+/).map(Number);
  const canSplitByDays =
    /^[0-9]+(\s+[0-9]+)+$/.test(daysPresent.trim()) &&
    days.length === Number(roommates) &&
    days.every((day) => day <= 31) &&
    days.some((day) => day > 0);
  const shares = latest && canSplitByDays ? splitInvoice(latest, days) : [];
  const activeLeases =
    data?.leases.filter((lease) => lease.starts_on <= data.today && lease.ends_on >= data.today) ?? [];
  const selectedLease = activeLeases.find((lease) => lease.id === repairLease) ?? activeLeases[0];
  const communityLease = activeLeases.find((lease) => lease.id === communityLeaseId) ?? activeLeases[0];
  const endingSoon = activeLeases.filter(
    (lease) => (Date.parse(lease.ends_on) - Date.parse(data.today)) / 86400000 <= 45,
  );
  const room = (invoice) => data.leases.find((lease) => lease.id === invoice.lease_id)?.code;

  function handleLogin() {
    run(async () => {
      const normalizedEmail = email.trim();
      const session = await tenantApi.auth.login({ email: normalizedEmail, password });
      const overview = await tenantApi.overview.get(session.token);
      await AsyncStorage.setItem(
        SESSION_KEY,
        JSON.stringify({ token: session.token, email: normalizedEmail }),
      );
      setToken(session.token);
      setPassword('');
      setData(overview);
      open('/');
    });
  }

  function handleCreatePost() {
    if (!communityLease) return;
    run(async () => {
      const isModerated = communityKind === 'roommate' || communityKind === 'sublease';
      const isMarket = communityKind === 'market';
      const parsedPrice = communityPrice !== '' ? Number(communityPrice) : null;

      await tenantApi.community.createPost(token, {
        lease_id: communityLease.id,
        kind: communityKind,
        title: communityTitle.trim(),
        body: communityBody.trim(),
        price: parsedPrice,
        item_condition: isMarket ? communityCondition : null,
        images: communityImages,
      });
      await refreshOverview();

      setCommunityTitle('');
      setCommunityBody('');
      setCommunityPrice('');
      setCommunityCondition('good');
      setCommunityImages([]);
      setComposerOpen(false);
      showSuccess(
        isModerated
          ? 'Đã gửi bài viết chờ chủ trọ duyệt.'
          : isMarket
            ? 'Đã đăng tin thanh lý đồ và lưu vào cơ sở dữ liệu thành công.'
            : 'Đã đăng tin cộng đồng thành công.',
      );
    });
  }

  function handleJoinPost(post) {
    run(async () => {
      await tenantApi.community.joinPost(token, post.id);
      await refreshOverview();
      showSuccess('Đã ghi nhận bạn quan tâm bài viết.');
    });
  }

  function handleClosePost(post) {
    run(async () => {
      await tenantApi.community.closePost(token, post.id);
      await refreshOverview();
      showSuccess(post.kind === 'market' ? 'Đã đánh dấu sản phẩm đã pass.' : 'Đã đóng bài viết.');
    });
  }

  async function handleCommentPost(post, body) {
    let ok = false;
    await run(async () => {
      const response = await tenantApi.community.commentPost(token, post.id, body);
      await refreshOverview();
      showSuccess(response?.message || 'Đã gửi bình luận.');
      ok = true;
    });
    return ok;
  }

  async function handleUpdatePost(post, payload) {
    let ok = false;
    await run(async () => {
      const response = await tenantApi.community.updatePost(token, post.id, payload);
      await refreshOverview();
      showSuccess(response?.message || 'Đã cập nhật bài đăng.');
      ok = true;
    });
    return ok;
  }

  async function handleUpdateComment(post, comment, body) {
    let ok = false;
    await run(async () => {
      const response = await tenantApi.community.updateComment(token, post.id, comment.id, body);
      await refreshOverview();
      showSuccess(response?.message || 'Đã cập nhật bình luận.');
      ok = true;
    });
    return ok;
  }

  function handleDeleteComment(post, comment) {
    run(async () => {
      const response = await tenantApi.community.deleteComment(token, post.id, comment.id);
      await refreshOverview();
      showSuccess(response?.message || 'Đã thu hồi bình luận.');
    });
  }

  async function handleShareReceipt(invoice) {
    setError('');
    setFeedback('');
    try {
      const lease = data?.leases?.find((item) => item.id === invoice.lease_id);
      const roomLabel = lease ? `${lease.building} · ${lease.code}` : `Phòng #${invoice.lease_id}`;
      const result = await shareInvoiceReceipt({
        invoice,
        roomLabel,
        tenantName: data?.name,
      });
      if (result?.message) showSuccess(result.message);
    } catch (failure) {
      setError(failure?.message || 'Không thể chia sẻ biên lai thanh toán.');
    }
  }

  async function handleEnableNotifications() {
    const state = await registerForPushNotificationsAsync();
    setNotificationState(state);
    if (state.granted) {
      if (state.token && token) {
        await tenantApi.pushTokens.register(token, {
          token: state.token,
          platform: state.platform || 'android',
        }).catch(() => {});
      }
      await sendTestNotification();
      showSuccess('Đã bật thông báo đẩy trên thiết bị.');
    } else if (state.supported) {
      setError('Vui lòng cấp quyền thông báo trong cài đặt thiết bị.');
    }
  }

  async function handleSendTestNotification() {
    const sent = await sendTestNotification();
    if (sent) showSuccess('Đã gửi thử thông báo trên thiết bị.');
  }

  function handleCreateRepair() {
    if (!selectedLease) return;
    run(async () => {
      const response = await tenantApi.repairs.create(token, {
        lease_id: selectedLease.id,
        title: repairTitle.trim(),
        description: repairDescription.trim(),
        preferred_date: repairPreferredDate.trim() ? parseDisplayDateToIso(repairPreferredDate) : null,
        preferred_time_slot: repairPreferredTimeSlot.trim() || null,
        images: repairImages,
      });
      await refreshOverview();
      setRepairTitle('');
      setRepairDescription('');
      setRepairPreferredDate('');
      setRepairPreferredTimeSlot('');
      setRepairImages([]);
      showSuccess(response?.message || 'Đã gửi yêu cầu báo bảo trì tới chủ trọ.');
      open('/thong-bao');
    });
  }

  function handleCreateLeaseRequest(payload) {
    if (!payload?.lease_id) return Promise.resolve(false);
    let succeeded = false;
    return run(async () => {
      const response = await tenantApi.leaseRequests.create(token, payload);
      await refreshOverview();
      showSuccess(response?.message || 'Đã gửi yêu cầu kế hoạch hợp đồng tới chủ trọ.');
      succeeded = true;
    }).then(() => succeeded);
  }

  async function handleSubmitResidenceProfile(payload) {
    let succeeded = false;
    await run(async () => {
      const response = await tenantApi.residenceProfiles.submit(token, payload);
      await refreshOverview();
      showSuccess(response?.message || 'Đã gửi hồ sơ tạm trú cho chủ trọ kiểm tra.');
      succeeded = true;
    });
    return succeeded;
  }

  function handleLogout() {
    run(async () => {
      try {
        if (token && notificationState?.token) {
          await tenantApi.pushTokens.unregister(token, notificationState.token).catch(() => {});
        }
        if (token) await tenantApi.auth.logout(token);
      } finally {
        await AsyncStorage.removeItem(SESSION_KEY);
        setNotificationState({ supported: false, granted: false, token: null });
        setToken('');
        setData(null);
        open('/');
      }
    });
  }

  async function handleChangePassword(payload) {
    let ok = false;
    await run(async () => {
      const response = await tenantApi.auth.changePassword(token, payload);
      showSuccess(response?.message || 'Đã đổi mật khẩu thành công.');
      ok = true;
    });
    return ok;
  }

  function handlePayInvoice(invoice, payload) {
    run(async () => {
      const response = await tenantApi.invoices.pay(token, invoice.id, payload);
      await refreshOverview(page?.current_page ?? 1);
      setPayingInvoice(null);
      showSuccess(response?.message || 'Thanh toán tiền phòng thành công.');
    });
  }

  async function handleQueryMomo(invoice, orderId) {
    const result = await tenantApi.invoices.queryMomo(token, invoice.id, orderId);
    if (result?.paid) {
      await refreshOverview(page?.current_page ?? 1);
      setPayingInvoice(null);
      showSuccess(result.message || 'Thanh toán MoMo thành công.');
    }
    return result;
  }

  const primaryLease = activeLeases[0];
  const activeTheme = token ? (pageThemes[tab.path] ?? pageThemes['/']) : pageThemes['/'];
  const roseTheme = pageThemes['/thong-bao'];

  return (
    <SafeAreaView style={[s.page, { backgroundColor: activeTheme.bg }]} edges={['top', 'bottom']}>
      <StatusBar style="dark" />

      {/* Top App Bar */}
      <View style={[s.header, { borderBottomColor: activeTheme.border, borderBottomWidth: 2 }]}>
        <View style={[s.brandMark, { backgroundColor: activeTheme.soft, borderColor: activeTheme.border }]}>
          <Building2 size={21} color={activeTheme.accent} />
        </View>
        <View style={s.brandBlock}>
          <Text style={s.brand}>Nhà Trọ</Text>
          <Text style={s.brandSub} numberOfLines={1}>
            {token && primaryLease
              ? `${primaryLease.building} · Phòng ${primaryLease.code}`
              : 'Cổng cư dân & quản lý phòng'}
          </Text>
        </View>

        {token ? (
          <>
            <Pressable
              accessibilityRole="button"
              accessibilityLabel="Mở thông báo và báo hỏng"
              onPress={() => open('/thong-bao')}
              style={({ pressed }) => [
                s.iconButton,
                tab.path === '/thong-bao' && { backgroundColor: roseTheme.soft, borderColor: roseTheme.border },
                pressed && { opacity: 0.78 },
              ]}
            >
              <Bell size={20} color={tab.path === '/thong-bao' ? roseTheme.accent : activeTheme.accent} />
              {hasNotifications ? <View style={s.notificationDot} /> : null}
            </Pressable>
            <Pressable
              accessibilityRole="button"
              accessibilityLabel="Làm mới dữ liệu từ cơ sở dữ liệu"
              disabled={busy}
              onPress={() => load(page?.current_page)}
              style={({ pressed }) => [
                s.iconButton,
                pressed && !busy && { opacity: 0.78 },
                busy && { opacity: 0.45 },
              ]}
            >
              <RefreshCw size={19} color={activeTheme.accent} />
            </Pressable>
          </>
        ) : null}
      </View>

      {/* Main Scrollable Content */}
      <ScrollView
        key={token ? path : 'login'}
        keyboardShouldPersistTaps="handled"
        contentContainerStyle={s.content}
        refreshControl={
          token ? (
            <RefreshControl
              refreshing={refreshing}
              onRefresh={handlePullRefresh}
              tintColor={activeTheme.accent}
              colors={[activeTheme.accent]}
            />
          ) : undefined
        }
      >
        <View style={s.screenHeader}>
          <View style={s.line}>
            <Text accessibilityRole="header" style={[s.title, { color: activeTheme.accentDark }]}>
              {token ? tab.label : 'Chào mừng trở lại'}
            </Text>
            {token ? (
              <View style={[s.badge, { backgroundColor: activeTheme.soft, borderColor: activeTheme.border }]}>
                <Text style={[s.badgeText, { color: activeTheme.accent }]}>{activeTheme.badgeLabel}</Text>
              </View>
            ) : null}
          </View>
        </View>

        {error ? (
          <View accessibilityRole="alert" style={s.errorBanner}>
            <AlertCircle size={18} color={colors.danger} style={{ marginTop: 1 }} />
            <Text style={[s.error, { flex: 1 }]}>{error}</Text>
            <Pressable accessibilityRole="button" accessibilityLabel="Đóng thông báo lỗi" onPress={() => setError('')} hitSlop={8}>
              <X size={16} color={colors.danger} />
            </Pressable>
          </View>
        ) : null}

        {feedback ? (
          <View style={s.successBanner}>
            <CheckCircle2 size={18} color={colors.success} />
            <Text style={s.successText}>{feedback}</Text>
            <Pressable accessibilityRole="button" accessibilityLabel="Đóng thông báo" onPress={() => setFeedback('')} hitSlop={8}>
              <X size={16} color={colors.success} />
            </Pressable>
          </View>
        ) : null}

        {!sessionReady ? (
          <View style={s.card}>
            <Text style={s.muted}>Đang kết nối máy chủ và khôi phục phiên đăng nhập…</Text>
          </View>
        ) : !token ? (
          <LoginView
            email={email}
            setEmail={setEmail}
            password={password}
            setPassword={setPassword}
            busy={busy}
            onLogin={handleLogin}
          />
        ) : data ? (
          <>
            {tab.path === '/' ? (
              <HomeSection
                data={data}
                activeLeases={activeLeases}
                latest={latest}
                open={open}
                onStartPassPost={() => {
                  setCommunityKind('market');
                  setComposerOpen(true);
                  open('/cong-dong');
                }}
                onPayInvoice={(invoice) => setPayingInvoice(invoice)}
              />
            ) : null}

            {tab.path === '/tai-chinh' ? (
              <FinanceSection
                data={data}
                latest={latest}
                invoices={invoices}
                activeLease={selectedLease}
                page={page}
                fee={fee}
                setFee={setFee}
                roommates={roommates}
                setRoommates={setRoommates}
                daysPresent={daysPresent}
                setDaysPresent={setDaysPresent}
                days={days}
                canSplitByDays={canSplitByDays}
                shares={shares}
                room={room}
                busy={busy}
                onLoadPage={(nextPage) => load(nextPage)}
                onPayInvoice={(invoice) => setPayingInvoice(invoice)}
                onShareReceipt={handleShareReceipt}
              />
            ) : null}

            {tab.path === '/cong-dong' ? (
              <CommunitySection
                data={data}
                activeLeases={activeLeases}
                communityLease={communityLease}
                setCommunityLeaseId={setCommunityLeaseId}
                busy={busy}
                composerOpen={composerOpen}
                setComposerOpen={setComposerOpen}
                communityKind={communityKind}
                setCommunityKind={setCommunityKind}
                communityTitle={communityTitle}
                setCommunityTitle={setCommunityTitle}
                communityBody={communityBody}
                setCommunityBody={setCommunityBody}
                communityPrice={communityPrice}
                setCommunityPrice={setCommunityPrice}
                communityCondition={communityCondition}
                setCommunityCondition={setCommunityCondition}
                communityImages={communityImages}
                setCommunityImages={setCommunityImages}
                onCreatePost={handleCreatePost}
                onUpdatePost={handleUpdatePost}
                onJoinPost={handleJoinPost}
                onClosePost={handleClosePost}
                onCommentPost={handleCommentPost}
                onUpdateComment={handleUpdateComment}
                onDeleteComment={handleDeleteComment}
                onError={(message) => setError(message)}
              />
            ) : null}

            {tab.path === '/thong-bao' || tab.path === '/bao-tri' ? (
              <NoticesSection
                data={data}
                endingSoon={endingSoon}
                alerts={alerts}
                activeLeases={activeLeases}
                selectedLease={selectedLease}
                setRepairLease={setRepairLease}
                repairTitle={repairTitle}
                setRepairTitle={setRepairTitle}
                repairDescription={repairDescription}
                setRepairDescription={setRepairDescription}
                repairPreferredDate={repairPreferredDate}
                setRepairPreferredDate={setRepairPreferredDate}
                repairPreferredTimeSlot={repairPreferredTimeSlot}
                setRepairPreferredTimeSlot={setRepairPreferredTimeSlot}
                repairImages={repairImages}
                setRepairImages={setRepairImages}
                busy={busy}
                onCreateRepair={handleCreateRepair}
                onOpenFinance={() => open('/tai-chinh')}
                onOpenProfile={() => open('/ca-nhan')}
                onOpenRepairs={() => open('/bao-tri')}
                onBack={() => open('/thong-bao')}
                showRepairPage={tab.path === '/bao-tri'}
                onError={(message) => setError(message)}
              />
            ) : null}

            {tab.path === '/ca-nhan' ? (
              <ProfileSection
                data={data}
                email={email}
                activeLeases={activeLeases}
                selectedLease={selectedLease}
                busy={busy}
                notificationState={notificationState}
                onEnableNotifications={handleEnableNotifications}
                onSendTestNotification={handleSendTestNotification}
                onChangePassword={handleChangePassword}
                onLogout={handleLogout}
              />
            ) : null}

            {tab.path === '/tam-tru' ? (
              <ResidenceRegistrationPage
                data={data}
                activeLeases={activeLeases}
                busy={busy}
                onSubmit={handleSubmitResidenceProfile}
              />
            ) : null}

            {tab.path === '/yeu-cau-hop-dong' ? (
              <LeaseRequestPage
                activeLeases={activeLeases}
                requests={data.lease_requests ?? []}
                busy={busy}
                onSubmit={handleCreateLeaseRequest}
              />
            ) : null}
          </>
        ) : (
          <View style={s.emptyBox}>
            <View style={[s.emptyIconWrap, { backgroundColor: colors.dangerSoft }]}>
              <WifiOff size={24} color={colors.danger} />
            </View>
            <Text style={s.heading}>Chưa tải được dữ liệu từ máy chủ</Text>
            <Text style={[s.muted, { textAlign: 'center' }]}>
              Ứng dụng đang kết nối tới {apiBaseUrl}. Hãy đảm bảo máy chủ Laravel và MySQL đang chạy rồi thử lại.
            </Text>
            <View style={[s.grid, { width: '100%', marginTop: 4 }]}>
              <Action
                label={busy ? 'Đang kết nối...' : 'Thử kết nối lại'}
                icon={RefreshCw}
                disabled={busy}
                onPress={() => load(1)}
                style={{ flex: 1 }}
              />
              <Action
                label="Đăng nhập lại"
                variant="outline"
                icon={LogOut}
                disabled={busy}
                onPress={handleLogout}
                style={{ flex: 1 }}
              />
            </View>
          </View>
        )}
      </ScrollView>

      {/* Bottom Tab Navigation */}
      {token ? (
        <View style={[s.navWrapper, { borderTopColor: activeTheme.border, borderTopWidth: 2 }]}>
          <View style={s.nav}>
            {tabs.map(({ path: next, label, icon: Icon }) => {
              const selected = tab.path === next;
              const itemTheme = pageThemes[next] ?? pageThemes['/'];
              return (
                <Pressable
                  key={next}
                  accessibilityRole="tab"
                  accessibilityLabel={label}
                  accessibilityState={{ selected }}
                  onPress={() => open(next)}
                  style={({ pressed }) => [
                    s.navItem,
                    selected && { backgroundColor: itemTheme.soft, borderColor: itemTheme.border, borderWidth: 1 },
                    pressed && !selected && { opacity: 0.72 },
                  ]}
                >
                  <Icon
                    color={selected ? itemTheme.accent : colors.inkMuted}
                    size={21}
                    strokeWidth={selected ? 2.4 : 1.8}
                  />
                  <Text style={[s.navText, selected && { color: itemTheme.accent, fontWeight: '800' }]}>{label}</Text>
                </Pressable>
              );
            })}
          </View>
        </View>
      ) : null}
      <PaymentModal
        key={payingInvoice ? `pay-${payingInvoice.id}` : 'pay-closed'}
        visible={Boolean(payingInvoice)}
        invoice={payingInvoice}
        roomCode={payingInvoice ? room(payingInvoice) : ''}
        busy={busy}
        onClose={() => { if (!busy) setPayingInvoice(null); }}
        onConfirm={handlePayInvoice}
        onCreateMomo={(invoice) => tenantApi.invoices.createMomo(token, invoice.id)}
        onQueryMomo={handleQueryMomo}
      />
      {children}
    </SafeAreaView>
  );
}

export default RentalHome;
