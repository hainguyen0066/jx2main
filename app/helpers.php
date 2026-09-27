<?php

if (! function_exists('asset_v')) {
    /**
     * asset() + ?v=<thời điểm sửa file>. Dùng cho CSS/JS của frontend: file đổi => URL đổi => trình duyệt
     * tải bản mới ngay, không cần người dùng Ctrl+F5 (layout cũ nạp style.css không kèm phiên bản).
     */
    function asset_v(string $path): string
    {
        $mtime = @filemtime(public_path($path));

        return asset($path) . ($mtime ? '?v=' . $mtime : '');
    }
}
