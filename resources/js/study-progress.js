
import $ from 'jquery';


// 1. Cấu hình bộ lọc, biểu đồ và thông báo lỗi.
const PERIODS = { today: 'Hôm nay', '7_days': '7 ngày', '30_days': '30 ngày', all: 'Tất cả', custom: 'Tùy chọn' };
const PERIOD_DAYS = { today: 1, '7_days': 7, '30_days': 30 };
const SERIES = [
    ['learned_new_cards', 'Học mới', 'fc-history-chart-bar-new'],
    ['reviewed_due_cards', 'Ôn tập', 'fc-history-chart-bar-review']
];
const COUNTS = ['learned_new_cards', 'reviewed_due_cards', 'total_activities'];
const PAGE_SIZE = 30, DAY_MS = 86400000;
const numbers = new Intl.NumberFormat('vi-VN');
const ERRORS = {
    401: 'Phiên đăng nhập đã hết hạn. Vui lòng đăng nhập lại.',
    403: 'Bạn không có quyền xem dữ liệu này.', 404: 'Không tìm thấy chức năng lịch sử.',
    409: 'Dữ liệu đã thay đổi. Vui lòng tải lại trang.',
    419: 'Phiên làm việc đã hết hạn. Vui lòng tải lại trang.',
    422: 'Khoảng thời gian không hợp lệ. Hãy kiểm tra ngày đã chọn.',
    429: 'Bạn gửi yêu cầu quá nhanh. Vui lòng thử lại sau.', 500: 'Máy chủ gặp lỗi. Vui lòng thử lại sau.'
};
const hasPeriod = value => typeof value === 'string' && Object.hasOwn(PERIODS, value);
const isCount = value => Number.isSafeInteger(value) && value >= 0;
const isRecord = value => value !== null && typeof value === 'object' && !Array.isArray(value);

// 2. UTC chỉ dùng để tính ngày lịch; ngày học hiện tại do Backend xác định.
function dayIndex(value) {
    if (typeof value !== 'string' || !/^(?!0000)\d{4}-\d{2}-\d{2}$/.test(value)) return null;
    const date = new Date(`${value}T00:00:00Z`);
    return Number.isFinite(date.getTime()) && date.toISOString().slice(0, 10) === value
        ? date.getTime() / DAY_MS : null;
}
const dateLabel = value => value.split('-').reverse().join('/');

// 3. Kiểm tra JSON, phạm vi, ngày trùng và tổng số liệu trước khi render.
function normalizeHistory(raw, requested = null) {
    if (!isRecord(raw) || !hasPeriod(raw.period) || !Array.isArray(raw.days) ||
        ![...COUNTS, 'completed_days'].every(key => isCount(raw[key]))) throw new Error('Invalid history response');
    const end = dayIndex(raw.to), start = dayIndex(raw.from);
    const length = PERIOD_DAYS[raw.period];
    if (end === null || (raw.period === 'all' ? raw.from !== null : start === null || start > end) ||
        (length && end - start + 1 !== length)) throw new Error('Invalid history range');
    if (requested && (raw.period !== requested.period ||
        (raw.period === 'custom' && (raw.from !== requested.from || raw.to !== requested.to)))) throw new Error('Unexpected history range');
    const byDate = new Map();
    let max = 1, newTotal = 0, reviewTotal = 0, completeTotal = 0;
    for (const row of raw.days) {
        if (!isRecord(row)) throw new Error('Invalid history day');
        const index = dayIndex(row.study_date);
        if (index === null || index > end || (start !== null && index < start) || byDate.has(index) ||
            !COUNTS.every(key => isCount(row[key])) || typeof row.is_completed !== 'boolean' ||
            row.total_activities !== row.learned_new_cards + row.reviewed_due_cards) throw new Error('Invalid history day');
        byDate.set(index, row);
        max = Math.max(max, row.learned_new_cards, row.reviewed_due_cards);
        newTotal += row.learned_new_cards;
        reviewTotal += row.reviewed_due_cards;
        completeTotal += Number(row.is_completed);
    }
    if (newTotal !== raw.learned_new_cards || reviewTotal !== raw.reviewed_due_cards ||
        newTotal + reviewTotal !== raw.total_activities || completeTotal !== raw.completed_days) throw new Error('Invalid history totals');
    // Tất cả: chỉ lấy ngày đã ghi nhận. Khoảng hữu hạn: bổ sung ngày trống khi vẽ.
    const indexes = start === null ? [...byDate.keys()].sort((a, b) => b - a) : null;
    return { raw, end, byDate, max, indexes, size: indexes ? indexes.length : end - start + 1 };
}

