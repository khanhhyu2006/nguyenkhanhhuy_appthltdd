// Thông báo đẩy (expo-notifications) + đồng bộ local notification khi phát hiện hóa đơn/thanh toán/bảo trì mới.
import AsyncStorage from '@react-native-async-storage/async-storage';
import Constants from 'expo-constants';
import { Platform } from 'react-native';

const SNAPSHOT_KEY_PREFIX = 'nha-tro.notif-snapshot.v1.';
const CHANNEL_ID = 'rental-alerts';

let notificationsModule = null;
let handlerConfigured = false;

function getNotifications() {
  if (Platform.OS === 'web') return null;
  if (!notificationsModule) {
    notificationsModule = require('expo-notifications');
  }
  return notificationsModule;
}

function ensureHandler() {
  if (handlerConfigured || Platform.OS === 'web') return;
  const Notifications = getNotifications();
  if (!Notifications) return;
  Notifications.setNotificationHandler({
    handleNotification: async () => ({
      shouldShowBanner: true,
      shouldShowList: true,
      shouldPlaySound: true,
      shouldSetBadge: false,
    }),
  });
  handlerConfigured = true;
}

export async function registerForPushNotificationsAsync() {
  if (Platform.OS === 'web') {
    return { supported: false, granted: false, token: null, reason: 'web' };
  }

  const Notifications = getNotifications();
  ensureHandler();

  if (Platform.OS === 'android') {
    await Notifications.setNotificationChannelAsync(CHANNEL_ID, {
      name: 'Cảnh báo nhà trọ',
      importance: Notifications.AndroidImportance.HIGH,
      sound: 'default',
      vibrationPattern: [0, 200, 120, 200],
      lightColor: '#1E3A8A',
    });
  }

  const current = await Notifications.getPermissionsAsync();
  let status = current.status;
  if (status !== 'granted') {
    const requested = await Notifications.requestPermissionsAsync();
    status = requested.status;
  }

  if (status !== 'granted') {
    return { supported: true, granted: false, token: null, reason: 'denied' };
  }

  let expoPushToken = null;
  try {
    const projectId =
      Constants?.expoConfig?.extra?.eas?.projectId ||
      Constants?.easConfig?.projectId ||
      undefined;
    const tokenResult = projectId
      ? await Notifications.getExpoPushTokenAsync({ projectId })
      : await Notifications.getExpoPushTokenAsync();
    expoPushToken = tokenResult?.data || null;
  } catch {
    // Thiết bị giả lập hoặc bản dev chưa có projectId vẫn dùng được thông báo cục bộ.
    expoPushToken = null;
  }

  return {
    supported: true,
    granted: true,
    token: expoPushToken,
    platform: Platform.OS === 'ios' ? 'ios' : 'android',
  };
}

export async function presentLocalNotification({ title, body, data = {} }) {
  if (Platform.OS === 'web') return false;
  const Notifications = getNotifications();
  ensureHandler();
  try {
    const perm = await Notifications.getPermissionsAsync();
    if (perm.status !== 'granted') return false;
    await Notifications.scheduleNotificationAsync({
      content: {
        title,
        body,
        sound: 'default',
        data,
      },
      trigger: null,
    });
    return true;
  } catch {
    return false;
  }
}

export async function sendTestNotification() {
  return presentLocalNotification({
    title: 'Quản lý phòng trọ',
    body: 'Thông báo đẩy đang hoạt động tốt trên thiết bị của bạn.',
    data: { route: '/thong-bao', type: 'test' },
  });
}

export async function syncOverviewNotifications(userId, overview) {
  if (!userId || !overview) return;
  const key = `${SNAPSHOT_KEY_PREFIX}${userId}`;
  const invoices = overview.invoices?.data ?? [];
  const repairs = overview.repairs ?? [];

  const nextSnapshot = {
    invoices: Object.fromEntries(invoices.map((inv) => [String(inv.id), inv.paid_at ? 'paid' : (inv.payment_status || 'unpaid')])),
    repairs: Object.fromEntries(repairs.map((rep) => [String(rep.id), rep.status])),
  };

  try {
    const raw = await AsyncStorage.getItem(key);
    await AsyncStorage.setItem(key, JSON.stringify(nextSnapshot));
    if (!raw || Platform.OS === 'web') return;

    const prev = JSON.parse(raw);
    const prevInvoices = prev?.invoices ?? {};
    const prevRepairs = prev?.repairs ?? {};

    for (const inv of invoices) {
      const id = String(inv.id);
      const currState = nextSnapshot.invoices[id];
      const prevState = prevInvoices[id];
      if (!prevState) {
        await presentLocalNotification({
          title: `Hóa đơn tháng mới · Kỳ ${String(inv.period || '').slice(0, 7)}`,
          body: `Tổng phải thanh toán: ${Number(inv.total || 0).toLocaleString('vi-VN')} ₫.`,
          data: { route: '/tai-chinh', type: 'invoice_created', invoice_id: inv.id },
        });
      } else if (prevState !== 'paid' && currState === 'paid') {
        await presentLocalNotification({
          title: `Đã xác nhận thanh toán · Kỳ ${String(inv.period || '').slice(0, 7)}`,
          body: 'Chủ trọ đã xác nhận nhận tiền phiếu thu của bạn.',
          data: { route: '/tai-chinh', type: 'invoice_paid', invoice_id: inv.id },
        });
      }
    }

    const repairLabels = {
      accepted: 'Chủ trọ đã tiếp nhận',
      scheduled: 'Đã hẹn lịch sửa chữa',
      completed: 'Đã hoàn tất sửa chữa',
    };
    for (const rep of repairs) {
      const id = String(rep.id);
      const prevStatus = prevRepairs[id];
      if (prevStatus && prevStatus !== rep.status && repairLabels[rep.status]) {
        await presentLocalNotification({
          title: 'Cập nhật tiến độ sửa chữa',
          body: `"${rep.title}": ${repairLabels[rep.status]}.`,
          data: { route: '/thong-bao', type: 'repair_updated', repair_id: rep.id },
        });
      }
    }
  } catch {
    // Không chặn luồng tải overview nếu bộ nhớ cục bộ gặp lỗi.
  }
}

export function subscribeNotificationResponses(onOpenRoute) {
  if (Platform.OS === 'web') return () => {};
  const Notifications = getNotifications();
  ensureHandler();
  const sub = Notifications.addNotificationResponseReceivedListener((response) => {
    const route = response?.notification?.request?.content?.data?.route;
    if (typeof route === 'string' && route.startsWith('/')) {
      onOpenRoute?.(route);
    }
  });
  return () => sub.remove();
}
