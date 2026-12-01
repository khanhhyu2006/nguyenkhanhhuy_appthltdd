import { createContext, useContext, useEffect, useState } from 'react';
import { Image, Platform } from 'react-native';
import { SvgUri } from 'react-native-svg';

const LogoContext = createContext(new Map());
const normalize = (name) => name.normalize('NFKC').trim().toLowerCase().replace(/\s+/g, ' ');
const endpoint = process.env.EXPO_PUBLIC_BILLTRACK_API_URL?.trim() ||
  (Platform.OS === 'android' ? 'http://10.0.2.2:8766' : 'http://127.0.0.1:8766');

export function ServiceLogoProvider({ children }) {
  const [logos, setLogos] = useState(() => new Map());

  useEffect(() => {
    const controller = new AbortController();
    const timeout = setTimeout(() => controller.abort(), 5000);

    async function load() {
      try {
        const response = await fetch(endpoint.replace(/\/+$/, '') + '/api/v1/catalog/logos', { signal: controller.signal });
        if (!response.ok) return;
        const result = await response.json();
        if (!Array.isArray(result.data) || controller.signal.aborted) return;
        const next = new Map();
        for (const service of result.data) {
          if (typeof service?.name === 'string' && typeof service.logo_url === 'string' && /^https?:\/\//i.test(service.logo_url)) {
            next.set(normalize(service.name), service.logo_url);
          }
        }
        setLogos(next);
      } catch {
        // The existing service marks remain available when the server is offline.
      } finally {
        clearTimeout(timeout);
      }
    }

    void load();
    return () => {
      controller.abort();
      clearTimeout(timeout);
    };
  }, []);

  return <LogoContext.Provider value={logos}>{children}</LogoContext.Provider>;
}

export function ServiceLogo({ name, fallback }) {
  const uri = useContext(LogoContext).get(normalize(name));
  const [failed, setFailed] = useState(null);

  if (!uri || failed === uri) return fallback;

  const onError = () => setFailed(uri);
  if (Platform.OS !== 'web' && /\.svg(?:[?#]|$)/i.test(uri)) {
    return <SvgUri width={24} height={24} uri={uri} onError={onError} />;
  }

  return <Image source={{ uri }} style={{ width: 24, height: 24 }} resizeMode="contain" onError={onError} />;
}
