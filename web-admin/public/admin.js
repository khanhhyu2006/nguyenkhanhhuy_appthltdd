document.querySelectorAll('[data-confirm]').forEach((form) => {
    // Nếu người dùng hủy xác nhận, dừng gửi form và giữ nguyên trang.
    form.addEventListener('submit', (event) => {
        if (!window.confirm(form.dataset.confirm || 'Xóa bản ghi này?')) event.preventDefault();
    });
});

// Tự động cập nhật bảng tạm tính phiếu thanh toán (giá phòng + điện + nước + dịch vụ).
document.querySelectorAll('[data-invoice-form]').forEach((form) => {
    const formatVnd = (value) => `${Number(value || 0).toLocaleString('vi-VN')} ₫`;
    const leaseSelect = form.querySelector('select[name="lease_id"]');
    const electricInput = form.querySelector('input[name="electricity"]');
    const waterInput = form.querySelector('input[name="water"]');
    const serviceInput = form.querySelector('input[name="service_cost"]');

    const rentInput = form.querySelector('[data-preview-rent-input]');
    const rentEl = form.querySelector('[data-preview-rent]');
    const electricLabelEl = form.querySelector('[data-preview-electric-label]');
    const electricEl = form.querySelector('[data-preview-electric]');
    const waterLabelEl = form.querySelector('[data-preview-water-label]');
    const waterEl = form.querySelector('[data-preview-water]');
    const serviceEl = form.querySelector('[data-preview-service]');
    const totalEl = form.querySelector('[data-preview-total]');

    const updatePreview = () => {
        const option = leaseSelect?.selectedOptions?.[0];
        const rent = Math.max(0, parseInt(option?.dataset.rent || '0', 10) || 0);
        const electricRate = Math.max(0, parseInt(option?.dataset.electricityRate || '0', 10) || 0);
        const waterRate = Math.max(0, parseInt(option?.dataset.waterRate || '0', 10) || 0);
        const electricity = Math.max(0, parseInt(electricInput?.value || '0', 10) || 0);
        const water = Math.max(0, parseInt(waterInput?.value || '0', 10) || 0);
        const service = Math.max(0, parseInt(serviceInput?.value || '0', 10) || 0);

        const electricCost = electricity * electricRate;
        const waterCost = water * waterRate;
        const total = rent + electricCost + waterCost + service;

        if (rentInput) rentInput.value = formatVnd(rent);
        if (rentEl) rentEl.textContent = formatVnd(rent);
        if (electricLabelEl) electricLabelEl.textContent = `Tiền điện (${electricity} kWh × ${formatVnd(electricRate)})`;
        if (electricEl) electricEl.textContent = formatVnd(electricCost);
        if (waterLabelEl) waterLabelEl.textContent = `Tiền nước (${water} m³ × ${formatVnd(waterRate)})`;
        if (waterEl) waterEl.textContent = formatVnd(waterCost);
        if (serviceEl) serviceEl.textContent = formatVnd(service);
        if (totalEl) totalEl.textContent = formatVnd(total);
    };

    [leaseSelect, electricInput, waterInput, serviceInput].forEach((field) => {
        if (!field) return;
        field.addEventListener('change', updatePreview);
        field.addEventListener('input', updatePreview);
    });

    updatePreview();
});
