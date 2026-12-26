import $ from 'jquery';

$(function () {

    // 1. Lấy các thành phần của trang học.
    const $root = $('#fc-study');

    const $cards = $root.find('.study-card');

    // Không thực hiện nếu trang không có thẻ.
    if (!$cards.length) return;

    const $rating = $('#study-rating');

    const $buttons = $rating.find('.study-rate');


    // 2. Kiểm tra thẻ có được phép đánh giá.
    const eligible = i =>
        $cards.eq(i).attr('data-eligible') === '1';


    // Chuyển ngày YYYY-MM-DD thành DD/MM/YYYY.
    const day = iso =>
        iso.split('-').reverse().join('/');


    // 3. Tìm thẻ tiếp theo đủ điều kiện đánh giá.
    function nextEligible(from) {

        for (
            let step = 1;
            step <= $cards.length;
            step++
        ) {

            const i =
                (from + step) % $cards.length;
            if (eligible(i) && !$cards.eq(i).attr('data-error')) {
                return i;
            }
        }

        // Không còn thẻ đủ điều kiện.
        return -1;

    }


    // 4. Khởi tạo trạng thái phiên học.
    let index = Math.max(
        0,
        nextEligible(-1)
    );

    let pending = false;

    let flipped = false;

    let notice = '';

    let sessionError = '';


    // 5. Cập nhật giao diện.
    function render() {

        const $card = $cards.eq(index);

        const position = index + 1;

        const error =
            sessionError || $card.attr('data-error');

        const canRate =
            flipped && eligible(index) && !error;


        // Ẩn tất cả các thẻ.
        $cards.prop('hidden', true);

        // Hiển thị thẻ hiện tại.
        $card.prop('hidden', false);


        // Hiển thị mặt trước hoặc mặt sau.
        $card.find('[data-side="front"]')
            .prop('hidden', flipped);

        $card.find('[data-side="back"]')
            .prop('hidden', !flipped);


        // Khóa nút lật khi đang gửi AJAX.
        $card.find('.study-flip')

            .prop('disabled', pending)

            .attr(
                'aria-pressed',
                String(flipped)
            );


        // Cập nhật tên bộ thẻ.
        $('#study-deck').text(
            $card.attr('data-deck')
        );


        // Cập nhật vị trí thẻ.
        $('#study-position').text(
            'Thẻ ' + position + '/' + $cards.length
        );

        $('#study-counter').text(
            position + '/' + $cards.length
        );


        // Cập nhật thanh tiến độ.
        $('#study-progress-bar')

            .attr('aria-valuenow', position)

            .find('.progress-bar')

            .css(
                'width',
                (position / $cards.length * 100) + '%'
            );


        // Điều khiển nút thẻ trước.
        $('#study-prev').prop(
            'disabled',
            pending || index === 0
        );


        // Điều khiển nút thẻ tiếp theo.
        $('#study-next').prop(
            'disabled',
            pending || position === $cards.length
        );


        // Hiển thị khu vực đánh giá.
        $rating.prop('hidden', !canRate);

        $buttons.prop(
            'disabled',
            !canRate || pending
        );


        // Hiển thị lỗi của thẻ hiện tại.
        $('#study-error')

            .text(error || '')

            .prop('hidden', !error);


        $('#study-reload').prop(
            'hidden',
            !error
        );


        // Hiển thị nút tiếp tục học thẻ mới
        // khi đã hoàn thành các thẻ trong phiên.
        $('#study-more').prop(

            'hidden',

            !!error || nextEligible(index) >= 0

        );


        // Thông báo mặc định.
        let hint = flipped

            ? 'Chọn mức đánh giá phù hợp.'

            : 'Lật thẻ để đánh giá.';


        // Xử lý những thẻ chưa được phép đánh giá.
        if (!eligible(index)) {

            const date =
                $card.attr('data-scheduled');

            hint = $card.attr('data-type')
                === 'needs_review'

                ? 'Tiến độ và lịch ôn chưa khớp. '
                    + 'Thẻ này chỉ có thể xem lại.'

                : 'Bạn có thể lật thẻ để luyện lại ngay. '

                    + (

                        date

                            ? 'Đánh giá tiếp vào '
                                + day(date) + '.'

                            : 'Thẻ đã được đánh giá hôm nay.'

                    );

        }


        // Cập nhật thông báo.
        $('#study-hint').text(

            pending

                ? 'Đang lưu kết quả…'

                : error

                    ? ''

                    : notice + hint

        );

    }


    // 6. Di chuyển thủ công giữa các thẻ.
    function move(step) {

        if (

            pending ||

            index + step < 0 ||

            index + step >= $cards.length

        ) {

            return;

        }


        index += step;

        flipped = false;

        notice = '';

        render();

    }


    // 7. Lật thẻ.
    $root.on('click', '.study-flip', function () {

        if (
            pending ||
            !$cards.eq(index).find(this).length
        ) {

            return;

        }

        flipped = !flipped;

        notice = '';

        render();

    });


    // 8. Nút điều hướng.
    $('#study-prev').on(
        'click',
        () => move(-1)
    );

    $('#study-next').on(
        'click',
        () => move(1)
    );


    // Tải lại phiên học.
    $('#study-reload').on(
        'click',
        () => window.location.reload()
    );


    // Ngăn thoát khi đang lưu.
    $('#study-exit').on('click', event => {

        if (pending) {

            event.preventDefault();

        }

    });


    // 9. Xử lý đánh giá thẻ.
    $buttons.on('click', function () {

        const $card = $cards.eq(index);


        // Kiểm tra điều kiện trước khi gửi.
        if (

            pending ||

            sessionError ||

            $card.attr('data-error') ||

            !flipped ||

            !eligible(index)

        ) {

            return;

        }


        // Lấy trạng thái đánh giá.
        const status =
            $(this).attr('data-status');


        // Khóa thao tác để tránh gửi trùng.
        pending = true;

        render();


        // 10. Gửi kết quả bằng AJAX.
        $.ajax({

            url: $card.attr('data-url'),

            method: 'POST',

            dataType: 'json',

            timeout: 15000,

            headers: {

                'Accept': 'application/json',

                'X-CSRF-TOKEN':
                    $('meta[name="csrf-token"]')
                        .attr('content')

            },

            data: {

                status: status,

                difficulty:
                    $(this).attr('data-difficulty'),

                expected_study_date:
                    $root.attr('data-date')

            }

        })


        // 11. Backend xác nhận lưu thành công.
        .done(response => {

            const data = response?.data;


            // Kiểm tra dữ liệu phản hồi.
            if (

                data?.status !== status ||

                !/^\d{4}-\d{2}-\d{2}$/.test(

                    data?.next_review_date || ''

                )

            ) {

                $card.attr(

                    'data-error',

                    'Chưa xác nhận được kết quả. '
                    + 'Hãy tải lại trước khi đánh giá thẻ này.'

                );

                return;

            }


            // Khóa đánh giá lại thẻ vừa học.
            $card

                .attr('data-eligible', '0')

                .attr('data-type', 'reviewed_today')

                .attr(
                    'data-scheduled',
                    data.next_review_date
                );


            // Cập nhật Streak trên Topbar.
            if (
                Number.isInteger(data.current_streak)
            ) {

                const label =
                    data.current_streak + ' ngày';

                $('.topbar-streak')

                    .attr(
                        'aria-label',
                        'Chuỗi học tập ' + label
                    )

                    .find('span')

                    .text(label);

            }


            // 12. Tìm thẻ tiếp theo.
            const next = nextEligible(index);


            // Luôn trở về mặt trước.
            flipped = false;


            // Nếu vẫn còn thẻ cần học.
            if (next >= 0) {

                index = next;

                notice =

                    'Đã lưu thẻ trước. '

                    + 'Ngày ôn tiếp theo là '

                    + day(data.next_review_date)

                    + '. ';

            } else {

                // Nếu đã hoàn thành phiên.
                notice =

                    'Đã lưu. '

                    + 'Không còn thẻ cần đánh giá '
                    + 'trong phiên này. ';

            }

        })


        // 13. Xử lý lỗi AJAX.
        .fail(xhr => {

            // Lỗi liên quan toàn bộ phiên học.
            if (

                [401, 419].includes(xhr.status) ||

                xhr.responseJSON?.reason
                    === 'date_changed'

            ) {

                sessionError =

                    'Phiên đăng nhập hoặc ngày học '
                    + 'đã thay đổi. Vui lòng tải lại.';

                return;

            }


            // Lỗi riêng của từng thẻ.
            const errors = {

                403: 'Bạn không có quyền học thẻ này.',

                404: 'Thẻ không còn tồn tại.',

                409: 'Thẻ không còn đủ điều kiện đánh giá.',

                422: 'Dữ liệu đánh giá không hợp lệ.'

            };


            // Chỉ khóa thẻ gặp lỗi.
            $card

                .attr('data-eligible', '0')

                .attr(

                    'data-error',

                    (

                        errors[xhr.status]

                        || 'Chưa xác nhận được kết quả lưu.'

                    )

                    + ' Tải lại để kiểm tra.'

                );

        })


        // 14. Kết thúc yêu cầu AJAX.
        .always(() => {

            pending = false;

            render();


            // Đưa người dùng tới thẻ mới.
            if (!$card.is($cards.eq(index))) {

                $cards.eq(index)

                    .find('.study-flip')

                    .get(0)

                    .focus({
                        preventScroll: true
                    });


                $cards.eq(index)

                    .get(0)

                    .scrollIntoView({
                        block: 'nearest'
                    });

            }

        });

    });


    // 15. Tránh sử dụng lại phiên học cũ
    // khi trình duyệt phục hồi trang.
    window.addEventListener('pageshow', event => {

        if (event.persisted) {

            window.location.reload();

        }

    });


    // 16. Khởi tạo giao diện.
    render();

});