import $ from 'jquery';

$(function () {

    // 1. Lấy các thành phần trên trang học.
    const $root = $('#fc-study');

    const $cards = $root.find('.study-card');

    // Dừng nếu đang ở một trang khác
    // hoặc bộ thẻ không có câu hỏi.
    if (!$cards.length) return;

    const $rating = $('#study-rating');

    const $buttons = $rating.find('.study-rate');


    // 2. Trạng thái hiện tại của phiên học.
    let index = 0;

    let flipped = false;

    let pending = false;

    let blocked = false;


    // Thông báo cho các thẻ chưa được phép đánh giá.
    const reasons = {
        reviewed_today:
            'Thẻ đã được đánh giá hôm nay.',

        not_due:
            'Thẻ chưa đến hạn đánh giá.',

        needs_review:
            'Tiến độ cần được kiểm tra lại.'
    };


    // 3. Cập nhật giao diện thẻ hiện tại.
    function render() {

        const $card = $cards.eq(index);

        const eligible =
            $card.attr('data-eligible') === '1';

        // Ẩn toàn bộ thẻ.
        $cards.prop('hidden', true);

        // Chỉ hiển thị thẻ hiện tại.
        $card.prop('hidden', false);


        // Hiển thị mặt trước hoặc mặt sau.
        $card.find('[data-side="front"]')
            .prop('hidden', flipped);

        $card.find('[data-side="back"]')
            .prop('hidden', !flipped);


        // Khóa lật thẻ khi đang gửi AJAX.
        $cards.find('.study-flip')
            .prop('disabled', pending);

        $card.find('.study-flip')
            .attr('aria-pressed', String(flipped));


        // Cập nhật số thứ tự thẻ hiện tại.
        const position = index + 1;

        $('#study-position').text(
            'Thẻ ' + position + '/' + $cards.length
        );

        $('#study-counter').text(
            position + '/' + $cards.length
        );


        // Cập nhật thanh tiến độ vị trí.
        $('#study-progress-bar')
            .attr('aria-valuenow', position)
            .find('.progress-bar')
            .css(
                'width',
                (position / $cards.length * 100) + '%'
            );


        // Khóa Thẻ trước tại thẻ đầu tiên.
        $('#study-prev').prop(
            'disabled',
            pending || index === 0
        );


        // Khóa Thẻ tiếp theo tại thẻ cuối cùng.
        $('#study-next').prop(
            'disabled',
            pending || index === $cards.length - 1
        );


        // Chỉ đánh giá khi đã lật thẻ,
        // thẻ đủ điều kiện và phiên học hợp lệ.
        const canRate =
            flipped && eligible && !blocked;

        $rating.prop('hidden', !canRate);

        $buttons.prop(
            'disabled',
            !canRate || pending
        );


        // Ngày ôn tiếp theo do Backend trả về.
        const nextDate =
            $card.attr('data-next-date');


        // Cập nhật thông báo theo trạng thái.
        $('#study-hint').text(

            pending
                ? 'Đang lưu kết quả...'

            : blocked
                ? 'Phiên học cần được tải lại.'

            : nextDate
                ? 'Đã lưu. Ngày ôn tiếp theo: ' + nextDate

            : !flipped
                ? 'Lật thẻ để hiển thị các nút đánh giá.'

            : eligible
                ? 'Chọn mức đánh giá phù hợp.'

            : reasons[$card.attr('data-type')]
                || 'Thẻ không đủ điều kiện đánh giá.'
        );
    }


    // 4. Di chuyển giữa các thẻ.
    function move(step) {

        // Không di chuyển trong lúc đang gửi AJAX.
        if (
            pending ||
            index + step < 0 ||
            index + step >= $cards.length
        ) {
            return;
        }

        index += step;

        // Mỗi lần chuyển thẻ đều trở về mặt trước.
        flipped = false;

        render();
    }


    // 5. Xử lý sự kiện lật thẻ.
    $root.on('click', '.study-flip', function () {

        // Chỉ xử lý nút của thẻ đang hiển thị.
        if (
            pending ||
            !$cards.eq(index).find(this).length
        ) {
            return;
        }

        flipped = !flipped;

        render();
    });


    // Chuyển đến thẻ trước.
    $('#study-prev').on('click', () => move(-1));

    // Chuyển đến thẻ tiếp theo.
    $('#study-next').on('click', () => move(1));

    // Tải lại phiên học.
    $('#study-reload').on('click', () => {
        window.location.reload();
    });


    // Không thoát phiên khi đang lưu đánh giá.
    $('#study-exit').on('click', function (event) {

        if (pending) {
            event.preventDefault();
        }

    });


    // 6. Khóa đánh giá nếu phiên học không hợp lệ.
    function block(message) {

        blocked = true;

        $('#study-error')
            .text(message)
            .prop('hidden', false);

        $('#study-reload')
            .prop('hidden', false);

    }


    // 7. Gửi kết quả đánh giá bằng AJAX.
    $buttons.on('click', function () {

        const $card = $cards.eq(index);


        // Kiểm tra điều kiện trước khi gửi.
        if (
            pending ||
            blocked ||
            !flipped ||
            $card.attr('data-eligible') !== '1'
        ) {
            return;
        }


        // Lấy kết quả đánh giá.
        const status = $(this).attr('data-status');

        const difficulty =
            $(this).attr('data-difficulty');


        // Khóa các nút để tránh gửi trùng.
        pending = true;

        render();


        // Gửi yêu cầu đến StudyController.
        $.ajax({

            url: $card.attr('data-url'),

            method: 'POST',

            dataType: 'json',

            timeout: 15000,

            // CSRF Token bảo vệ yêu cầu POST.
            headers: {
                'Accept': 'application/json',

                'X-CSRF-TOKEN':
                    $('meta[name="csrf-token"]')
                        .attr('content')
            },


            // Dữ liệu gửi đến Backend.
            data: {

                status: status,

                difficulty: difficulty,

                expected_study_date:
                    $root.attr('data-date')
            }

        })


        // 8. Xử lý khi Backend phản hồi thành công.
        .done(function (response) {

            const data = response?.data;


            // Kiểm tra cấu trúc phản hồi.
            if (
                data?.status !== status ||

                !/^\d{4}-\d{2}-\d{2}$/.test(
                    data?.next_review_date || ''
                )
            ) {

                block(
                    'Phản hồi không hợp lệ. ' +
                    'Vui lòng tải lại để kiểm tra kết quả.'
                );

                return;
            }


            // Khóa đánh giá lại thẻ trong phiên hiện tại.
            // Chỉ thực hiện sau khi Backend xác nhận lưu.
            $card
                .attr('data-eligible', '0')
                .attr('data-type', 'reviewed_today')
                .attr(
                    'data-next-date',
                    data.next_review_date
                );

        })


        // 9. Xử lý lỗi AJAX.
        .fail(function (xhr) {

            const errors = {

                401: 'Phiên đăng nhập đã hết hạn.',

                403: 'Bạn không có quyền học thẻ này.',

                404: 'Thẻ không còn tồn tại.',

                409: 'Thẻ hoặc ngày học đã thay đổi.',

                419: 'Phiên làm việc đã hết hạn.',

                422: 'Dữ liệu đánh giá không hợp lệ.'
            };


            // Yêu cầu tải lại phiên nếu chưa xác nhận
            // được kết quả đã lưu.
            block(
                (
                    errors[xhr.status]
                    || 'Chưa xác nhận được kết quả lưu.'
                ) +
                ' Vui lòng tải lại phiên học.'
            );

        })


        // 10. Kết thúc yêu cầu AJAX.
        .always(function () {

            pending = false;

            render();

        });

    });


    // Khởi tạo giao diện khi tải trang.
    render();

});