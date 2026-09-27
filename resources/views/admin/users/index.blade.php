<x-admin-layout>
    <x-slot name="header">Người dùng</x-slot>

    <form method="GET" action="{{ route('admin.users.index') }}" class="mb-4 flex flex-wrap items-center gap-2">
        <input type="text" name="q" value="{{ request('q') }}" placeholder="Tìm tên / email / SĐT..."
               class="rounded-md border-gray-300 shadow-sm text-sm w-64">
        <select name="status" class="rounded-md border-gray-300 shadow-sm text-sm">
            <option value="">Tất cả trạng thái</option>
            <option value="active" @selected(request('status') === 'active')>Hoạt động</option>
            <option value="locked" @selected(request('status') === 'locked')>Đã khoá</option>
        </select>
        <button type="submit" class="px-4 py-2 bg-gray-700 hover:bg-gray-800 text-white text-sm rounded-md">Lọc</button>
    </form>

    <div class="bg-white shadow-sm rounded-lg overflow-hidden">
        <table class="w-full text-sm">
            <thead class="bg-gray-50 text-gray-500 text-left">
                <tr>
                    <th class="px-5 py-3">Tên</th>
                    <th class="px-5 py-3">Email</th>
                    <th class="px-5 py-3">SĐT</th>
                    <th class="px-5 py-3 text-right">Số dư xu</th>
                    <th class="px-5 py-3">Ngày đăng ký</th>
                    <th class="px-5 py-3">Trạng thái</th>
                    <th class="px-5 py-3 text-right">Thao tác</th>
                </tr>
            </thead>
            <tbody class="divide-y">
                @forelse ($users as $user)
                    <tr>
                        <td class="px-5 py-3 font-medium text-gray-800">{{ $user->name }}</td>
                        <td class="px-5 py-3 text-gray-500">{{ $user->email }}</td>
                        <td class="px-5 py-3 text-gray-500">{{ $user->phone ?? '—' }}</td>
                        <td class="px-5 py-3 text-right font-medium">{{ number_format($user->xu_balance) }}</td>
                        <td class="px-5 py-3 text-gray-500">{{ $user->created_at->format('d/m/Y') }}</td>
                        <td class="px-5 py-3">
                            @if ($user->status === 'active')
                                <span class="inline-block px-2 py-0.5 rounded text-xs font-medium bg-green-100 text-green-700">Hoạt động</span>
                            @else
                                <span class="inline-block px-2 py-0.5 rounded text-xs font-medium bg-red-100 text-red-700">Đã khoá</span>
                            @endif
                        </td>
                        <td class="px-5 py-3 text-right whitespace-nowrap">
                            <a href="{{ route('admin.users.show', $user) }}" class="text-indigo-600 hover:underline">Chi tiết</a>
                            <form method="POST" action="{{ route('admin.users.toggle-status', $user) }}" class="inline ml-3"
                                  onsubmit="return confirm('{{ $user->status === 'active' ? 'Khoá' : 'Mở khoá' }} tài khoản {{ $user->email }}?');">
                                @csrf
                                @method('PATCH')
                                <button type="submit" class="{{ $user->status === 'active' ? 'text-red-600' : 'text-green-600' }} hover:underline">
                                    {{ $user->status === 'active' ? 'Khoá' : 'Mở khoá' }}
                                </button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="px-5 py-6 text-center text-gray-400">Không tìm thấy người dùng nào.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $users->links() }}</div>
</x-admin-layout>
