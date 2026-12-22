// Xuất và chia sẻ biên lai thanh toán trực tiếp từ app bằng expo-sharing + expo-file-system (SDK 58).
import { Platform } from 'react-native';
import { paymentMethodLabels } from './config';
import { date, money } from './utils';

function escapeHtml(value) {
  return String(value ?? '')
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;');
}

export function buildReceiptHtml({ invoice, roomLabel, tenantName }) {
  const periodLabel = String(invoice.period || '').slice(0, 7);
  const isPaid = Boolean(invoice.paid_at);
  const isPending = !isPaid && invoice.payment_status === 'pending_confirmation';
  const statusLabel = isPaid
    ? 'ĐÃ THANH TOÁN'
    : isPending
      ? 'CHỜ CHỦ TRỌ XÁC NHẬN'
      : 'CHƯA THANH TOÁN';
  const statusColor = isPaid ? '#15803D' : isPending ? '#B45309' : '#B91C1C';
  const statusBg = isPaid ? '#DCFCE7' : isPending ? '#FEF3C7' : '#FEE2E2';
  const methodLabel = invoice.payment_method
    ? paymentMethodLabels[invoice.payment_method] ?? invoice.payment_method
    : '—';
  const offset = Number(invoice.deposit_offset_amount || 0);

  return `<!doctype html>
<html lang="vi">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Biên lai tiền phòng ${escapeHtml(roomLabel)} - Kỳ ${escapeHtml(periodLabel)}</title>
  <style>
    body{font-family:-apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,Arial,sans-serif;background:#f1f5f9;margin:0;padding:24px;color:#0f172a;}
    .sheet{max-width:600px;margin:0 auto;background:#fff;border:1px solid #cbd5e1;border-radius:14px;padding:28px;box-shadow:0 4px 20px rgba(15,23,42,.06);}
    .top{display:flex;justify-content:space-between;align-items:flex-start;gap:12px;border-bottom:2px solid #1e3a8a;padding-bottom:16px;margin-bottom:18px;}
    h1{font-size:20px;margin:0 0 4px;color:#1e3a8a;}
    .sub{font-size:13px;color:#475569;margin:0;}
    .badge{display:inline-block;padding:6px 12px;border-radius:999px;font-size:11px;font-weight:800;letter-spacing:.4px;color:${statusColor};background:${statusBg};}
    .meta{display:grid;grid-template-columns:1fr 1fr;gap:10px;background:#f8fafc;border-radius:10px;padding:12px 14px;margin-bottom:18px;font-size:13px;}
    .meta small{display:block;color:#64748b;font-size:11px;margin-bottom:2px;}
    table{width:100%;border-collapse:collapse;font-size:14px;margin-bottom:16px;}
    th,td{padding:10px 6px;border-bottom:1px solid #e2e8f0;text-align:left;}
    td.amt,th.amt{text-align:right;font-variant-numeric:tabular-nums;}
    tr.total td{font-size:16px;font-weight:800;color:#1e3a8a;border-top:2px solid #1e3a8a;border-bottom:none;padding-top:14px;}
    .note{font-size:12px;color:#475569;background:#f8fafc;padding:10px 12px;border-radius:8px;margin-top:10px;}
    .footer{text-align:center;color:#94a3b8;font-size:11px;margin-top:20px;}
  </style>
</head>
<body>
  <div class="sheet">
    <div class="top">
      <div>
        <h1>BIÊN LAI TIỀN PHÒNG</h1>
        <p class="sub">Ứng dụng Quản lý phòng trọ · Mã phiếu #${escapeHtml(invoice.id)}</p>
      </div>
      <span class="badge">${statusLabel}</span>
    </div>
    <div class="meta">
      <div><small>Phòng thuê</small><strong>${escapeHtml(roomLabel)}</strong></div>
      <div><small>Người thuê</small><strong>${escapeHtml(tenantName || 'Cư dân')}</strong></div>
      <div><small>Kỳ thanh toán</small><strong>${escapeHtml(periodLabel)}</strong></div>
      <div><small>Hạn thanh toán</small><strong>${escapeHtml(date(invoice.due_on))}</strong></div>
      ${isPaid ? `<div><small>Ngày thu</small><strong>${escapeHtml(date(invoice.paid_at))}</strong></div>` : ''}
      ${invoice.payment_method ? `<div><small>Hình thức</small><strong>${escapeHtml(methodLabel)}</strong></div>` : ''}
      ${invoice.payment_reference ? `<div style="grid-column:1/-1;"><small>Mã giao dịch</small><strong>${escapeHtml(invoice.payment_reference)}</strong></div>` : ''}
    </div>
    <table>
      <thead><tr><th>Khoản mục</th><th class="amt">Số tiền</th></tr></thead>
      <tbody>
        <tr><td>Tiền thuê phòng</td><td class="amt">${escapeHtml(money(invoice.rent))}</td></tr>
        <tr><td>Tiền điện (${escapeHtml(invoice.electricity)} kWh)</td><td class="amt">${escapeHtml(money(invoice.electricity_cost))}</td></tr>
        <tr><td>Tiền nước (${escapeHtml(invoice.water)} m³)</td><td class="amt">${escapeHtml(money(invoice.water_cost))}</td></tr>
        <tr><td>Phí dịch vụ</td><td class="amt">${escapeHtml(money(invoice.service_cost))}</td></tr>
        ${offset > 0 ? `<tr><td style="color:#15803d;">Đã cấn trừ từ tiền cọc</td><td class="amt" style="color:#15803d;">-${escapeHtml(money(offset))}</td></tr>` : ''}
        <tr class="total"><td>Tổng cộng</td><td class="amt">${escapeHtml(money(invoice.total))}</td></tr>
      </tbody>
    </table>
    ${invoice.payment_note ? `<div class="note"><strong>Ghi chú:</strong> ${escapeHtml(invoice.payment_note)}</div>` : ''}
    <div class="footer">Biên lai được xuất trực tiếp từ ứng dụng Quản lý phòng trọ.</div>
  </div>
</body>
</html>`;
}

export async function shareInvoiceReceipt({ invoice, roomLabel, tenantName }) {
  const safePeriod = String(invoice.period || '').slice(0, 7).replace(/[^\d-]/g, '');
  const filename = `bien-lai-phong-${invoice.id}-${safePeriod || 'ky'}.html`;
  const html = buildReceiptHtml({ invoice, roomLabel, tenantName });

  if (Platform.OS === 'web') {
    const blob = new Blob([html], { type: 'text/html;charset=utf-8' });
    const url = URL.createObjectURL(blob);
    const link = document.createElement('a');
    link.href = url;
    link.download = filename;
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);
    URL.revokeObjectURL(url);
    return { shared: true, mode: 'download', message: `Đã tải biên lai ${filename}.` };
  }

  const [{ File, Paths }, Sharing] = await Promise.all([
    import('expo-file-system'),
    import('expo-sharing'),
  ]);

  const file = new File(Paths.cache, filename);
  file.create({ overwrite: true });
  await file.write(html);

  const canShare = await Sharing.isAvailableAsync();
  if (!canShare) {
    throw new Error('Thiết bị chưa hỗ trợ chia sẻ tệp.');
  }

  await Sharing.shareAsync(file.uri, {
    mimeType: 'text/html',
    dialogTitle: `Chia sẻ biên lai kỳ ${safePeriod}`,
    UTI: 'public.html',
  });

  return { shared: true, mode: 'share', message: 'Đã mở hộp chia sẻ biên lai.' };
}
