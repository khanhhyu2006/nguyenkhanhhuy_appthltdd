// Shared HTTP client for the Laravel tenant API.
import { Platform } from 'react-native';

const server = process.env.EXPO_PUBLIC_RENTAL_API_URL || (Platform.OS === 'android' ? 'http://10.0.2.2:8766' : 'http://127.0.0.1:8766');
export async function request(path, token, body) {
  const response = await fetch(server.replace(/\/+$/, '') + '/api/v1/tenant/' + path, {
    method: body ? 'POST' : 'GET',
    headers: { Accept: 'application/json', 'Content-Type': 'application/json', ...(token ? { Authorization: 'Bearer ' + token } : {}) },
    body: body ? JSON.stringify(body) : undefined,
  });
  const payload = response.status === 204 ? null : await response.json();
  if (!response.ok) throw Object.assign(new Error(payload?.message || 'Không thể tải dữ liệu.'), { status: response.status });
  return payload;
}

