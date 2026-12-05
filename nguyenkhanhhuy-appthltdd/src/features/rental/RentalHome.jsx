// App shell: keeps tenant navigation and connects each route to its page section.
import { usePathname, router } from 'expo-router';
import { Bell, Building2, PackageCheck } from 'lucide-react-native';
import AsyncStorage from '@react-native-async-storage/async-storage';
import { useEffect, useState } from 'react';
import { Pressable, ScrollView, Text, TextInput, View } from 'react-native';
import { SafeAreaView } from 'react-native-safe-area-context';
import { tenantApi } from '../../api/tenant';
import Action from './components/Action';
import { tabs, fees, DEMO_EMAIL, DEMO_PASSWORD, repairStatus } from './config';
import { demoOverview } from './data/demo-overview';
import { date, money, status, splitInvoice } from './utils';
import s from './styles';

const SESSION_KEY = 'nha-tro.tenant-session.v1';

export function RentalHome({ children }) {
  const path = usePathname();
  const [email, setEmail] = useState('');
  const [password, setPassword] = useState('');
  const [token, setToken] = useState('');
  const [sessionReady, setSessionReady] = useState(false);
  const [offlineDemo, setOfflineDemo] = useState(false);
  const [data, setData] = useState(null);
  const [error, setError] = useState('');
  const [busy, setBusy] = useState(false);
  const [fee, setFee] = useState(null);
  const [repairLease, setRepairLease] = useState(null);
  const [repairTitle, setRepairTitle] = useState('');
  const [repairDescription, setRepairDescription] = useState('');
  const [roommates, setRoommates] = useState('');
  const [daysPresent, setDaysPresent] = useState('');
  const [leaseRequestType, setLeaseRequestType] = useState('renew');
  const [leaseRequestDate, setLeaseRequestDate] = useState('');
  const [leaseRequestNote, setLeaseRequestNote] = useState('');
  const [communityLeaseId, setCommunityLeaseId] = useState(null);
  const [parcelDescription, setParcelDescription] = useState('');
  const [communityKind, setCommunityKind] = useState('group_buy');
  const [communityTitle, setCommunityTitle] = useState('');
  const [communityBody, setCommunityBody] = useState('');
  const [communityPrice, setCommunityPrice] = useState('');

  // Restore the tenant session after a browser/app reload. Network failures do
  // not erase a valid local session; only an expired/revoked token does.
  useEffect(() => {
    let active = true;
    async function restoreSession() {
      try {
        const saved = await AsyncStorage.getItem(SESSION_KEY);
        if (!saved) return;
        const session = JSON.parse(saved);
        if (typeof session.token !== 'string' || !session.token) {
          await AsyncStorage.removeItem(SESSION_KEY);
          return;
        }
        if (!active) return;
        setEmail(session.email || '');
        setToken(session.token);
        setOfflineDemo(Boolean(session.offlineDemo));
        if (session.offlineDemo) {
          setData(demoOverview());
          return;
        }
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
            setError(failure instanceof TypeError ? 'Không kết nối được máy chủ Laravel. Phiên đăng nhập vẫn được giữ.' : failure.message);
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
  const tab = tabs.find((item) => item.path === path) ?? { path, label: path === '/thong-bao' ? 'Thông báo' : 'Trang chủ' };

  async function run(action) {
    setBusy(true);
    setError('');
    try { await action(); }
    catch (failure) {
      if (failure.status === 401) {
        await AsyncStorage.removeItem(SESSION_KEY);
        setToken(''); setData(null); setOfflineDemo(false);
      }
      setError(failure instanceof TypeError ? 'Không kết nối được máy chủ Laravel.' : failure.message);
    } finally { setBusy(false); }
  }

  const refreshOverview = async (page = 1) => setData(await tenantApi.overview.get(token, page));
  const load = (page = 1) => offlineDemo ? Promise.resolve() : run(() => refreshOverview(page));
  const open = (next, selectedFee = null) => {
    setFee(selectedFee);
    if (path !== next) router.replace(next);
  };
  const page = data?.invoices;
  const invoices = page?.data ?? [];
  const alerts = data?.alerts ?? [];
  const hasNotifications = alerts.length > 0 || (data?.usage_alerts?.length ?? 0) > 0;
  const latest = data?.latest_invoice;
  const days = daysPresent.trim().split(/\s+/).map(Number);
  const canSplitByDays = /^[0-9]+(\s+[0-9]+)+$/.test(daysPresent.trim())
    && days.length === Number(roommates) && days.every((day) => day <= 31)
    && days.some((day) => day > 0);
  const shares = latest && canSplitByDays ? splitInvoice(latest, days) : [];
  const activeLeases = data?.leases.filter((lease) => lease.starts_on <= data.today && lease.ends_on >= data.today) ?? [];
  const selectedLease = activeLeases.find((lease) => lease.id === repairLease) ?? activeLeases[0];
  const communityLease = activeLeases.find((lease) => lease.id === communityLeaseId) ?? activeLeases[0];
  const endingSoon = activeLeases.filter((lease) => (Date.parse(lease.ends_on) - Date.parse(data.today)) / 86400000 <= 45);
  const room = (invoice) => data.leases.find((lease) => lease.id === invoice.lease_id)?.code;

  return <SafeAreaView style={s.page}>
    <View style={s.header}><Building2 size={24} color="#286353" /><Text style={s.brand}>Nhà Trọ</Text>
      {token ? <>
        <Pressable accessibilityRole="button" accessibilityLabel="Mở thông báo" onPress={() => open('/thong-bao')} style={s.notificationButton}>
          <Bell size={21} color="#286353" />
          {hasNotifications ? <View style={s.notificationDot} /> : null}
        </Pressable>
        <Action label="Cập nhật" disabled={busy} soft onPress={() => load(page?.current_page)} />
      </> : null}
    </View>
    <ScrollView key={token ? path : 'login'} keyboardShouldPersistTaps="handled" contentContainerStyle={s.content}>
      <Text accessibilityRole="header" style={s.title}>{token ? tab.label : 'Cổng người thuê'}</Text>
      {error ? <Text accessibilityRole="alert" style={s.error}>{error}</Text> : null}
      {offlineDemo ? <Text style={s.demoBanner}>Chế độ demo offline · dữ liệu và thay đổi chỉ lưu tạm trên màn hình này.</Text> : null}
      {busy ? <Text style={s.muted}>Đang cập nhật…</Text> : null}
      {!sessionReady ? <Text style={s.muted}>Đang khôi phục phiên đăng nhập…</Text> : !token ? <View style={s.card}>
        <Text style={s.heading}>Đăng nhập</Text>
        <TextInput style={s.input} accessibilityLabel="Email" placeholder="Email người thuê" keyboardType="email-address" autoCapitalize="none" value={email} onChangeText={setEmail} />
        <TextInput style={s.input} accessibilityLabel="Mật khẩu" placeholder="Mật khẩu" secureTextEntry value={password} onChangeText={setPassword} />
        <Action label="Đăng nhập" disabled={busy || !email.trim() || !password} onPress={() => run(async () => {
          let session;
          try {
            session = await tenantApi.auth.login({ email: email.trim(), password });
          } catch (failure) {
            if (!(failure instanceof TypeError) || email.trim().toLowerCase() !== DEMO_EMAIL || password !== DEMO_PASSWORD) throw failure;
            await AsyncStorage.setItem(SESSION_KEY, JSON.stringify({ token: 'offline-demo', email: email.trim(), offlineDemo: true }));
            setOfflineDemo(true);
            setToken('offline-demo');
            setPassword('');
            open('/');
            setData(demoOverview());
            return;
          }
          await AsyncStorage.setItem(SESSION_KEY, JSON.stringify({ token: session.token, email: email.trim(), offlineDemo: false }));
          setOfflineDemo(false);
          setToken(session.token);
          setPassword('');
          open('/');
          setData(await tenantApi.overview.get(session.token));
        })} />
      </View> : data ? <>
        {/* Home: rent summary and room details. */}
        {tab.path === '/' ? <>
          <View style={s.hero}><Text style={s.heroText}>Xin chào, {data.name}</Text>
            <Text style={s.heroTitle}>{latest ? money(latest.total) : 'Chưa có phiếu thu'}</Text>
            {latest ? <Text style={s.heroText}>Kỳ mới nhất · {status(latest, data.today)} · Hạn {date(latest.due_on)}</Text> : null}
          </View>
          <Text style={s.heading}>Khoản phí kỳ mới nhất</Text>
          <View style={s.grid}>{fees.map(([key, label, backgroundColor]) => <Pressable key={key}
            accessibilityRole="button" onPress={() => open('/danh-muc', key)} style={[s.tile, { backgroundColor }]}>
            <Text style={s.muted}>{label}</Text><Text style={s.heading}>{latest ? money(latest[key]) : '—'}</Text>
          </Pressable>)}</View>
          <Text style={s.heading}>Phòng của tôi</Text>
          <Action label="Báo hỏng và theo dõi sửa chữa" onPress={() => open('/thong-bao')} />
          <View style={s.card}>{data.leases.length ? data.leases.map((lease) => <Text key={lease.id} style={s.muted}>{lease.building} · {lease.code} · đến {date(lease.ends_on)}</Text>) : <Text style={s.muted}>Chủ trọ chưa liên kết hợp đồng với tài khoản này.</Text>}</View>
        </> : null}
        {/* Bills: usage split calculator, filters, and invoice history. */}
        {tab.path === '/danh-muc' ? <>
          {latest ? <View style={s.card}>
            <Text style={s.heading}>Chia đều phiếu thu kỳ mới nhất</Text>
            <TextInput style={s.input} accessibilityLabel="Số người ở ghép" placeholder="Số người ở ghép" keyboardType="number-pad" maxLength={2} value={roommates} onChangeText={setRoommates} />
            {/^[1-9][0-9]?$/.test(roommates) && Number(roommates) >= 2 ? <Text style={s.muted}>
              {money(Math.floor(Number(latest.total) / Number(roommates)))} mỗi người
              {Number(latest.total) % Number(roommates) ? ' · Còn ' + money(Number(latest.total) % Number(roommates)) + ' để phân bổ' : ''}
            </Text> : null}
            <TextInput style={s.input} accessibilityLabel="Số ngày ở của từng người" placeholder="Ví dụ: 30 25 15" maxLength={100} value={daysPresent} onChangeText={setDaysPresent} />
            <Text style={s.muted}>Nhập số ngày ở của từng người, cách nhau bằng dấu cách. Tiền phòng chia đều, điện nước và dịch vụ chia theo số ngày ở.</Text>
            {daysPresent.trim() && !canSplitByDays ? <Text style={s.error}>Nhập đúng số người, mỗi người từ 0 đến 31 ngày và ít nhất một người có ngày ở.</Text> : null}
            {shares.map((share, index) => <View key={index} style={s.line}><Text style={s.muted}>Người {index + 1} · {days[index]} ngày</Text><Text style={s.heading}>{money(share)}</Text></View>)}
          </View> : null}
          <View style={s.grid}><Action soft={fee !== null} label="Tất cả" onPress={() => setFee(null)} />
            {fees.map(([key, label]) => <Action key={key} soft={fee !== key} label={label} onPress={() => setFee(key)} />)}
          </View>
          {invoices.length ? invoices.map((invoice) => <View key={invoice.id} style={s.card}>
            <Text style={s.heading}>{room(invoice)} · {invoice.period.slice(0, 7)}</Text>
            <Text style={s.muted}>Hạn {date(invoice.due_on)} · {status(invoice, data.today)}</Text>
            {fees.filter(([key]) => !fee || key === fee).map(([key, label]) => <View key={key} style={s.line}>
              <Text style={s.muted}>{label}{key === 'electricity_cost' ? ' · ' + invoice.electricity + ' kWh' : key === 'water_cost' ? ' · ' + invoice.water + ' m³' : ''}</Text>
              <Text style={s.heading}>{money(invoice[key])}</Text>
            </View>)}
            {!fee ? <Text style={s.heading}>Tổng {money(invoice.total)}</Text> : null}
          </View>) : <Text style={s.muted}>Chưa có phiếu thu.</Text>}
          <View style={s.grid}>
            {page.current_page > 1 ? <Action label="Trang trước" disabled={busy} onPress={() => load(page.current_page - 1)} /> : null}
            {page.current_page < page.last_page ? <Action label="Trang sau" disabled={busy} onPress={() => load(page.current_page + 1)} /> : null}
          </View>
        </> : null}
        {/* Community: parcel help, group-buy, marketplace, and reviewed roommate posts. */}
        {tab.path === '/cong-dong' ? <>
          <View style={[s.hero, s.communityHero]}>
            <Text style={s.heroTitle}>Cư dân gần nhau, giúp nhau tiện hơn</Text>
            <Text style={s.heroText}>Bài viết chỉ chia sẻ trong cùng dãy thuộc chủ trọ của bạn. Không đăng số điện thoại, mật khẩu, địa chỉ riêng hoặc thông tin thanh toán công khai.</Text>
          </View>
          {activeLeases.length ? <View style={s.card}>
            <Text style={s.heading}>Dãy trọ đang tham gia</Text>
            <View style={s.grid}>{activeLeases.map((lease) => <Action key={lease.id} label={lease.building + ' · ' + lease.code}
              soft={communityLease?.id !== lease.id} onPress={() => setCommunityLeaseId(lease.id)} />)}</View>
          </View> : <View style={s.notice}><Text style={s.heading}>Chưa có dãy trọ hoạt động</Text><Text style={s.muted}>Bạn cần hợp đồng đang hiệu lực để xem và đăng tin trong cộng đồng.</Text></View>}
          {communityLease ? <>
            <View style={[s.card, s.parcelCard]}>
              <View style={s.inlineHeading}><PackageCheck color="#155E75" size={23} /><Text style={s.heading}>Nhờ nhận hộ đồ</Text></View>
              <Text style={s.muted}>Gửi lời nhờ cư dân cùng dãy. Không dùng tính năng này cho hàng có giá trị cao hoặc cần chia sẻ mã OTP.</Text>
              <TextInput style={s.input} accessibilityLabel="Mô tả gói hàng" placeholder="Ví dụ: gói hàng nhỏ, không COD" maxLength={240} value={parcelDescription} onChangeText={setParcelDescription} />
              <Action label="Nhờ nhận hộ" disabled={busy || !parcelDescription.trim()} onPress={() => run(async () => {
                const description = parcelDescription.trim();
                if (offlineDemo) {
                  setData((current) => ({ ...current, parcel_requests: [{ id: Date.now(), description, status: 'open', author_id: -1, author_name: 'Bạn', room_code: communityLease.code }, ...current.parcel_requests] }));
                } else {
                  await tenantApi.parcels.create(token, { lease_id: communityLease.id, description });
                  await refreshOverview();
                }
                setParcelDescription('');
              })} />
            </View>
            {(data.parcel_requests ?? []).map((parcel) => <View key={'parcel-' + parcel.id} style={s.card}>
              <View style={s.inlineHeading}><PackageCheck color="#155E75" size={21} /><Text style={s.heading}>{parcel.description}</Text></View>
              <Text style={s.muted}>{parcel.author_id === data.user_id ? 'Lời nhờ của bạn' : 'Cư dân cùng dãy'} · {parcel.status === 'open' ? 'Đang tìm người nhận' : parcel.status === 'claimed' ? 'Đã có người nhận' : 'Đã giao đồ'}</Text>
              {parcel.helper_id !== null && parcel.helper_id !== undefined ? <Text style={s.muted}>Một cư dân cùng dãy đã nhận hộ</Text> : null}
              {parcel.status === 'open' && parcel.author_id !== data.user_id ? <Action label="Mình nhận hộ" onPress={() => run(async () => {
                if (offlineDemo) setData((current) => ({ ...current, parcel_requests: current.parcel_requests.map((item) => item.id === parcel.id ? { ...item, status: 'claimed', helper_id: -1, helper_name: 'Bạn' } : item) }));
                else { await tenantApi.parcels.claim(token, parcel.id); await refreshOverview(); }
              })} /> : null}
              {parcel.status === 'claimed' && (parcel.author_id === data.user_id || parcel.helper_id === data.user_id) ? <Action label="Xác nhận đã giao" soft onPress={() => run(async () => {
                if (offlineDemo) setData((current) => ({ ...current, parcel_requests: current.parcel_requests.map((item) => item.id === parcel.id ? { ...item, status: 'completed' } : item) }));
                else { await tenantApi.parcels.complete(token, parcel.id); await refreshOverview(); }
              })} /> : null}
            </View>)}
            <View style={[s.card, s.postCard]}>
              <Text style={s.heading}>Chia sẻ với dãy trọ</Text>
              <View style={s.grid}>{[
                ['group_buy', 'Gom đơn'], ['market', 'Thanh lý'], ['roommate', 'Tìm người ở ghép'], ['sublease', 'Xin sang nhượng'],
              ].map(([kind, label]) => <Action key={kind} label={label} soft={communityKind !== kind} onPress={() => setCommunityKind(kind)} />)}</View>
              <TextInput style={s.input} accessibilityLabel="Tiêu đề tin cộng đồng" placeholder="Tiêu đề" maxLength={150} value={communityTitle} onChangeText={setCommunityTitle} />
              <TextInput style={[s.input, s.multiline]} accessibilityLabel="Nội dung tin cộng đồng" placeholder="Mô tả rõ ràng, lịch sự; không đăng dữ liệu riêng tư" multiline maxLength={3000} value={communityBody} onChangeText={setCommunityBody} />
              {communityKind === 'market' || communityKind === 'group_buy' ? <TextInput style={s.input} accessibilityLabel="Giá tham khảo" placeholder="Giá tham khảo (đ, không bắt buộc)" keyboardType="number-pad" maxLength={10} value={communityPrice} onChangeText={(value) => setCommunityPrice(value.replace(/\D/g, ''))} /> : null}
              {(communityKind === 'roommate' || communityKind === 'sublease') ? <Text style={s.noticeText}>Tin này sẽ chờ chủ trọ duyệt. Duyệt tin không tự thay đổi hợp đồng hoặc thay thế việc chủ trọ đồng ý.</Text> : null}
              <Action label={communityKind === 'roommate' || communityKind === 'sublease' ? 'Gửi chủ trọ duyệt' : 'Đăng tin'} disabled={busy || !communityTitle.trim() || !communityBody.trim()} onPress={() => run(async () => {
                const isModerated = communityKind === 'roommate' || communityKind === 'sublease';
                const newPost = { id: Date.now(), kind: communityKind, title: communityTitle.trim(), body: communityBody.trim(), price: communityPrice ? Number(communityPrice) : null, status: isModerated ? 'pending' : 'active', author_id: offlineDemo ? -1 : null, author_name: 'Bạn', room_code: communityLease.code };
                if (offlineDemo) setData((current) => ({ ...current, community_posts: [newPost, ...current.community_posts] }));
                else { await tenantApi.community.createPost(token, { lease_id: communityLease.id, kind: communityKind, title: communityTitle.trim(), body: communityBody.trim(), price: communityPrice ? Number(communityPrice) : null }); await refreshOverview(); }
                setCommunityTitle(''); setCommunityBody(''); setCommunityPrice('');
              })} />
            </View>
            <Text style={s.heading}>Bài viết trong dãy</Text>
            {(data.community_posts ?? []).map((post) => <View key={'post-' + post.id} style={[s.card, s.postItem]}>
              <View style={s.line}><Text style={s.kindBadge}>{({ group_buy: 'Gom đơn', market: 'Thanh lý', roommate: 'Ở ghép', sublease: 'Sang nhượng' })[post.kind]}</Text>
                <Text style={post.status === 'pending' ? s.pendingBadge : post.status === 'rejected' ? s.error : s.muted}>{({ pending: 'Chờ duyệt', active: 'Đang hiển thị', rejected: 'Bị từ chối', closed: 'Đã đóng' })[post.status]}</Text></View>
              <Text style={s.heading}>{post.title}</Text><Text style={s.muted}>{post.body}</Text>
              {post.price !== null && post.price !== undefined ? <Text style={s.price}>Giá tham khảo: {money(post.price)}</Text> : null}
              {['roommate', 'sublease'].includes(post.kind) ? <Text style={s.rentDetails}>Giá áp dụng cho phòng người đăng: phòng {money(post.room_rent)} · điện {money(post.electricity_rate)}/kWh · nước {money(post.water_rate)}/m³. Vui lòng xác nhận lại với chủ trọ trước khi thỏa thuận.</Text> : null}
              {post.moderation_note ? <Text style={s.error}>Chủ trọ góp ý: {post.moderation_note}</Text> : null}
              <Text style={s.muted}>{post.participants_count ?? 0} cư dân quan tâm</Text>
              <Text style={s.muted}>{post.author_id === data.user_id ? 'Tin của bạn' : 'Đăng bởi cư dân cùng dãy'}</Text>
              {post.status === 'active' && post.author_id !== data.user_id && !post.joined_by_me ? <Action label={post.kind === 'group_buy' ? 'Đăng ký cùng đơn' : 'Tôi quan tâm'} soft onPress={() => run(async () => {
                if (offlineDemo) setData((current) => ({ ...current, community_posts: current.community_posts.map((item) => item.id === post.id ? { ...item, joined_by_me: true, participants_count: (item.participants_count ?? 0) + 1 } : item) }));
                else { await tenantApi.community.joinPost(token, post.id); await refreshOverview(); }
              })} /> : null}
              {post.joined_by_me ? <Text style={s.selected}>Bạn đã đăng ký quan tâm</Text> : null}
              {(post.status === 'active' || post.status === 'pending') && post.author_id === data.user_id ? <Action label="Đóng tin" soft onPress={() => run(async () => {
                if (offlineDemo) setData((current) => ({ ...current, community_posts: current.community_posts.map((item) => item.id === post.id ? { ...item, status: 'closed' } : item) }));
                else { await tenantApi.community.closePost(token, post.id); await refreshOverview(); }
              })} /> : null}
            </View>)}
            {!(data.community_posts ?? []).length ? <Text style={s.muted}>Chưa có bài đăng trong dãy này.</Text> : null}
          </> : null}
        </> : null}
        {/* Notices: consumption alerts, repairs, and upcoming invoices. */}
        {tab.path === '/thong-bao' ? <>
          {endingSoon.map((lease) => <View key={lease.id} style={s.card}>
            <Text style={s.heading}>Phòng {lease.code} sắp hết hợp đồng</Text><Text style={s.muted}>Ngày kết thúc {date(lease.ends_on)}</Text>
          </View>)}
          {(data.usage_alerts ?? []).map((alert) => <View key={alert.label} style={s.card}>
            <Text style={s.heading}>{alert.label} tăng {alert.percent}% so với trung bình 3 kỳ trước</Text>
          </View>)}
          <View style={s.card}>
            <Text style={s.heading}>Báo hỏng</Text>
            {selectedLease ? <>
              <View style={s.grid}>{activeLeases.map((lease) => <Action key={lease.id} label={lease.building + ' · ' + lease.code} soft={selectedLease.id !== lease.id} onPress={() => setRepairLease(lease.id)} />)}</View>
              <TextInput style={s.input} accessibilityLabel="Thiết bị cần sửa" placeholder="Ví dụ: Vòi nước bị rò" maxLength={120} value={repairTitle} onChangeText={setRepairTitle} />
              <TextInput style={s.input} accessibilityLabel="Mô tả sự cố" placeholder="Mô tả sự cố" multiline maxLength={1000} value={repairDescription} onChangeText={setRepairDescription} />
              <Action label="Gửi báo hỏng" disabled={busy || !repairTitle.trim() || !repairDescription.trim()} onPress={() => run(async () => {
                if (offlineDemo) {
                  setData((current) => ({ ...current, repairs: [{ id: Date.now(), title: repairTitle.trim(), description: repairDescription.trim(), status: 'submitted', created_at: current.today }, ...current.repairs] }));
                  setRepairTitle('');
                  setRepairDescription('');
                  return;
                }
                await tenantApi.repairs.create(token, { lease_id: selectedLease.id, title: repairTitle.trim(), description: repairDescription.trim() });
                setRepairTitle('');
                setRepairDescription('');
                await refreshOverview();
              })} />
            </> : <Text style={s.muted}>Bạn cần có hợp đồng đang hiệu lực để báo hỏng.</Text>}
          </View>
          {(data.repairs ?? []).map((repair) => <View key={repair.id} style={s.card}>
            <Text style={s.heading}>{repair.title} · {repairStatus[repair.status]}</Text>
            <Text style={s.muted}>{repair.description} · {date(repair.created_at)}</Text>
          </View>)}
          <Text style={s.muted}>Các phiếu quá hạn hoặc đến hạn trong 7 ngày.</Text>
          {alerts.length ? alerts.map((invoice) => <View key={invoice.id} style={s.card}>
            <Text style={invoice.due_on < data.today ? s.error : s.heading}>{status(invoice, data.today)} · {room(invoice)}</Text>
            <Text style={s.muted}>{money(invoice.total)} · Hạn {date(invoice.due_on)}</Text>
          </View>) : <View style={s.card}><Text style={s.muted}>Hiện chưa có phiếu cần nhắc.</Text></View>}
        </> : null}
        {/* Profile: lease summary, room guide, and contract requests. */}
        {tab.path === '/ca-nhan' ? <>
          <View style={s.card}><Text style={s.heading}>{data.name}</Text><Text style={s.muted}>{email}</Text></View>
          <Text style={s.heading}>Hợp đồng thuê</Text>
          {data.leases.length ? data.leases.map((lease) => <View style={s.card} key={lease.id}>
            <Text style={s.heading}>{lease.building} · {lease.code}</Text>
            <Text style={s.muted}>{date(lease.starts_on)} – {date(lease.ends_on)}</Text>
            <Text style={s.muted}>Tiền cọc {money(lease.deposit)}</Text>
          </View>) : <Text style={s.muted}>Chưa có hợp đồng liên kết.</Text>}
          {activeLeases.map((lease) => <View style={s.card} key={'guide-' + lease.id}>
            <Text style={s.heading}>Sổ tay phòng · {lease.building} {lease.code}</Text>
            <Text style={s.muted}>Wi-Fi: {lease.wifi_name || 'Chủ trọ chưa cập nhật'}</Text>
            {lease.wifi_password ? <Text selectable style={s.muted}>Mật khẩu: {lease.wifi_password}</Text> : null}
            {lease.emergency_contact_name || lease.emergency_phone ? <Text style={s.muted}>
              Liên hệ khẩn cấp: {lease.emergency_contact_name || 'Ban quản lý'}{lease.emergency_phone ? ' · ' + lease.emergency_phone : ''}
            </Text> : <Text style={s.muted}>Chưa có số liên hệ khẩn cấp.</Text>}
            {lease.fire_safety_notes ? <View style={s.notice}><Text style={s.heading}>An toàn & PCCC</Text><Text style={s.muted}>{lease.fire_safety_notes}</Text></View> : null}
            {lease.house_rules ? <View style={s.notice}><Text style={s.heading}>Nội quy khu trọ</Text><Text style={s.muted}>{lease.house_rules}</Text></View> : null}
            {!lease.wifi_name && !lease.emergency_phone && !lease.fire_safety_notes && !lease.house_rules
              ? <Text style={s.muted}>Chủ trọ chưa thêm hướng dẫn cho phòng này.</Text> : null}
          </View>)}
          {selectedLease ? <View style={s.card}>
            <Text style={s.heading}>Kế hoạch hợp đồng</Text>
            <Text style={s.muted}>Gửi chủ trọ ngày bạn muốn gia hạn hoặc dự kiến chuyển đi. Đây là yêu cầu trao đổi, chưa tự thay đổi hợp đồng.</Text>
            <View style={s.grid}>
              <Action label="Xin gia hạn" soft={leaseRequestType !== 'renew'} onPress={() => setLeaseRequestType('renew')} />
              <Action label="Báo dự kiến trả phòng" soft={leaseRequestType !== 'move_out'} onPress={() => setLeaseRequestType('move_out')} />
            </View>
            <TextInput style={s.input} accessibilityLabel="Ngày dự kiến" placeholder="Ngày dự kiến (YYYY-MM-DD)" maxLength={10} value={leaseRequestDate} onChangeText={setLeaseRequestDate} />
            <TextInput style={s.input} accessibilityLabel="Ghi chú cho chủ trọ" placeholder="Ghi chú thêm (không bắt buộc)" multiline maxLength={1000} value={leaseRequestNote} onChangeText={setLeaseRequestNote} />
            <Action label="Gửi yêu cầu" disabled={busy || !/^\d{4}-\d{2}-\d{2}$/.test(leaseRequestDate)} onPress={() => run(async () => {
              if (offlineDemo) {
                setData((current) => ({ ...current, lease_requests: [{ id: Date.now(), lease_id: selectedLease.id, request_type: leaseRequestType, requested_date: leaseRequestDate, note: leaseRequestNote.trim(), status: 'pending', owner_reply: null }, ...current.lease_requests] }));
                setLeaseRequestNote('');
                return;
              }
              await tenantApi.leaseRequests.create(token, { lease_id: selectedLease.id, request_type: leaseRequestType, requested_date: leaseRequestDate, note: leaseRequestNote.trim() || null });
              setLeaseRequestNote('');
              await refreshOverview();
            })} />
            {(data.lease_requests ?? []).map((item) => <View style={s.notice} key={item.id}>
              <Text style={s.heading}>{item.request_type === 'renew' ? 'Xin gia hạn' : 'Báo trả phòng'} · {date(item.requested_date)}</Text>
              <Text style={s.muted}>Trạng thái: {item.status === 'pending' ? 'Đang chờ chủ trọ' : item.status === 'accepted' ? 'Đã đồng ý' : 'Chưa được chấp thuận'}</Text>
              {item.owner_reply ? <Text style={s.muted}>Phản hồi: {item.owner_reply}</Text> : null}
            </View>)}
          </View> : null}
          <Action label="Đăng xuất" disabled={busy} onPress={() => run(async () => {
            try { if (!offlineDemo) await tenantApi.auth.logout(token); }
            finally { await AsyncStorage.removeItem(SESSION_KEY); setToken(''); setData(null); setOfflineDemo(false); open('/'); }
          })} />
        </> : null}
      </> : null}
    </ScrollView>
    {token ? <View style={s.nav}>{tabs.map(({ path: next, label, icon: Icon }) => {
      const selected = tab.path === next;
      return <Pressable key={next} accessibilityRole="tab" accessibilityState={{ selected }} onPress={() => open(next)} style={[s.navItem, selected && s.active]}>
        <Icon color={selected ? '#185745' : '#536763'} size={21} />
        <Text style={[s.navText, selected && s.selected]}>{label}</Text>
      </Pressable>;
    })}</View> : null}
    {children}
  </SafeAreaView>;
}


export default RentalHome;
