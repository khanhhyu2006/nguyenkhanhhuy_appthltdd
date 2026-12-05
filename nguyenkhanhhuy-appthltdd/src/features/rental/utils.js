// Formatting and date/amount helpers shared by rental screens.
export const money = (value) => Number(value).toLocaleString('vi-VN') + ' ₫';
export const date = (value) => value?.slice(0, 10).split('-').reverse().join('/') ?? '—';
export const status = (invoice, today) => invoice.paid_at ? 'Đã thu' : invoice.due_on < today ? 'Quá hạn' : 'Chưa thu';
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

