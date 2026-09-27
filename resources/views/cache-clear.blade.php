<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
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
        .field-error { color: #b91c1c; font-size: 12px; margin-top: 4px; }

        .checks { display: grid; grid-template-columns: 1fr 1fr; gap: 8px; margin: 20px 0; }
        .check-item {
            display: flex; align-items: center; gap-8px;
            padding: 8px 10px;
            border: 1px solid #e2e8f0; border-radius: 8px;
            cursor: pointer; user-select: none;
        }
        .check-item input { accent-color: #6366f1; width: 15px; height: 15px; margin-right: 8px; }
        .check-item span { font-size: 13px; }

        button[type="submit"] {
            width: 100%; padding: 10px;
            background: #dc2626; color: #fff;
            border: none; border-radius: 8px;
            font-size: 14px; font-weight: 600;
            cursor: pointer; transition: background .15s;
        }
        button[type="submit"]:hover { background: #b91c1c; }
    </style>
</head>
<body>
    <div class="card">
        <h1>Clear Cache</h1>
        <p class="subtitle">Nhập mật khẩu để xóa cache hệ thống.</p>

        @if (session('success'))
            <div class="alert-success">{{ session('success') }}</div>
        @endif

        @if ($errors->any())
            <div class="alert-error">{{ $errors->first() }}</div>
        @endif

        <form method="POST" action="{{ route('cache-clear.handle') }}"
              onsubmit="return confirm('Xác nhận xóa cache đã chọn?');">
            @csrf

            <label for="password">Mật khẩu</label>
            <input type="password" id="password" name="password"
                   autofocus autocomplete="off" placeholder="Nhập mật khẩu...">
            @error('password')
                <p class="field-error">{{ $message }}</p>
            @enderror

            <div class="checks">
                <label class="check-item">
                    <input type="checkbox" name="cache" value="1" checked>
                    <span>App Cache</span>
                </label>
                <label class="check-item">
                    <input type="checkbox" name="view" value="1" checked>
                    <span>View Cache</span>
                </label>
                <label class="check-item">
                    <input type="checkbox" name="config" value="1" checked>
                    <span>Config Cache</span>
                </label>
                <label class="check-item">
                    <input type="checkbox" name="route" value="1" checked>
                    <span>Route Cache</span>
                </label>
            </div>

            <button type="submit">Xóa cache</button>
        </form>
    </div>
</body>
</html>
