document.querySelectorAll('[data-confirm]').forEach((form) => {
    // Nếu người dùng hủy xác nhận, dừng gửi form và giữ nguyên trang.
    form.addEventListener('submit', (event) => {
        if (!window.confirm(form.dataset.confirm || 'Xóa bản ghi này?')) event.preventDefault();
    });
});
