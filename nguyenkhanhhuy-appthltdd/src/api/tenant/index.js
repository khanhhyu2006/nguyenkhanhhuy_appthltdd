// Tenant API endpoints, grouped by feature to match Laravel routes/api.php.
import { Platform } from 'react-native';
import { httpRequest } from '../http-client';

const endpoint = (path) => `/api/v1/tenant/${path}`;
const get = (path, token, query) => httpRequest('GET', endpoint(path), { token, query });
const post = (path, token, body = {}) => httpRequest('POST', endpoint(path), { token, body });
const put = (path, token, body = {}) => httpRequest('PUT', endpoint(path), { token, body });
const del = (path, token, body = {}) => httpRequest('DELETE', endpoint(path), { token, body });

const WEB_SUPPORTED_IMAGE_TYPES = new Set(['image/jpeg', 'image/png', 'image/webp']);
const MAX_SINGLE_UPLOAD_BYTES = 5 * 1024 * 1024;
const MAX_TOTAL_UPLOAD_BYTES = 7.5 * 1024 * 1024;
const TARGET_COMPRESSED_BYTES = 1_200_000;
const MAX_IMAGE_DIMENSION = 1600;

function toJpgFilename(filename) {
  const clean = (filename || 'product.jpg').replace(/\.[^.]+$/, '');
  return `${clean || 'product'}.jpg`;
}

function canvasToBlob(canvas, quality) {
  return new Promise((resolve) => {
    canvas.toBlob((blob) => resolve(blob), 'image/jpeg', quality);
  });
}

function loadWebImage(objectUrl) {
  return new Promise((resolve, reject) => {
    const Img = globalThis.Image;
    const img = new Img();
    img.onload = () => resolve(img);
    img.onerror = (err) => reject(err);
    img.src = objectUrl;
  });
}

async function compressWebImage(blob, filename) {
  const normalizedType = (blob.type || '').toLowerCase();
  if (blob.size <= TARGET_COMPRESSED_BYTES && WEB_SUPPORTED_IMAGE_TYPES.has(normalizedType)) {
    return { blob, filename };
  }

  const doc = globalThis.document;
  const UrlApi = globalThis.URL;
  if (!doc || typeof globalThis.Image === 'undefined' || !UrlApi?.createObjectURL) {
    return { blob, filename };
  }

  const objectUrl = UrlApi.createObjectURL(blob);
  try {
    const img = await loadWebImage(objectUrl);
    const width = img.naturalWidth || img.width || MAX_IMAGE_DIMENSION;
    const height = img.naturalHeight || img.height || MAX_IMAGE_DIMENSION;
    const scale = Math.min(1, MAX_IMAGE_DIMENSION / Math.max(width, height));

    const canvas = doc.createElement('canvas');
    canvas.width = Math.max(1, Math.round(width * scale));
    canvas.height = Math.max(1, Math.round(height * scale));
    const ctx = canvas.getContext('2d');
    if (!ctx) {
      return { blob, filename };
    }
    ctx.drawImage(img, 0, 0, canvas.width, canvas.height);

    let compressed = await canvasToBlob(canvas, 0.82);
    if (compressed && compressed.size > 1_500_000) {
      compressed = await canvasToBlob(canvas, 0.68);
    }
    if (!compressed) {
      return { blob, filename };
    }
    if (compressed.size >= blob.size && WEB_SUPPORTED_IMAGE_TYPES.has(normalizedType)) {
      return { blob, filename };
    }
    return { blob: compressed, filename: toJpgFilename(filename) };
  } catch {
    return { blob, filename };
  } finally {
    UrlApi.revokeObjectURL(objectUrl);
  }
}

async function appendPreparedImages(formData, images, filenamePrefix = 'photo') {
  let totalWebBytes = 0;

  for (let index = 0; index < images.length; index += 1) {
    const asset = images[index];
    const mimeType = asset.mimeType || 'image/jpeg';
    const ext = mimeType.includes('png') ? 'png' : mimeType.includes('webp') ? 'webp' : 'jpg';
    const filename = asset.fileName || `${filenamePrefix}-${index + 1}.${ext}`;

    if (Platform.OS === 'web') {
      const sourceBlob = asset.file || (await (await fetch(asset.uri)).blob());
      const prepared = await compressWebImage(sourceBlob, filename);
      if (prepared.blob.size > MAX_SINGLE_UPLOAD_BYTES) {
        throw new Error('Ảnh vượt quá 5MB sau khi nén. Vui lòng chọn ảnh nhẹ hơn.');
      }
      totalWebBytes += prepared.blob.size;
      if (totalWebBytes > MAX_TOTAL_UPLOAD_BYTES) {
        throw new Error('Tổng dung lượng ảnh quá lớn. Vui lòng chọn ảnh nhỏ hơn hoặc giảm số lượng ảnh.');
      }
      formData.append('images[]', prepared.blob, prepared.filename);
    } else {
      formData.append('images[]', {
        uri: asset.uri,
        name: filename,
        type: mimeType,
      });
    }
  }
}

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

  await appendPreparedImages(formData, images, 'product');
  return formData;
}

