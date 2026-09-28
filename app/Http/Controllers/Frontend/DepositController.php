<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\Deposit;
use App\Services\VnpayService;
use App\Support\DepositAdvisor;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class DepositController extends Controller
{
    public function create(Request $request): View
    {
        $packages = Deposit::packages();
        $user = $request->user();
        $balance = (int) ($user?->xu_balance ?? 0);
        $advisor = new DepositAdvisor($packages);

        return view('frontend.napthe', [
            'packages' => $packages,
            'balance' => $balance,
            'exchangeable' => $advisor->exchangeable($balance),
            'largestTier' => $advisor->largestTier($balance),
            'suggestion' => $user ? $advisor->suggestion($balance) : null,
            'tiers' => $advisor->tiers(),
            'popularAmount' => $this->popularAmount(),
        ]);
    }

    /**
     * Gói có nhiều giao dịch nạp thành công nhất 90 ngày qua (nhãn "Phổ biến nhất").
     * Cần ít nhất 3 giao dịch để nhãn có ý nghĩa; cache 30 phút.
     */
    private function popularAmount(): ?int
    {
        return Cache::remember('napthe.popular_amount', now()->addMinutes(30), function () {
            $row = Deposit::query()
                ->where('status', 'completed')
                ->where('source', 'gateway')
                ->where('created_at', '>=', now()->subDays(90))
                ->selectRaw('amount, COUNT(*) as total')
                ->groupBy('amount')
                ->orderByDesc('total')
                ->first();

            return $row && (int) $row->total >= 3 ? (int) $row->amount : null;
        });
    }

    public function store(Request $request, VnpayService $vnpay): RedirectResponse
    {
        $validated = $request->validate([
            'amount' => ['required', 'integer', Rule::in(array_column(Deposit::packages(), 'amount'))],
        ], [
            'amount.in' => 'Gói nạp không hợp lệ, vui lòng chọn lại.',
        ]);

        $user    = $request->user();
        $amount  = (int) $validated['amount'];
        $package = Deposit::packageFor($amount);

        // Rule::in ở trên đã đảm bảo khớp gói, nhưng vẫn chặn phòng thủ.
        if ($package === null) {
            return back()->withErrors(['amount' => 'Gói nạp không hợp lệ, vui lòng chọn lại.']);
        }

        $txnRef = 'VNPAY-' . now()->format('YmdHis') . '-' . Str::upper(Str::random(6));

        $deposit = Deposit::create([
            'user_id'                => $user->id,
            'account'                => $user->email ?? $user->phone, // user đăng ký mới có thể chưa có email
            'type'                   => 'xu',
            'method'                 => 'vnpay',
            'amount'                 => $amount,
            'promotion_percent'      => 0, // gói nạp cố định, không còn khuyến mãi bậc thang
            'amount_received'        => $package['point'],
            'status'                 => 'pending',
            'source'                 => 'gateway',
            'gateway_transaction_id' => $txnRef,
        ]);

        try {
            $paymentUrl = $vnpay->buildPaymentUrl(
                $txnRef,
                $amount,
                'Nap xu tai khoan ' . $user->id,
                $request->ip()
            );

            return redirect($paymentUrl);
        } catch (\RuntimeException $e) {
            $deposit->markFailed(['error' => $e->getMessage()]);

            return back()->with('error', $e->getMessage());
        }
    }
}
