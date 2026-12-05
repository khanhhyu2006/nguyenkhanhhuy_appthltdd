// Tenant API endpoints, grouped by feature to match routes/api.php.
import { httpRequest } from '../http-client';

const endpoint = (path) => `/api/v1/tenant/${path}`;
const get = (path, token, query) => httpRequest('GET', endpoint(path), { token, query });
const post = (path, token, body = {}) => httpRequest('POST', endpoint(path), { token, body });

export const tenantApi = {
  auth: {
    login: (credentials) => post('login', undefined, credentials),
    logout: (token) => post('logout', token),
  },
  overview: {
    get: (token, page = 1) => get('overview', token, { page: String(page) }),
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
    createPost: (token, payload) => post('community-posts', token, payload),
    joinPost: (token, id) => post(`community-posts/${id}/join`, token),
    closePost: (token, id) => post(`community-posts/${id}/close`, token),
  },
};
