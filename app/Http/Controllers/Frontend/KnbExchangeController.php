<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\Deposit;
use App\Models\KnbExchange;
use App\Models\User;
use App\Services\GameApiService;
use App\Services\KnbExchangeSettlementService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Đổi K Point (users.xu_balance) sang KNB trong game (10 point = 1 KNB).
 * show() render trang riêng /tai-khoan/doi-knb; check()/exchange() là AJAX/JSON.
 * Luôn yêu cầu đăng nhập (route middleware 'auth').
 */
class KnbExchangeController extends Controller
{
    /**
     * Trang "Đổi KNB" — tài khoản game, số dư, kiểm tra tài khoản, chọn mức đổi.
     */
    public function show(Request $request): View
    {
        return view('frontend.knb-exchange', [
            'user'     => $request->user(),
            'packages' => Deposit::packages(),
        ]);
    }

    /**
     * Lịch sử đổi KPoint → KNB của user hiện tại.
     */
    public function history(Request $request): View
    {
        $exchanges = KnbExchange::query()
            ->where('user_id', $request->user()->id)
            ->latest('id')
            ->paginate(15);

        return view('frontend.account.knb-history', compact('exchanges'));
    }

    /**
     * Trang kết quả của MỘT lần đổi (thành công / đang xử lý / thất bại). Chỉ chủ giao dịch xem được;
     * id của người khác trả 404 (không lộ là giao dịch có tồn tại).
     */
    public function result(Request $request, int $exchange): View
    {
        $row = KnbExchange::query()
            ->whereKey($exchange)
            ->where('user_id', $request->user()->id)
            ->firstOrFail();

        return view('frontend.knb-result', [
            'exchange' => $row,
            'balance'  => (int) $request->user()->fresh()->xu_balance,
        ]);
    }

    /**
     * Kiểm tra tài khoản game của user hiện tại có tồn tại không — bước đầu
     * trên trang đổi KNB trước khi cho chọn mức đổi. Chỉ mang tính UX; endpoint
     * exchange() vẫn tự kiểm tra lại, không tin kết quả của bước này.
     */
    public function check(Request $request, GameApiService $gameApi): JsonResponse
    {
        $user = $request->user();

        $result = $gameApi->checkExists((string) $user->username);

        if ($result['ok'] && $result['exists']) {
            return response()->json(['success' => true]);
        }

        return response()->json([
            'success' => false,
            'message' => $result['ok']
                ? 'Không tìm thấy tài khoản trong game. Vui lòng liên hệ hỗ trợ.'
                : $result['message'],
        ]);
    }

    /**
     * Thực hiện đổi Point sang KNB: trừ xu_balance (khoá row, chống race) rồi
     * gọi recharge.php với txnid ổn định. Xem KnbExchangeSettlementService để
     * biết cách xử lý từng loại lỗi trả về.
     */
    public function exchange(Request $request, GameApiService $gameApi, KnbExchangeSettlementService $settlement): JsonResponse
    {
        $validated = $request->validate([
            'point' => [
                'required',
                'integer',
                'min:' . KnbExchange::POINT_PER_KNB,
                'max:2000000000',
                function ($attribute, $value, $fail) {
                    if ($value % KnbExchange::POINT_PER_KNB !== 0) {
                        $fail('Số KPoint đổi phải là bội số của ' . KnbExchange::POINT_PER_KNB . ' (10 KPoint = 1 KNB).');
                    }
                },
            ],
        ], [
            'point.required' => 'Vui lòng chọn hoặc nhập số KPoint muốn đổi.',
            'point.integer'  => 'Số KPoint phải là số nguyên hợp lệ.',
            'point.min'      => 'Số KPoint tối thiểu để đổi là ' . KnbExchange::POINT_PER_KNB . ' KPoint (1 KNB).',
            'point.max'      => 'Số KPoint vượt quá giới hạn tối đa cho phép.',
        ]);

        $point = (int) $validated['point'];
        $knb   = intdiv($point, KnbExchange::POINT_PER_KNB);
        $user  = $request->user();

        // 1. Kiểm tra tài khoản game
        if (empty($user->username)) {
            return response()->json([
                'success' => false,
                'message' => 'Tài khoản chưa có tên đăng nhập game.',
            ], 422);
        }

        // 2. Bảo mật an toàn: Kiểm tra trực tiếp số dư trong DB trước khi xử lý
        $freshBalance = (int) User::query()->whereKey($user->id)->value('xu_balance');
        if ($freshBalance < $point) {
            return response()->json([
                'success' => false,
                'message' => 'Số dư KPoint không đủ. Hiện bạn có ' . number_format($freshBalance) . ' KPoint.',
            ], 422);
        }

        // Mỗi user chỉ 1 lệnh đổi chạy tại 1 thời điểm: request trùng (double click,
        // script gắn 2 lần...) bị từ chối thay vì tạo giao dịch thứ 2 trừ Point lần nữa.
        // 60s > timeout gọi API game; lock tự hết hạn nếu PHP chết giữa chừng.
        $lock = Cache::lock('knb-exchange:user:' . $user->id, 60);
        if (! $lock->get()) {
            return response()->json([
                'success'   => false,
                'duplicate' => true,
                'message'   => 'Đang có một yêu cầu đổi KNB đang xử lý, vui lòng đợi.',
            ]);
        }

        try {
            return $this->performExchange($user, $point, $knb, $gameApi, $settlement);
        } finally {
            $lock->release();
        }
    }

