<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Website đang bảo trì</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        html, body {
            height: 100%;
            background: #061e1b;
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: 'Segoe UI', Arial, sans-serif;
        }
        .wrap {
            text-align: center;
            padding: 20px;
            width: 100%;
        }
        .wrap img {
            max-width: min(720px, 100%);
            border-radius: 8px;
            display: block;
            margin: 0 auto;
        }
        .msg {
            margin-top: 20px;
            color: #f5d07a;
            font-size: 16px;
            font-weight: 500;
            text-shadow: 0 1px 4px rgba(0,0,0,0.6);
        }
    </style>
</head>
<body>
    <div class="wrap">
        @php
            $raw = \App\Models\Setting::get('maintenance_image', '');
            if ($raw === '') {
                $imgSrc = asset('jx2-assets/images/landscape.webp');
            } elseif (str_starts_with($raw, 'http://') || str_starts_with($raw, 'https://')) {
                $imgSrc = $raw;
            } else {
                $imgSrc = asset($raw);
            }
        @endphp
        <img src="{{ $imgSrc }}" alt="Đang bảo trì">
        <p class="msg">Website đang bảo trì, vui lòng quay lại sau.</p>
    </div>
</body>
</html>
