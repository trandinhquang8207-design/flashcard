import './bootstrap';

// import boostrap javascript
import * as bootstrap from 'bootstrap';

// import jquery
import $ from 'jquery';

// Khởi tạo biểu đồ và bộ lọc lịch sử học tập
import './study-progress';
import './review';

// Khởi tạo chứcd năng học Flashcard.
import './study';

// Cho phép sử dụng trong các module giao diện
window.bootstrap = bootstrap;
//cho phép truy cập jquery từ các đoạn script cần dùng
window.$ = window.jQuery = $;
