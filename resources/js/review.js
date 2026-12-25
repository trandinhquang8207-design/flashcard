import $ from 'jquery';

$(function () {

    // 1. Xác định trang Ôn tập.
    const $root = $('[data-fc-review]');

    if (!$root.length) {
        return;
    }


    // 2. Các thành phần giao diện.
    const $chips = $root.find('[data-review-chip]');

    const $stats = $root.find('[data-review-filter]');

    const $rows = $root.find('[data-review-row]');

    const $scroll = $root.find('[data-review-scroll]');

    const $start = $root.find('[data-review-start]');


    // Số dòng hiển thị ban đầu.
    const MAX_ROWS = 5;


    // Số thẻ thực tế của bộ lọc hiện tại.
    let currentCount = 0;


    // 3. Tính chiều cao của 5 thẻ đầu tiên.
    function updateTableHeight() {

        if (!$scroll.length) {
            return;
        }

        // Lấy toàn bộ dòng thuộc bộ lọc hiện tại.
        const $visibleRows = $rows.filter(function () {

            return !this.hidden;

        });


        // Có tối đa 5 thẻ thì hiển thị vừa đủ.
        if ($visibleRows.length <= MAX_ROWS) {

            $scroll.css('max-height', 'none');

            return;
        }


        // Lấy chiều cao tiêu đề bảng.
        const headerHeight =
            $scroll.find('thead').outerHeight() || 0;


        // Chỉ tính chiều cao 5 dòng đầu tiên.
        let rowsHeight = 0;

        $visibleRows
            .slice(0, MAX_ROWS)
            .each(function () {

                rowsHeight += $(this).outerHeight();

            });


        // Giới hạn chiều cao khung.
        $scroll.css(
            'max-height',
            Math.ceil(headerHeight + rowsHeight) + 'px'
        );

    }


    // 4. Cập nhật đường dẫn Ôn thêm thẻ.
    function updateStartButton(type) {

        if (!$start.length) {
            return;
        }

        const baseUrl = $start.attr('data-review-url');

        if (!baseUrl) {
            return;
        }

        const url = new URL(
            baseUrl,
            window.location.origin
        );

        url.searchParams.set('filter', type);

        $start.attr('href', url.toString());

    }


    // 5. Xử lý bộ lọc.
    function applyFilter(type) {

        const allowedFilters = [
            'all',
            'overdue',
            'today',
        ];

        if (!allowedFilters.includes(type)) {
            type = 'all';
        }


        // Cập nhật trạng thái các nút lọc.
        $chips.each(function () {

            const active =
                $(this).data('review-chip') === type;

            $(this)
                .toggleClass('is-active', active)
                .attr('aria-pressed', String(active));

        });


        // Đồng bộ các ô thống kê phía trên.
        $stats.each(function () {

            const $btn = $(this);

            const active =
                $btn.data('review-filter') === type;

            const $hint =
                $btn.find('.fc-review-stat__hint');

            $btn
                .toggleClass('is-active', active)
                .attr('aria-pressed', String(active));

            $hint.text(
                active
                    ? 'Đang lọc ✓'
                    : $hint.data('default-hint')
            );

        });


        // Lọc toàn bộ dữ liệu.
        currentCount = 0;

        $rows.each(function () {

            const rowType =
                $(this).data('review-row');

            const show =
                type === 'all' || rowType === type;

            $(this).prop('hidden', !show);

            if (show) {

                currentCount++;

            }

        });


        // Khi chuyển bộ lọc, cuộn về đầu.
        $scroll.scrollTop(0);


        // Cập nhật chiều cao hiển thị.
        updateTableHeight();


        // Cập nhật đường dẫn phiên ôn.
        updateStartButton(type);

    }


    // 6. Bấm bộ lọc của bảng.
    $chips.on('click', function () {

        applyFilter(
            $(this).data('review-chip')
        );

    });


    // 7. Bấm ô thống kê phía trên.
    $stats.on('click', function () {

        const target =
            $(this).data('review-filter');

        const current =
            $chips.filter('.is-active')
                .data('review-chip');

        applyFilter(
            current === target ? 'all' : target
        );

    });


    // 8. Nếu mục đang chọn trống,
    // giữ nguyên trang và bộ lọc hiện tại.
    $start.on('click', function (event) {

        if (currentCount === 0) {

            event.preventDefault();

        }

    });


    // 9. Tính lại chiều cao khi thay đổi màn hình.
    $(window).on('resize', updateTableHeight);


    // 10. Tính lại khi font tải xong.
    if (document.fonts) {

        document.fonts.ready.then(updateTableHeight);

    }


    // 11. Mặc định hiển thị toàn bộ thẻ.
    applyFilter('all');

});