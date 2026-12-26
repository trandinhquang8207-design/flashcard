// ==========================================
// IT FLASHCARD - AUTH
// Hiện và ẩn mật khẩu
// ==========================================

document.querySelectorAll('.eye').forEach(button => {

    // Xác định ô mật khẩu tương ứng.
    const field = document.getElementById(
        button.getAttribute('aria-controls')
    );

    if (!field) {
        return;
    }

    // Xử lý sự kiện bấm vào biểu tượng mắt.
    button.addEventListener('click', () => {

        const reveal = field.type === 'password';

        // Chuyển đổi trạng thái hiển thị.
        field.type = reveal
            ? 'text'
            : 'password';

        // Cập nhật trạng thái biểu tượng.
        button.setAttribute(
            'aria-pressed',
            String(reveal)
        );

    });

});