async function buildRepairBody(payload) {
  const images = Array.isArray(payload.images) ? payload.images : [];
  if (!images.length) {
    const { images: _unused, ...jsonBody } = payload;
    return jsonBody;
  }

  const formData = new FormData();
  formData.append('lease_id', String(payload.lease_id));
  formData.append('title', String(payload.title));
  formData.append('description', String(payload.description));
  if (payload.preferred_date) {
    formData.append('preferred_date', String(payload.preferred_date));
  }
  if (payload.preferred_time_slot) {
    formData.append('preferred_time_slot', String(payload.preferred_time_slot));
  }

  await appendPreparedImages(formData, images, 'repair');
  return formData;
}

async function appendSinglePreparedImage(formData, fieldName, asset, fallbackName) {
  if (!asset?.uri) return;
  const mimeType = asset.mimeType || 'image/jpeg';
  const ext = mimeType.includes('png') ? 'png' : mimeType.includes('webp') ? 'webp' : 'jpg';
  const filename = asset.fileName || `${fallbackName}.${ext}`;

  if (Platform.OS === 'web') {
    const sourceBlob = asset.file || (await (await fetch(asset.uri)).blob());
    const prepared = await compressWebImage(sourceBlob, filename);
    if (prepared.blob.size > MAX_SINGLE_UPLOAD_BYTES) {
      throw new Error('Ảnh CCCD vượt quá 5MB sau khi nén. Vui lòng chọn ảnh nhẹ hơn.');
    }
    formData.append(fieldName, prepared.blob, prepared.filename);
  } else {
    formData.append(fieldName, {
      uri: asset.uri,
      name: filename,
      type: mimeType,
    });
  }
}

async function buildResidenceProfileBody(payload) {
  const { cccd_front_image: frontImage, cccd_back_image: backImage, ...fields } = payload;
  if (!frontImage?.uri && !backImage?.uri) {
    return fields;
  }

  const formData = new FormData();
  Object.entries(fields).forEach(([key, value]) => {
    if (value !== null && value !== undefined && value !== '') {
      formData.append(key, String(value));
    }
  });
  await appendSinglePreparedImage(formData, 'cccd_front_image', frontImage, 'cccd-front');
  await appendSinglePreparedImage(formData, 'cccd_back_image', backImage, 'cccd-back');
  return formData;
}

export const tenantApi = {
  auth: {
    login: (credentials) => post('login', undefined, credentials),
    logout: (token) => post('logout', token),
    changePassword: (token, payload) => post('password', token, payload),
  },
  pushTokens: {
    register: (token, payload) => post('push-tokens', token, payload),
    unregister: (token, pushToken) => del('push-tokens', token, { token: pushToken }),
  },
  overview: {
    get: (token, page = 1) => get('overview', token, { page: String(page) }),
  },
  invoices: {
    pay: (token, id, payload) => post(`invoices/${id}/pay`, token, payload),
    createMomo: (token, id) => post(`invoices/${id}/momo/create`, token),
    queryMomo: (token, id, orderId) => post(`invoices/${id}/momo/query`, token, { order_id: orderId }),
  },
  repairs: {
    create: async (token, payload) => {
      const body = await buildRepairBody(payload);
      return httpRequest('POST', endpoint('repairs'), { token, body });
    },
  },
  leaseRequests: {
    create: (token, payload) => post('lease-requests', token, payload),
  },
  residenceProfiles: {
    submit: async (token, payload) => {
      const body = await buildResidenceProfileBody(payload);
      return httpRequest('POST', endpoint('residence-profiles'), { token, body });
    },
  },
  community: {
    createPost: async (token, payload) => {
      const body = await buildCommunityPostBody(payload);
      return httpRequest('POST', endpoint('community-posts'), { token, body });
    },
    updatePost: (token, id, payload) => put(`community-posts/${id}`, token, payload),
    joinPost: (token, id) => post(`community-posts/${id}/join`, token),
    closePost: (token, id) => post(`community-posts/${id}/close`, token),
    commentPost: (token, id, body) => post(`community-posts/${id}/comments`, token, { body }),
    updateComment: (token, postId, commentId, body) => put(`community-posts/${postId}/comments/${commentId}`, token, { body }),
    deleteComment: (token, postId, commentId) => del(`community-posts/${postId}/comments/${commentId}`, token),
  },
};
