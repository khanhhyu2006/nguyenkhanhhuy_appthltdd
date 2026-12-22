// EXPO_PUBLIC_RENTAL_API_URL is embedded into the app bundle at build time.
// Set it to a reachable server URL for real devices and APK builds.
import { Platform } from 'react-native';

const fallbackHost = Platform.OS === 'android' ? 'http://10.0.2.2:8000' : 'http://127.0.0.1:8000';
const configuredApiUrl = (process.env.EXPO_PUBLIC_RENTAL_API_URL || '').trim();
export const apiBaseUrl = (configuredApiUrl || fallbackHost).replace(/\/+$/, '');

export function resolveAssetUrl(url) {
  if (!url || typeof url !== 'string') return '';
  if (/^(https?:|data:|file:|blob:|content:)/i.test(url)) return url;
  return `${apiBaseUrl}${url.startsWith('/') ? '' : '/'}${url}`;
}

export class ApiError extends Error {
  constructor(message, status, payload) {
    super(message);
    this.name = 'ApiError';
    this.status = status;
    this.payload = payload;
  }
}

export async function httpRequest(method, path, { token, body, query } = {}) {
  const queryString = query ? '?' + new URLSearchParams(query).toString() : '';
  const isFormData = typeof FormData !== 'undefined' && body instanceof FormData;
  let response;
  try {
    response = await fetch(`${apiBaseUrl}${path}${queryString}`, {
      method,
      headers: {
        Accept: 'application/json',
        ...(body !== undefined && !isFormData ? { 'Content-Type': 'application/json' } : {}),
        ...(token ? { Authorization: `Bearer ${token}` } : {}),
      },
      body: body === undefined ? undefined : isFormData ? body : JSON.stringify(body),
    });
  } catch (cause) {
    const error = new TypeError('Không kết nối được máy chủ Laravel.');
    error.cause = cause;
    throw error;
  }

  const text = response.status === 204 ? '' : await response.text();
  let payload = null;
  if (text) {
    try { payload = JSON.parse(text); }
    catch { payload = { message: text }; }
  }
  if (!response.ok) {
    const firstFieldError = payload?.errors
      ? Object.values(payload.errors).flat().find((item) => typeof item === 'string' && item.trim())
      : null;
    const message = firstFieldError || payload?.message || `Yêu cầu API thất bại (${response.status}).`;
    throw new ApiError(message, response.status, payload);
  }
  return payload;
}
