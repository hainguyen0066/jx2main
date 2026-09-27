<x-admin-layout>
    <x-slot name="header">Người dùng: {{ $user->name }}</x-slot>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        {{-- Hồ sơ --}}
        <div class="bg-white shadow-sm rounded-lg p-6 space-y-3">
            <h2 class="font-semibold text-gray-800 mb-2">Thông tin tài khoản</h2>
            <div class="text-sm"><span class="text-gray-500">Email:</span> <span class="font-medium">{{ $user->email }}</span></div>
            <div class="text-sm"><span class="text-gray-500">SĐT:</span> <span class="font-medium">{{ $user->phone ?? '—' }}</span></div>
            <div class="text-sm"><span class="text-gray-500">Ngày đăng ký:</span> <span class="font-medium">{{ $user->created_at->format('d/m/Y H:i') }}</span></div>
            <div class="text-sm">
                <span class="text-gray-500">Trạng thái:</span>
                @if ($user->status === 'active')
                    <span class="inline-block px-2 py-0.5 rounded text-xs font-medium bg-green-100 text-green-700">Hoạt động</span>
                @else
                    <span class="inline-block px-2 py-0.5 rounded text-xs font-medium bg-red-100 text-red-700">Đã khoá</span>
                @endif
            </div>
            <div class="text-sm"><span class="text-gray-500">Số dư xu:</span>
                <span class="font-bold text-lg text-indigo-600">{{ number_format($user->xu_balance) }}</span>
            </div>

            <div class="pt-3 border-t flex gap-2">
                <a href="{{ route('admin.deposits.create') }}?account={{ urlencode($user->email) }}"
                   class="px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-medium rounded-md">
                    Nạp tiền cho user này
                </a>
                <form method="POST" action="{{ route('admin.users.toggle-status', $user) }}"
                      onsubmit="return confirm('{{ $user->status === 'active' ? 'Khoá' : 'Mở khoá' }} tài khoản này?');">
                    @csrf
                    @method('PATCH')
                    <button type="submit"
                            class="px-4 py-2 text-sm font-medium rounded-md {{ $user->status === 'active' ? 'bg-red-50 text-red-600 hover:bg-red-100' : 'bg-green-50 text-green-600 hover:bg-green-100' }}">
                        {{ $user->status === 'active' ? 'Khoá tài khoản' : 'Mở khoá' }}
                    </button>
                </form>
            </div>
        </div>

        {{-- Lịch sử nạp --}}
        <div class="lg:col-span-2 bg-white shadow-sm rounded-lg overflow-hidden">
            <div class="px-5 py-4 border-b">
                <h2 class="font-semibold text-gray-800">Lịch sử nạp tiền</h2>
            </div>
            <table class="w-full text-sm">
                <thead class="bg-gray-50 text-gray-500 text-left">
                    <tr>
                        <th class="px-5 py-3">Thời gian</th>
                        <th class="px-5 py-3">Phương thức</th>
                        <th class="px-5 py-3 text-right">Số tiền</th>
                        <th class="px-5 py-3 text-right">KM</th>
                        <th class="px-5 py-3 text-right">Xu nhận</th>
                        <th class="px-5 py-3">Trạng thái</th>
                        <th class="px-5 py-3">Người xử lý</th>
                    </tr>
                </thead>
                <tbody class="divide-y">
                    @forelse ($deposits as $deposit)
                        <tr>
                            <td class="px-5 py-3 text-gray-500">{{ $deposit->created_at->format('d/m/Y H:i') }}</td>
                            <td class="px-5 py-3">{{ \App\Models\Deposit::METHODS[$deposit->method] ?? $deposit->method }}</td>
                            <td class="px-5 py-3 text-right">{{ number_format($deposit->amount) }} đ</td>
                            <td class="px-5 py-3 text-right">{{ $deposit->promotion_percent }}%</td>
                            <td class="px-5 py-3 text-right font-medium">{{ number_format($deposit->amount_received) }}</td>
                            <td class="px-5 py-3"><x-deposit-status :status="$deposit->status" /></td>
                            <td class="px-5 py-3 text-gray-500">{{ $deposit->processedBy?->name ?? 'Hệ thống' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="px-5 py-6 text-center text-gray-400">Chưa có giao dịch nạp nào.</td></tr>
                    @endforelse
                </tbody>
            </table>
            <div class="p-4">{{ $deposits->links() }}</div>
        </div>
    </div>
</x-admin-layout>