function initHistory(element) {
    const $root = $(element);
    if ($root.data('historyReady')) return;
    $root.data('historyReady', true);
    // Tìm phần tử trong đúng Component, không tác động các thống kê bên ngoài.
    const part = name => $root.find(`[data-history-${name}]`);
    const $form = part('custom'), $from = $form.find('[name="from"]'), $to = $form.find('[name="to"]');
    const $results = $root.find('#fc-history-activity-results');
    let snapshot = null, page = 0, sequence = 0, pending = null, endpoint;

    // 4. Quản lý lỗi và request. Tăng sequence trước abort để bỏ qua callback cũ.
    function showError(message, keepData = false) {
        if (keepData && snapshot) message += ' Dữ liệu đang hiển thị chưa thay đổi.';
        part('error').text(message).prop('hidden', false);
        part('status').text('');
    }
    function fieldError(key, message) {
        $form.find(`[data-field-error="${key}"]`).text(message);
        $form.find(`[name="${key}"]`).attr('aria-invalid', 'true');
    }
    function resetRequest() {
        sequence++;
        if (pending) pending.abort(); // Callback cũ đã bị vô hiệu hóa bởi sequence.
        pending = null;
        $results.attr('aria-busy', 'false');
        part('status').text('');
        part('error').text('').prop('hidden', true);
        part('login').prop('hidden', true);
        $form.find('[data-field-error]').text('');
        $form.find('input').removeAttr('aria-invalid');
    }
    function selectPeriod(period) {
        $root.find('[data-period]').attr('aria-pressed', 'false');
        $root.find(`[data-period="${period}"]`).attr('aria-pressed', 'true');
        $form.prop('hidden', period !== 'custom');
    }

    // 5. Vẽ biểu đồ: 30 ngày/trang, ngày mới nhất trước, dùng chung thang đo.
    function renderPage() {
        const { size, indexes, end, byDate, max, raw } = snapshot;
        const pages = Math.max(1, Math.ceil(size / PAGE_SIZE)), offset = page * PAGE_SIZE;
        const step = Math.max(1, Math.ceil(max / 4)), empty = raw.days.length === 0;
        const $days = part('days').empty();
        part('chart').prop('hidden', empty);
        part('pagination').prop('hidden', empty || pages <= 1);
        part('page').text(`Trang ${page + 1}/${pages}`);
        part('prev').prop('disabled', page === 0);
        part('next').prop('disabled', page + 1 >= pages);
        if (empty) return; // Không tạo các cột không cần thiết khi dữ liệu rỗng.
        const $axis = $('<div>').addClass('fc-history-chart-axis').attr('aria-hidden', 'true').appendTo($days);
        for (let tick = 4; tick >= 0; tick--) $('<span>').text(numbers.format(tick * step)).appendTo($axis);
        const $groups = $('<div>').addClass('fc-history-chart-groups').appendTo($days);
        // Duyệt ngược vị trí để ngày tăng dần từ trái sang phải, không cần mảng trung gian.
        for (let i = Math.min(size, offset + PAGE_SIZE) - 1; i >= offset; i--) {
            const index = indexes ? indexes[i] : end - i;
            const date = new Date(index * DAY_MS).toISOString().slice(0, 10);
            const label = dateLabel(date), row = byDate.get(index);
            const $group = $('<div>').addClass('fc-history-chart-group').appendTo($groups);
            const $bars = $('<div>').addClass('fc-history-chart-bars').appendTo($group);
            for (const [key, name, variant] of SERIES) {
                const value = row?.[key] ?? 0;
                $('<div>').addClass(`fc-history-chart-bar ${variant}`)
                    .css('height', `${value / (step * 4) * 100}%`)
                    .attr({ 'aria-hidden': 'true', title: `${label}: ${name} ${value} thẻ` }).appendTo($bars);
            }
            $('<time>').attr({ datetime: date, title: label, 'aria-hidden': 'true' })
                .text(label.slice(0, 5)).appendTo($group);
            // Giữ mô tả đầy đủ cho người dùng trình đọc màn hình, không chèn HTML từ API.
            $('<span>').addClass('visually-hidden').text(row
                ? `${label}: ${row.learned_new_cards} học mới, ${row.reviewed_due_cards} ôn tập`
                : `${label}: không có mục tiêu ghi nhận`).appendTo($group);
        }
        part('chart-note').text(`Thang đo 0–${numbers.format(step * 4)} thẻ; ` +
            (indexes ? 'chỉ ngày có mục tiêu ghi nhận' : 'ngày trống biểu diễn bằng 0') + '.');
    }
    function render(next) {
        snapshot = next;
        page = 0;
        const { period, from, to, days } = next.raw;
        const range = from === null ? `Tất cả đến ${dateLabel(to)}` : `${dateLabel(from)} – ${dateLabel(to)}`;
        part('range').text(`Đang hiển thị: ${PERIODS[period]} · ${range}`);
        part('empty').prop('hidden', days.length !== 0);
        renderPage();
    }

    // 6. AJAX chỉ đọc dữ liệu. Sự kiện đã gọi resetRequest trước khi gọi hàm này.
    function requestHistory(params) {
        const id = sequence;
        $results.attr('aria-busy', 'true');
        part('status').text('Đang tải lịch sử học tập…');
        pending = $.ajax({ url: endpoint, method: 'GET', dataType: 'json', data: params,
            headers: { Accept: 'application/json' }, cache: false, timeout: 15000 });
        pending.done(response => {
            if (id !== sequence) return;
            try {
                render(normalizeHistory(response?.data, params));
                part('status').text('Đã cập nhật lịch sử học tập.');
            } catch {
                showError('Dữ liệu trả về không đúng hợp đồng. Vui lòng thử lại.', true);
            }
        }).fail((xhr, reason) => {
            if (id !== sequence || reason === 'abort') return;
            showError(ERRORS[xhr.status] || (reason === 'timeout'
                ? 'Yêu cầu quá thời gian chờ.' : 'Không tải được lịch sử. Vui lòng thử lại.'), true);
            if (xhr.status === 401) part('login').prop('hidden', false);
            if (xhr.status === 422 && isRecord(xhr.responseJSON?.errors)) {
                for (const key of ['from', 'to']) {
                    if (Object.hasOwn(xhr.responseJSON.errors, key)) fieldError(key, 'Ngày không hợp lệ theo quy định của máy chủ.');
                }
            }
        }).always(() => {
            if (id !== sequence) return;
            pending = null;
            $results.attr('aria-busy', 'false');
        });
    }

    // 7. Dùng dữ liệu 7 ngày đã render từ server, không gửi GET thừa khi mở trang.
    try {
        render(normalizeHistory(JSON.parse(element.dataset.historyInitial || 'null')));
        const { period, from, to } = snapshot.raw;
        selectPeriod(period);
        if (period === 'custom') { $from.val(from); $to.val(to); }
    } catch {
        part('range').text('Chưa có dữ liệu lịch sử hợp lệ.');
        showError('Chưa nhận được dữ liệu ban đầu. Hãy chọn bộ lọc để tải lại.');
    }
    // Chỉ bật điều khiển nếu API có URL cùng origin với website.
    try {
        if (!element.dataset.historyUrl) throw new Error('Missing route');
        const url = new URL(element.dataset.historyUrl, window.location.href);
        if (url.origin !== window.location.origin || !['http:', 'https:'].includes(url.protocol)) throw new Error('Invalid origin');
        endpoint = url.href;
    } catch {
        showError('Chức năng lọc lịch sử chưa khả dụng.');
        return;
    }
    part('controls').prop('disabled', false);
    part('inactive').prop('hidden', true);

    // 8. Sự kiện bộ lọc, form ngày và phân trang.
    $root.on('click', '[data-period]', function () {
        const period = this.dataset.period;
        if (!hasPeriod(period)) return;
        resetRequest();
        selectPeriod(period);
        if (period !== 'custom') return requestHistory({ period });
        if (!$from.val() && snapshot?.raw.from) $from.val(snapshot.raw.from);
        if (!$to.val() && snapshot?.raw.to) $to.val(snapshot.raw.to);
        part('status').text('Chọn khoảng ngày rồi nhấn Áp dụng.');
        $from.trigger('focus');
    });
    $form.on('input', 'input', resetRequest);
    $form.on('submit', event => {
        event.preventDefault();
        resetRequest();
        const from = $from.val(), to = $to.val(), start = dayIndex(from), end = dayIndex(to);
        if (start === null) fieldError('from', 'Chọn ngày bắt đầu hợp lệ.');
        if (end === null) fieldError('to', 'Chọn ngày kết thúc hợp lệ.');
        if (start === null || end === null) return showError('Hãy chọn đủ hai ngày.');
        if (start > end) {
            fieldError('to', 'Ngày kết thúc phải từ ngày bắt đầu trở đi.');
            return showError('Khoảng ngày không hợp lệ.');
        }
        // Backend vẫn kiểm tra ngày kết thúc không vượt hôm nay theo múi giờ Việt Nam.
        requestHistory({ period: 'custom', from, to });
    });
    $root.on('click', '[data-history-prev], [data-history-next]', function () {
        const next = page + (this.hasAttribute('data-history-prev') ? -1 : 1);
        if (!snapshot || next < 0 || next * PAGE_SIZE >= snapshot.size) return;
        page = next;
        renderPage();
    });
}

// 9. Khởi tạo sau khi DOM sẵn sàng.
$(function () { $('[data-history-activity]').each((_, element) => initHistory(element)); });
