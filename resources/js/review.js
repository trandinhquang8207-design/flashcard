import $ from 'jquery';

// Lọc nhanh bảng Thẻ cần ôn theo chip hoặc ô thống kê trên trang Ôn tập
$(function () {
    const $root = $('[data-fc-review]');
    if (!$root.length) return;

    const $chips = $root.find('[data-review-chip]');
    const $stats = $root.find('[data-review-filter]');
    const $rows = $root.find('[data-review-row]');
    const $empty = $root.find('[data-review-empty]');
    const $caption = $root.find('[data-review-caption]');
    const totalDue = Number($caption.data('total-due')) || $rows.length;

    function applyFilter(type) {
        $chips.each(function () {
            const active = $(this).data('review-chip') === type;
            $(this).toggleClass('is-active', active).attr('aria-pressed', String(active));
        });

        $stats.each(function () {
            const $btn = $(this);
            const active = $btn.data('review-filter') === type;
            const $hint = $btn.find('.fc-review-stat__hint');
            $btn.toggleClass('is-active', active).attr('aria-pressed', String(active));
            $hint.text(active ? 'Đang lọc ✓' : $hint.data('default-hint'));
        });

        let visible = 0;
        $rows.each(function () {
            const show = type === 'all' || $(this).data('review-row') === type;
            $(this).prop('hidden', !show);
            if (show) visible++;
        });

        $empty.prop('hidden', visible > 0);
        const total = type === 'all' ? totalDue : visible;
        $caption.text(`Hiển thị ${visible}/${total} thẻ cần ôn · Tự động ưu tiên thẻ quá hạn lâu nhất lên trước.`);
    }

    $chips.on('click', function () {
        applyFilter($(this).data('review-chip'));
    });

    $stats.on('click', function () {
        const target = $(this).data('review-filter');
        const current = $chips.filter('.is-active').data('review-chip');
        applyFilter(current === target ? 'all' : target);
    });
});
