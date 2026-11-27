<x-layout>
    <div class="max-w-2xl mx-auto px-4 py-8">
        <div class="flex items-center justify-between mb-6">
            <div>
                <h1 class="text-2xl font-bold text-gray-900">Start a New Conversation</h1>
                <p class="text-gray-600">Select a user to begin chatting</p>
            </div>
            <a href="{{ route('chat.index') }}" class="px-4 py-2 bg-gray-100 text-gray-700 rounded-md hover:bg-gray-200 font-medium text-sm transition">
                Back to Chats
            </a>
        </div>

        <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
            <div class="p-4 border-b border-gray-200">
                <div class="relative">
                    <input type="text" placeholder="Search users..." class="w-full pl-10 pr-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 outline-none text-sm">
                    <span class="absolute left-3 top-1/2 transform -translate-y-1/2 text-gray-400">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                    </span>
                </div>
            </div>

            <div class="divide-y divide-gray-200">
                @forelse ($users as $user)
                    <form method="POST" action="{{ route('conversations.store') }}">
                        @csrf
                        <input type="hidden" name="user_id" value="{{ $user->id }}">
                        <button type="submit"
                                class="w-full text-left px-6 py-4 hover:bg-blue-50 transition border-l-4 border-transparent hover:border-blue-500">
                        <div class="flex items-center justify-between">
                            <div class="flex items-center gap-3">
                                <div class="w-10 h-10 rounded-full bg-blue-100 flex items-center justify-center text-blue-600 font-medium">
                                    {{ strtoupper(substr($user->name, 0, 1)) }}
                                </div>
                                <div>
                                    <h3 class="font-medium text-gray-900">{{ $user->name }}</h3>
                                    <p class="text-xs text-gray-500">Available to chat</p>
                                </div>
                            </div>
                            <span class="text-xs font-medium text-blue-600">Start chat →</span>
                        </div>
                        </button>
                    </form>
                @empty
                    <div class="p-8 text-center text-gray-500">
                        No users found to start a conversation with.
                    </div>
                @endforelse
            </div>
        </div>
    </div>
</x-layout>