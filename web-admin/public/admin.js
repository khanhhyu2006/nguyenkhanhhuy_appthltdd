document.querySelectorAll('[data-confirm]').forEach((form) => {
    // Nếu người dùng hủy xác nhận, dừng gửi form và giữ nguyên trang.
    form.addEventListener('submit', (event) => {
        if (!window.confirm(form.dataset.confirm || 'Xóa bản ghi này?')) event.preventDefault();
    });
});

// Tính ngày hết hạn hợp đồng từ ngày bắt đầu và thời hạn 3, 6 hoặc 12 tháng.
document.querySelectorAll('[data-lease-term-form]').forEach((form) => {
    const startsOn = form.querySelector('input[name="starts_on"]');
    const endsOn = form.querySelector('[data-lease-ends-on]');
    const term = form.querySelector('[data-lease-term]');
    const hint = form.querySelector('[data-lease-term-hint]');
    if (!startsOn || !endsOn || !term) return;

    const calculateEndDate = () => {
        const months = Number(term.value);
        if (![3, 6, 12].includes(months) || !startsOn.value) {
            if (hint) hint.textContent = 'Bạn có thể tự chọn ngày kết thúc theo thỏa thuận trong hợp đồng.';
            return;
        }

        const [year, month, day] = startsOn.value.split('-').map(Number);
        const targetMonth = month - 1 + months;
        const targetYear = year + Math.floor(targetMonth / 12);
        const normalizedMonth = targetMonth % 12;
        const lastDay = new Date(Date.UTC(targetYear, normalizedMonth + 1, 0)).getUTCDate();
        const endDate = new Date(Date.UTC(targetYear, normalizedMonth, Math.min(day, lastDay)));
        endDate.setUTCDate(endDate.getUTCDate() - 1);
        endsOn.value = endDate.toISOString().slice(0, 10);

        if (hint) {
            const label = months === 12 ? '1 năm' : `${months} tháng`;
            hint.textContent = `Hợp đồng ${label}, từ ${startsOn.value.split('-').reverse().join('/')} đến ${endsOn.value.split('-').reverse().join('/')}.`;
        }
    };

    term.addEventListener('change', calculateEndDate);
    startsOn.addEventListener('change', calculateEndDate);
    endsOn.addEventListener('change', () => {
        if (term.value !== 'custom') {
            term.value = 'custom';
            if (hint) hint.textContent = 'Bạn đã tự chỉnh ngày kết thúc; hợp đồng sẽ lưu theo ngày đã chọn.';
        }
    });
    if (term.value !== 'custom') calculateEndDate();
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

// Tính tạm tính cho từng hàng và tổng cộng khi chốt chỉ số điện/nước hàng loạt.
document.querySelectorAll('[data-batch-invoice-form]').forEach((form) => {
    const formatVnd = (value) => `${Number(value || 0).toLocaleString('vi-VN')} ₫`;
    const rows = Array.from(form.querySelectorAll('[data-batch-row]'));
    const selectedCountEl = form.querySelector('[data-batch-selected-count]');
    const grandTotalEl = form.querySelector('[data-batch-grand-total]');
    const submitBtn = form.querySelector('[data-batch-submit]');
    const panel = form.closest('section') || document;
    const selectAllBtn = panel.querySelector('[data-batch-select-all]');
    const clearAllBtn = panel.querySelector('[data-batch-clear-all]');

    const recalculate = () => {
        let selectedCount = 0;
        let grandTotal = 0;

        rows.forEach((row) => {
            const checkbox = row.querySelector('[data-batch-checkbox]');
            if (!checkbox || checkbox.disabled) return;

            const rent = Math.max(0, parseInt(row.dataset.rent || '0', 10) || 0);
            const electricityRate = Math.max(0, parseInt(row.dataset.electricityRate || '0', 10) || 0);
            const waterRate = Math.max(0, parseInt(row.dataset.waterRate || '0', 10) || 0);
            const electricity = Math.max(0, parseInt(row.querySelector('[data-batch-electricity]')?.value || '0', 10) || 0);
            const water = Math.max(0, parseInt(row.querySelector('[data-batch-water]')?.value || '0', 10) || 0);
            const service = Math.max(0, parseInt(row.querySelector('[data-batch-service]')?.value || '0', 10) || 0);

            const electricityCost = electricity * electricityRate;
            const waterCost = water * waterRate;
            const rowTotal = rent + electricityCost + waterCost + service;

            const totalEl = row.querySelector('[data-batch-row-total]');
            const breakdownEl = row.querySelector('[data-batch-row-breakdown]');
            if (totalEl) totalEl.textContent = formatVnd(rowTotal);
            if (breakdownEl) {
                breakdownEl.textContent = `Điện ${formatVnd(electricityCost)} · Nước ${formatVnd(waterCost)}`;
            }

            if (checkbox.checked) {
                selectedCount += 1;
                grandTotal += rowTotal;
            }
        });

        if (selectedCountEl) selectedCountEl.textContent = String(selectedCount);
        if (grandTotalEl) grandTotalEl.textContent = formatVnd(grandTotal);
        if (submitBtn) submitBtn.disabled = selectedCount === 0;
    };

    rows.forEach((row) => {
        const checkbox = row.querySelector('[data-batch-checkbox]');
        const inputs = row.querySelectorAll('[data-batch-electricity], [data-batch-water], [data-batch-service]');
        checkbox?.addEventListener('change', recalculate);
        inputs.forEach((input) => {
            input.addEventListener('input', recalculate);
            input.addEventListener('change', recalculate);
        });
    });

    selectAllBtn?.addEventListener('click', () => {
        rows.forEach((row) => {
            const checkbox = row.querySelector('[data-batch-checkbox]');
            if (checkbox && !checkbox.disabled) checkbox.checked = true;
        });
        recalculate();
    });

    clearAllBtn?.addEventListener('click', () => {
        rows.forEach((row) => {
            const checkbox = row.querySelector('[data-batch-checkbox]');
            if (checkbox && !checkbox.disabled) checkbox.checked = false;
        });
        recalculate();
    });

    recalculate();
});

// Nút kích hoạt in phiếu thu trên trang chi tiết bản in.
document.querySelectorAll('[data-print-button]').forEach((button) => {
    button.addEventListener('click', () => window.print());
});

// Tự động tính bảng quyết toán trả phòng (đối chiếu tiền cọc vs công nợ & chi phí phát sinh).
document.querySelectorAll('[data-checkout-form]').forEach((form) => {
    const formatVnd = (value) => `${Number(value || 0).toLocaleString('vi-VN')} ₫`;
    const depositBalance = Math.max(0, parseInt(form.dataset.depositBalance || '0', 10) || 0);
    const unpaidTotal = Math.max(0, parseInt(form.dataset.unpaidTotal || '0', 10) || 0);
    const electricRate = Math.max(0, parseInt(form.dataset.electricityRate || '0', 10) || 0);
    const waterRate = Math.max(0, parseInt(form.dataset.waterRate || '0', 10) || 0);

    const electricInput = form.querySelector('input[name="final_electricity"]');
    const waterInput = form.querySelector('input[name="final_water"]');
    const cleaningInput = form.querySelector('input[name="cleaning_fee"]');
    const damageInput = form.querySelector('input[name="damage_fee"]');

    const extrasEl = form.querySelector('[data-co-extras]');
    const refundEl = form.querySelector('[data-co-refund]');
    const owesEl = form.querySelector('[data-co-owes]');

    const updateCheckout = () => {
        const electricity = Math.max(0, parseInt(electricInput?.value || '0', 10) || 0);
        const water = Math.max(0, parseInt(waterInput?.value || '0', 10) || 0);
        const cleaning = Math.max(0, parseInt(cleaningInput?.value || '0', 10) || 0);
        const damage = Math.max(0, parseInt(damageInput?.value || '0', 10) || 0);

        const extras = electricity * electricRate + water * waterRate + cleaning + damage;
        const totalDeductions = unpaidTotal + extras;
        const refund = Math.max(0, depositBalance - totalDeductions);
        const owes = Math.max(0, totalDeductions - depositBalance);

        if (extrasEl) extrasEl.textContent = `-${formatVnd(extras)}`;
        if (refundEl) refundEl.textContent = formatVnd(refund);
        if (owesEl) owesEl.textContent = formatVnd(owes);
    };

    [electricInput, waterInput, cleaningInput, damageInput].forEach((field) => {
        if (!field) return;
        field.addEventListener('input', updateCheckout);
        field.addEventListener('change', updateCheckout);
    });

    updateCheckout();
});

// Bộ lọc nhanh tức thì theo từ khóa, dãy trọ và trạng thái cho các bảng danh sách lớn.
document.querySelectorAll('[data-table-filter]').forEach((container) => {
    const rows = Array.from(container.querySelectorAll('[data-filter-row]'));
    const searchInput = container.querySelector('[data-filter-search]');
    const buildingSelect = container.querySelector('[data-filter-building]');
    const statusButtons = Array.from(container.querySelectorAll('[data-filter-status]'));
    const countEl = container.querySelector('[data-filter-count]');
    let activeStatus = 'all';

    const params = new URLSearchParams(window.location.search);
    const initialFilter = params.get('filter');
    if (initialFilter && statusButtons.some((btn) => btn.dataset.filterStatus === initialFilter)) {
        activeStatus = initialFilter;
    }

    const syncButtons = () => {
        statusButtons.forEach((btn) => {
            btn.classList.toggle('is-active', btn.dataset.filterStatus === activeStatus);
        });
    };

    const applyFilter = () => {
        const keyword = (searchInput?.value || '').trim().toLowerCase();
        const building = buildingSelect?.value || '';
        let visible = 0;

        rows.forEach((row) => {
            const rowStatus = row.dataset.status || '';
            const rowBuilding = row.dataset.building || '';
            const text = (row.textContent || '').toLowerCase();

            const matchStatus = activeStatus === 'all'
                || (activeStatus === 'unpaid' ? (rowStatus === 'unpaid' || rowStatus === 'overdue') : rowStatus === activeStatus);
            const matchBuilding = !building || rowBuilding === building;
            const matchKeyword = !keyword || text.includes(keyword);

            const show = matchStatus && matchBuilding && matchKeyword;
            row.hidden = !show;
            if (show) visible += 1;
        });

        if (countEl) {
            countEl.textContent = rows.length ? `Đang hiện ${visible}/${rows.length} dòng` : '';
        }
    };

    statusButtons.forEach((btn) => {
        btn.addEventListener('click', () => {
            activeStatus = btn.dataset.filterStatus || 'all';
            syncButtons();
            applyFilter();
        });
    });

    searchInput?.addEventListener('input', applyFilter);
    buildingSelect?.addEventListener('change', applyFilter);

    syncButtons();
    applyFilter();
});
