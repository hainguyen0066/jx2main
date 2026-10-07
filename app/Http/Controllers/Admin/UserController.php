<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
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
     * Khoá / mở khoá tài khoản. Không cho tự khoá chính mình.
     */
    public function toggleStatus(Request $request, User $user): RedirectResponse
    {
        if ($user->id === $request->user()->id) {
            return back()->with('error', 'Không thể khoá tài khoản của chính bạn.');
        }

        // status ngoài Fillable, gán trực tiếp thuộc tính.
        $user->status = $user->status === 'active' ? 'locked' : 'active';
        $user->save();

        $label = $user->status === 'locked' ? 'khoá' : 'mở khoá';

        return back()->with('status', "Đã {$label} tài khoản {$user->email}.");
    }
}
