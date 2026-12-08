// Tenant API endpoints, grouped by feature to match Laravel routes/api.php.
import { Platform } from 'react-native';
import { httpRequest } from '../http-client';

const endpoint = (path) => `/api/v1/tenant/${path}`;
const get = (path, token, query) => httpRequest('GET', endpoint(path), { token, query });
const post = (path, token, body = {}) => httpRequest('POST', endpoint(path), { token, body });

async function buildCommunityPostBody(payload) {
  const images = Array.isArray(payload.images) ? payload.images : [];
  if (!images.length) {
    const { images: _unused, ...jsonBody } = payload;
    return jsonBody;
  }

  const formData = new FormData();
  formData.append('lease_id', String(payload.lease_id));
  formData.append('kind', String(payload.kind));
  formData.append('title', String(payload.title));
  formData.append('body', String(payload.body));
  if (payload.price !== null && payload.price !== undefined && payload.price !== '') {
    formData.append('price', String(payload.price));
  }
  if (payload.item_condition) {
    formData.append('item_condition', String(payload.item_condition));
  }

  for (let index = 0; index < images.length; index += 1) {
    const asset = images[index];
    const mimeType = asset.mimeType || 'image/jpeg';
    const ext = mimeType.includes('png') ? 'png' : mimeType.includes('webp') ? 'webp' : 'jpg';
    const filename = asset.fileName || `product-${index + 1}.${ext}`;

    if (Platform.OS === 'web') {
      if (asset.file) {
        formData.append('images[]', asset.file, filename);
      } else {
        const blob = await (await fetch(asset.uri)).blob();
        formData.append('images[]', blob, filename);
      }
    } else {
      formData.append('images[]', {
        uri: asset.uri,
        name: filename,
        type: mimeType,
      });
    }
  }

  return formData;
}

export const tenantApi = {
  auth: {
    login: (credentials) => post('login', undefined, credentials),
    logout: (token) => post('logout', token),
  },
  overview: {
    get: (token, page = 1) => get('overview', token, { page: String(page) }),
  },
  invoices: {
    pay: (token, id, payload) => post(`invoices/${id}/pay`, token, payload),
  },
  repairs: {
    create: (token, payload) => post('repairs', token, payload),
  },
  leaseRequests: {
    create: (token, payload) => post('lease-requests', token, payload),
  },
  parcels: {
    create: (token, payload) => post('parcels', token, payload),
    claim: (token, id) => post(`parcels/${id}/claim`, token),
    complete: (token, id) => post(`parcels/${id}/complete`, token),
  },
  community: {
    createPost: async (token, payload) => {
      const body = await buildCommunityPostBody(payload);
      return httpRequest('POST', endpoint('community-posts'), { token, body });
    },
    joinPost: (token, id) => post(`community-posts/${id}/join`, token),
    closePost: (token, id) => post(`community-posts/${id}/close`, token),
  },
};
