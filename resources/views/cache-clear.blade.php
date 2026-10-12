<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow, noarchive">
    <meta name="googlebot" content="noindex, nofollow, noarchive">
    <meta name="referrer" content="no-referrer">
    <title>Clear Cache</title>
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #f1f5f9;
            font-family: system-ui, -apple-system, sans-serif;
            font-size: 14px;
            color: #1e293b;
            padding: 16px;
        }
        .card {
            background: #fff;
            border-radius: 12px;
            box-shadow: 0 4px 24px rgba(0,0,0,.08);
            padding: 36px 32px;
            width: 100%;
            max-width: 420px;
        }
        h1 { font-size: 18px; font-weight: 700; margin-bottom: 4px; }
        .subtitle { color: #64748b; font-size: 13px; margin-bottom: 24px; }

        .alert-success {
            background: #f0fdf4; border: 1px solid #bbf7d0;
            color: #15803d; border-radius: 8px;
            padding: 10px 14px; margin-bottom: 16px; font-size: 13px;
        }
        .alert-error {
            background: #fef2f2; border: 1px solid #fecaca;
            color: #b91c1c; border-radius: 8px;
            padding: 10px 14px; margin-bottom: 16px; font-size: 13px;
        }

        label { display: block; font-weight: 500; margin-bottom: 6px; }
        input[type="password"] {
            width: 100%; padding: 9px 12px;
            border: 1px solid #cbd5e1; border-radius: 8px;
            font-size: 14px; outline: none;
            transition: border-color .15s;
        }
        input[type="password"]:focus { border-color: #6366f1; }

        .checks { display: grid; grid-template-columns: 1fr 1fr; gap: 8px; margin: 0 0 20px; }
        .check-item {
            display: flex; align-items: center;
            padding: 8px 10px; margin: 0;
            border: 1px solid #e2e8f0; border-radius: 8px;
            cursor: pointer; user-select: none; font-weight: 400;
        }
        .check-item input { accent-color: #6366f1; width: 15px; height: 15px; margin-right: 8px; }
        .check-item span { font-size: 13px; }

        .btn {
            width: 100%; padding: 10px;
            border: none; border-radius: 8px;
            font-size: 14px; font-weight: 600;
            cursor: pointer; transition: background .15s;
        }
        .btn-primary { background: #4f46e5; color: #fff; margin-top: 16px; }
        .btn-primary:hover { background: #4338ca; }
        .btn-danger { background: #dc2626; color: #fff; }
        .btn-danger:hover { background: #b91c1c; }
        .footer {
            display: flex; justify-content: space-between; align-items: center;
            margin-top: 16px; font-size: 12px; color: #94a3b8;
        }
        .link-btn { background: none; border: none; color: #64748b; font-size: 12px; cursor: pointer; text-decoration: underline; }
    </style>
</head>
<body>
    <div class="card">
        <h1>Clear Cache</h1>

        @if (session('success'))
            <div class="alert-success" style="margin-top: 16px">{{ session('success') }}</div>
        @endif

        @unless ($unlocked)
            {{-- Bước 1: nhập mật khẩu để vào trang --}}
            <p class="subtitle">Nhập mật khẩu để vào trang xóa cache.</p>

            @if ($errors->any())
                <div class="alert-error">{{ $errors->first() }}</div>
            @endif

            <form method="POST" action="{{ route('cache-clear.unlock') }}">
                @csrf
                <label for="password">Mật khẩu</label>
                <input type="password" id="password" name="password" required
                       autofocus autocomplete="current-password" placeholder="Nhập mật khẩu...">
                <button type="submit" class="btn btn-primary">Vào trang</button>
            </form>
        @else
            {{-- Bước 2: đã mở khoá --}}
            <p class="subtitle">Chọn loại cache cần xóa.</p>

            @if ($errors->any())
                <div class="alert-error">{{ $errors->first() }}</div>
            @endif

            <form method="POST" action="{{ route('cache-clear.handle') }}"
                  onsubmit="return confirm('Xác nhận xóa cache đã chọn?');">
                @csrf
                <div class="checks">
                    @foreach ($targets as $key => $label)
                        <label class="check-item">
                            <input type="checkbox" name="{{ $key }}" value="1" checked>
                            <span>{{ $label }}</span>
                        </label>
                    @endforeach
                </div>
                <button type="submit" class="btn btn-danger">Xóa cache</button>
            </form>

            <div class="footer">
                <span>Mở khoá đến {{ \Illuminate\Support\Carbon::createFromTimestamp($unlockedUntil)->timezone(config('app.timezone'))->format('H:i') }}</span>
                <form method="POST" action="{{ route('cache-clear.lock') }}">
                    @csrf
                    <button type="submit" class="link-btn">Khoá lại</button>
                </form>
            </div>
        @endunless
    </div>
</body>
</html>
