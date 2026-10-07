<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\GameApiService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * Quản lý người dùng: xem danh sách, xem hồ sơ + lịch sử nạp, khoá/mở khoá.
 * Không có chức năng xoá — khoá tài khoản là thao tác an toàn, đảo ngược được.
 */
class UserController extends Controller
{
    /**
     * Danh sách user, tìm theo tên/email/SĐT, lọc theo trạng thái.
     */
    public function index(Request $request): View
    {
        $users = User::query()
            ->where('role', 'user')
            ->when($request->filled('q'), function ($query) use ($request) {
                $keyword = '%' . $request->string('q') . '%';
                $query->where(function ($q) use ($keyword) {
                    $q->where('name', 'like', $keyword)
                        ->orWhere('email', 'like', $keyword)
                        ->orWhere('phone', 'like', $keyword);
                });
            })
            ->when($request->filled('status'), function ($query) use ($request) {
                $query->where('status', $request->string('status'));
            })
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('admin.users.index', compact('users'));
    }

    /**
     * Hồ sơ user + lịch sử nạp tiền.
     */
    public function show(User $user): View
    {
        $deposits = $user->deposits()
            ->with('processedBy')
            ->latest()
            ->paginate(20);

        return view('admin.users.show', compact('user', 'deposits'));
    }

    /**
     * Khoá / mở khoá tài khoản và tất cả các tài khoản liên quan (cùng SĐT).
     * Khi khoá: tự động rollpass ngẫu nhiên mới và đồng bộ đổi pass trong game.
     */
    public function toggleStatus(Request $request, User $user, GameApiService $gameApi): RedirectResponse
    {
        if ($user->id === $request->user()->id) {
            return back()->with('error', 'Không thể khoá tài khoản của chính bạn.');
        }

        $newStatus = $user->status === 'locked' ? 'active' : 'locked';
        $label = $newStatus === 'locked' ? 'khoá' : 'mở khoá';

        // Lấy danh sách tài khoản cần xử lý (tài khoản này + tất cả tài khoản chung SĐT nếu có SĐT)
        if (! empty($user->phone)) {
            $targets = User::query()
                ->where('phone', $user->phone)
                ->where('role', '!=', 'admin') // Không khoá tài khoản Admin nếu vô tình trùng SĐT
                ->get();
        } else {
            $targets = collect([$user]);
        }

        $usernames = [];
        $failedGamePass = [];

        foreach ($targets as $target) {
            $target->status = $newStatus;

            // Nếu là hành động KHOÁ: tự động rollpass ngẫu nhiên mới (cả web lẫn game)
            if ($newStatus === 'locked') {
                $randomPassword = Str::lower(Str::random(4)) . rand(1000, 9999) . Str::lower(Str::random(2));

                // 1. Đổi trong game nếu đã có tài khoản game (hoặc có username)
                if (! empty($target->username)) {
                    try {
                        $gameResult = $gameApi->changePassword($target->username, $randomPassword);
                        if (! $gameResult['ok']) {
                            Log::warning("Khoá tài khoản: Đổi mật khẩu game cho {$target->username} thất bại: " . ($gameResult['message'] ?? ''));
                            $failedGamePass[] = $target->username;
                        } else {
                            $target->markGameSynced();
                        }
                    } catch (\Throwable $e) {
                        Log::error("Khoá tài khoản: Lỗi kết nối game API khi đổi pass cho {$target->username}: " . $e->getMessage());
                        $failedGamePass[] = $target->username;
                    }
                }

                // 2. Lưu mật khẩu mới trên web
                $target->forceFill([
                    'password'       => Hash::make($randomPassword),
                    'plain_password' => $randomPassword,
                ]);
            }

            $target->save();
            $usernames[] = $target->username ?? $target->email ?? "#{$target->id}";
        }

        // Nếu là hành động KHOÁ: huỷ toàn bộ session web đang hoạt động của các tài khoản này
        if ($newStatus === 'locked') {
            try {
                DB::table('sessions')->whereIn('user_id', $targets->pluck('id'))->delete();
            } catch (\Throwable $e) {
                Log::warning('Khoá tài khoản: Huỷ session web thất bại: ' . $e->getMessage());
            }
        }

        $userListStr = implode(', ', $usernames);
        $count = count($usernames);

        if ($newStatus === 'locked') {
            $msg = "Đã khoá {$count} tài khoản liên quan ({$userListStr}) và tự động đổi mật khẩu ngẫu nhiên mới.";
            if (! empty($failedGamePass)) {
                $msg .= " (Lưu ý: API game chưa đổi được pass cho: " . implode(', ', $failedGamePass) . ")";
            }
        } else {
            $msg = "Đã mở khoá {$count} tài khoản liên quan ({$userListStr}). Mật khẩu hiện tại có thể xem trong hồ sơ từng tài khoản.";
        }

        return back()->with('status', $msg);
    }
}
