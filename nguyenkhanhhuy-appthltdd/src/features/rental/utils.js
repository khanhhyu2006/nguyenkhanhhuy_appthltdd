// Hàm định dạng ngày tháng và số tiền dùng chung cho các màn hình thuê trọ.
export const money = (value) => Number(value).toLocaleString('vi-VN') + ' ₫';
export const date = (value) => value?.slice(0, 10).split('-').reverse().join('/') ?? '—';

export function formatIsoToDisplayDate(value) {
  const match = String(value ?? '').trim().match(/^(\d{4})-(\d{2})-(\d{2})/);
  if (!match) return '';
  return `${match[3]}/${match[2]}/${match[1]}`;
}

export function formatDateInput(raw) {
  const text = String(raw ?? '').trim();
  const isoMatch = text.match(/^(\d{4})-(\d{2})-(\d{2})$/);
  if (isoMatch) return `${isoMatch[3]}/${isoMatch[2]}/${isoMatch[1]}`;

  const digits = text.replace(/\D/g, '').slice(0, 8);
  if (digits.length <= 2) return digits;
  if (digits.length <= 4) return `${digits.slice(0, 2)}/${digits.slice(2)}`;
  return `${digits.slice(0, 2)}/${digits.slice(2, 4)}/${digits.slice(4)}`;
}

export function parseDisplayDateToIso(value) {
  const match = String(value ?? '').trim().match(/^(\d{2})[/-](\d{2})[/-](\d{4})$/);
  if (!match) return null;

  const day = Number(match[1]);
  const month = Number(match[2]);
  const year = Number(match[3]);
  if (year < 1900 || year > 2100 || month < 1 || month > 12 || day < 1 || day > 31) return null;

  const utc = new Date(Date.UTC(year, month - 1, day));
  if (utc.getUTCFullYear() !== year || utc.getUTCMonth() !== month - 1 || utc.getUTCDate() !== day) return null;

  return `${String(year).padStart(4, '0')}-${String(month).padStart(2, '0')}-${String(day).padStart(2, '0')}`;
}
export const status = (invoice, today) => invoice.paid_at
  ? 'Đã thu'
  : invoice.payment_status === 'pending_confirmation'
    ? 'Chờ chủ trọ xác nhận'
    : invoice.due_on < today
      ? 'Quá hạn'
      : 'Chưa thu';
export const dateKey = (value) => [value.getFullYear(), String(value.getMonth() + 1).padStart(2, '0'), String(value.getDate()).padStart(2, '0')].join('-');
export const offsetDate = (days) => { const value = new Date(); value.setDate(value.getDate() + days); return dateKey(value); };
export const offsetMonth = (months) => { const value = new Date(); value.setDate(1); value.setMonth(value.getMonth() + months); return dateKey(value).slice(0, 7); };

export function splitInvoice(invoice, days) {
  const totalDays = days.reduce((sum, day) => sum + day, 0);
  const variableCost = Number(invoice.total) - Number(invoice.rent);
  const exact = days.map((day) => Number(invoice.rent) / days.length + variableCost * day / totalDays);
  const shares = exact.map(Math.floor);
  const remaining = Number(invoice.total) - shares.reduce((sum, share) => sum + share, 0);
  exact.map((amount, index) => ({ index, remainder: amount - shares[index] }))
    .sort((a, b) => b.remainder - a.remainder).slice(0, remaining)
    .forEach(({ index }) => { shares[index] += 1; });
  return shares;
}

