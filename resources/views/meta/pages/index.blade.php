<x-app-layout>
    <div class="max-w-3xl mx-auto p-6">
        <div class="flex items-center justify-between mb-6">
            <h1 class="text-xl font-semibold">Connected Pages</h1>
            <a href="{{ route('meta.pages.connect') }}"
               class="px-4 py-2 bg-blue-600 text-white rounded">
                Connect Facebook / Instagram
            </a>
        </div>

        @if (session('status'))
            <div class="mb-4 p-3 bg-green-100 text-green-800 rounded">{{ session('status') }}</div>
        @endif
        @if (session('error'))
            <div class="mb-4 p-3 bg-red-100 text-red-800 rounded">{{ session('error') }}</div>
        @endif

        <table class="w-full text-left border">
            <thead>
                <tr class="border-b bg-gray-50">
                    <th class="p-2">Platform</th>
                    <th class="p-2">Name</th>
                    <th class="p-2">Page ID</th>
                    <th class="p-2">Status</th>
                    <th class="p-2"></th>
                </tr>
            </thead>
            <tbody>
                @foreach ($pages as $page)
                    <tr class="border-b">
                        <td class="p-2 capitalize">{{ $page->platform->value }}</td>
                        <td class="p-2">{{ $page->name }}</td>
                        <td class="p-2 text-sm text-gray-500">{{ $page->page_id }}</td>
                        <td class="p-2">{{ $page->is_active ? 'Active' : 'Disconnected' }}</td>
                        <td class="p-2">
                            @if ($page->is_active)
                                <form method="POST" action="{{ route('meta.pages.destroy', $page) }}">
                                    @csrf @method('DELETE')
                                    <button class="text-red-600 text-sm">Disconnect</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</x-app-layout>