    private function performExchange(User $user, int $point, int $knb, GameApiService $gameApi, KnbExchangeSettlementService $settlement): JsonResponse
    {
        // TOCTOU: không tin kết quả check() trước đó — kiểm tra lại ngay trước khi trừ Point.
        $exists = $gameApi->checkExists((string) $user->username);
        if (! ($exists['ok'] && $exists['exists'])) {
            return response()->json([
                'success' => false,
                'message' => 'Tài khoản trong game không hợp lệ. Vui lòng kiểm tra lại.',
            ]);
        }

        try {
            $exchange = DB::transaction(function () use ($user, $point, $knb) {
                // Khóa hàng trong DB (lockForUpdate) chống race condition và fake số dư
                $locked = User::query()->whereKey($user->id)->lockForUpdate()->first();

                if (! $locked || $locked->xu_balance < $point) {
                    throw new \RuntimeException('insufficient_balance');
                }

                $locked->decrement('xu_balance', $point);

                $row = KnbExchange::create([
                    'user_id'      => $user->id,
                    'username'     => $user->username,
                    'point_amount' => $point,
                    'knb_amount'   => $knb,
                    'status'       => 'pending',
                ]);
                // txnid lấy từ id của chính bản ghi — ổn định qua mọi lần retry sau này.
                $row->update(['txnid' => 'KNBEX-' . $row->id]);

                return $row;
            });
        } catch (\RuntimeException $e) {
            if ($e->getMessage() === 'insufficient_balance') {
                return response()->json(['success' => false, 'message' => 'Số dư KPoint trong hệ thống không đủ để đổi.']);
            }

            throw $e;
        }

        // Gọi API ngoài NGOÀI transaction — không được giữ khoá DB khi chờ mạng.
        // Point đã bị trừ: mọi lỗi PHP lúc gọi đều coi là "mơ hồ" (code rỗng) để
        // settle() giữ pending chờ retry, thay vì trả 500 và bỏ lửng giao dịch.
        try {
            $result = $gameApi->rechargeKnb($exchange->username, $exchange->knb_amount, $exchange->txnid);
        } catch (\Throwable $e) {
            report($e);
            $result = ['ok' => false, 'message' => 'Lỗi hệ thống: ' . $e->getMessage(), 'code' => '', 'exists' => false, 'duplicate' => false];
        }

        // Giao dịch đã được ghi: dù thành công, đang xử lý hay thất bại, trang kết quả riêng hiển thị trạng thái.
        return response()->json($settlement->settle($exchange, $result) + [
            'result_url' => route('account.knb.result', $exchange->id),
        ]);
    }
}
