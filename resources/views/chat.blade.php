<x-layout>
    <script src="https://unpkg.com/vue@3/dist/vue.global.js"></script>
    <script src="https://js.pusher.com/8.2.0/pusher.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/laravel-echo@1.15.0/dist/echo.iife.js"></script>
    <div id="chat-app" class="flex min-h-0 flex-col overflow-hidden lg:flex-row">
        <div id="chat-sidebar" class="w-full min-h-0 flex-1 lg:w-80 lg:flex-none bg-white border-r border-gray-200 flex-col z-20 lg:static lg:flex"
             :class="activeConversation ? 'hidden lg:flex' : 'flex'">
            <div class="p-4 border-b border-gray-200 bg-gray-50 flex items-center justify-between">
                <div class="flex items-center gap-3">
                    <div class="w-8 h-8 rounded-full bg-blue-600 flex items-center justify-center text-white text-xs font-bold">
                        C
                    </div>
                    <div>
                        <h1 class="font-bold text-gray-900 text-sm">{{ config('app.name') }}</h1>
                        <p class="text-xs text-gray-500">Real-time messaging</p>
                    </div>
                </div>
                <button id="theme-toggle" type="button"
                        class="mr-1 rounded-lg p-2 text-gray-600 transition hover:bg-gray-200 focus:outline-none focus:ring-2 focus:ring-blue-500"
                        aria-label="Switch to dark mode" title="Switch to dark mode">
                    <svg id="theme-icon-moon" class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z"></path>
                    </svg>
                    <svg id="theme-icon-sun" class="hidden h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z"></path>
                    </svg>
                </button>
                <button @click="showUserList = true"
                        class="p-2 hover:bg-gray-200 rounded-lg text-gray-600 transition">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"></path></svg>
                </button>
            </div>

            <div class="p-4 border-b border-gray-200">
                <div class="relative">
                    <input v-model="searchQuery" type="text" placeholder="Search conversations..."
                           class="w-full pl-10 pr-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 outline-none text-sm bg-gray-50">
                    <span class="absolute left-3 top-1/2 transform -translate-y-1/2 text-gray-400">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                    </span>
                </div>
            </div>

            <div class="min-h-0 flex-1 overflow-y-auto p-2 space-y-1">
                <template v-if="filteredConversations.length === 0">
                    <div class="p-4 text-center text-gray-500 text-sm">
                        No conversations yet. <a href="{{ route('users') }}" class="text-blue-600 hover:underline">Start a new chat</a>.
                    </div>
                </template>

                <button v-for="conv in filteredConversations"
                        :key="conv.id"
                        @click="selectConversation(conv)"
                        :class="['w-full px-4 py-3 rounded-lg text-left transition flex items-center gap-3 border',
                            activeConversationId === conv.id ? 'bg-blue-50 border-blue-200' : 'bg-white hover:bg-gray-100 border-transparent']">
                    <div class="flex items-center gap-2 flex-shrink-0">
                        <span :class="['w-2 h-2 rounded-full', conv.online ? 'bg-green-500' : 'bg-gray-400']"></span>
                        <span class="text-sm font-medium text-gray-900 truncate max-w-[120px]">@{{ conv.other_user_name }}</span>
                    </div>
                    <div class="flex-1 min-w-0">
                        <p class="text-xs text-gray-600 truncate">@{{ conv.last_message_body || 'No messages yet' }}</p>
                    </div>
                    <span class="text-xs font-medium text-gray-400">@{{ conv.last_message_time }}</span>
                    <span v-if="conv.unread_count > 0"
                          class="w-5 h-5 rounded-full bg-blue-600 text-white text-xs flex items-center justify-center flex-shrink-0">
                        @{{ conv.unread_count }}
                    </span>
                </button>
            </div>

            <div class="p-4 border-t border-gray-200 text-xs text-gray-500 text-center">
                Personal Chat • {{ config('app.name') }}
            </div>
        </div>

        <div class="min-h-0 flex-1 flex-col bg-white relative lg:flex"
             :class="activeConversation ? 'flex' : 'hidden lg:flex'">

            <div v-if="!activeConversation" class="flex-1 flex items-center justify-center">
                <div class="text-center text-gray-500">
                    <svg class="w-16 h-16 mx-auto mb-4 text-gray-300" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1" d="M21 15a2 2 0 01-2 2H7l-4 4V5a2 2 0 012-2h12a2 2 0 012 2z"></path></svg>
                    <h2 class="text-xl font-semibold text-gray-900">Select a conversation</h2>
                    <p class="text-gray-500 mt-1">Start messaging by picking a conversation from the sidebar.</p>
                </div>
            </div>

            <div v-else class="flex min-h-0 flex-1 flex-col bg-gray-50">
                <div class="sticky top-0 z-10 flex shrink-0 items-center justify-between border-b border-gray-200 bg-white px-3 py-3 shadow-sm sm:px-6 sm:py-4">
                    <div class="flex items-center gap-3">
                        <button type="button" @click="closeConversation"
                                class="rounded-lg p-2 text-gray-600 transition hover:bg-gray-100 lg:hidden"
                                aria-label="Back to conversations" title="Back to conversations">
                            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"></path>
                            </svg>
                        </button>
                        <span :class="['w-2 h-2 rounded-full', activeConversation.online ? 'bg-green-500' : 'bg-gray-400']"></span>
                        <div>
                            <h2 class="font-semibold text-gray-900">@{{ activeConversation.other_user_name }}</h2>
                            <p class="text-xs text-gray-500">
                                @{{ activeConversation.online ? 'Online' : formatLastSeen(activeConversation.last_seen_at) }}
                            </p>
                        </div>
                    </div>
                    <div class="flex items-center gap-3">
                        <button type="button" @click="startVoiceCall"
                                :disabled="Boolean(callState || incomingCall)"
                                class="rounded-lg p-2 text-gray-600 transition hover:bg-green-50 hover:text-green-700 disabled:cursor-not-allowed disabled:opacity-40"
                                aria-label="Start voice call" title="Start voice call">
                            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                      d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.128a11.042 11.042 0 005.516 5.516l1.128-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.948V19a2 2 0 01-2 2h-1C9.163 21 3 14.837 3 7V5z"></path>
                            </svg>
                        </button>
                        <button type="button" @click="clearChat" :disabled="clearingChat"
                                class="p-2 hover:bg-red-50 rounded-lg text-gray-600 hover:text-red-600 disabled:opacity-50 transition"
                                aria-label="Clear chat for me" title="Clear chat for me">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                      d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6M9 7V4a1 1 0 011-1h4a1 1 0 011 1v3M4 7h16"></path>
                            </svg>
                        </button>
                        <button class="p-2 hover:bg-gray-100 rounded-lg text-gray-600 transition">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"></path></svg>
                        </button>
                    </div>
                </div>

                <div class="min-h-0 flex-1 overflow-y-auto overscroll-contain p-4 space-y-4" ref="messagesContainer">
                    <div v-for="message in messages" :id="`message-${message.id}`" :key="message.id"
                         @touchstart.passive="touchedMessageId = message.id"
                         :class="['flex gap-3',
                             message.sender_id === currentUserId ? 'flex-row-reverse' : 'flex-row']">
                        <div class="w-8 h-8 rounded-full bg-gray-200 flex-shrink-0 flex items-center justify-center text-xs font-medium text-gray-600">
                            @{{ message.sender_name.charAt(0).toUpperCase() }}
                        </div>
                        <div :class="[
                            message.sender_id === currentUserId
                                ? 'bg-blue-600 text-white'
                                : 'bg-white border border-gray-200 text-gray-900',
                            'relative group max-w-[80%] p-3 rounded-2xl shadow-sm break-words text-sm'
                        ]">
                            <button v-if="message.reply_to"
                                    type="button"
                                    @click.stop="jumpToMessage(message.reply_to.id)"
                                    class="mb-2 block w-full rounded-md border-l-2 border-current/50 bg-black/5 px-2 py-1 text-left text-xs opacity-85 hover:opacity-100">
                                <span class="block font-semibold">@{{ message.reply_to.sender_name }}</span>
                                <span class="block truncate">
                                    @{{ message.reply_to.body || (message.reply_to.has_image ? 'Photo' : 'Message') }}
                                </span>
                            </button>
                            <button v-if="message.has_image && !message.deleted_for_everyone_at"
                                    type="button"
                                    @click.stop="openImageModal(message, $event)"
                                    class="mb-2 block max-w-full rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500"
                                    :aria-label="`View image from ${message.sender_name} full screen`">
                                <img :src="messageImageUrl(message)"
                                     alt="Shared image"
                                     loading="lazy"
                                     decoding="async"
                                     class="max-h-72 max-w-full rounded-lg object-contain sm:max-h-96">
                            </button>
                            <p v-if="message.body"
                               class="leading-relaxed"
                               :class="message.deleted_for_everyone_at ? 'italic opacity-75' : ''">
                                @{{ message.body }}
                            </p>
                            <p class="text-[10px] mt-1 opacity-70 text-right"
                               :class="message.sender_id === currentUserId ? 'text-blue-100' : 'text-gray-400'">
                                @{{ formatTime(message.created_at) }}
                                <span v-if="message.sender_id === currentUserId"
                                      class="ml-1"
                                      :class="message.read_at ? 'text-sky-200' : 'text-blue-200'"
                                      :title="message.read_at ? 'Seen' : 'Sent'"
                                      :aria-label="message.read_at ? 'Seen' : 'Sent'">
                                    @{{ message.read_at ? '✓✓' : '✓' }}
                                </span>
                            </p>
                            <div class="absolute -right-3 -top-3 z-10">
                                <button type="button"
                                        @click.stop="activeMessageMenuId = activeMessageMenuId === message.id ? null : message.id"
                                        class="flex h-7 w-7 items-center justify-center rounded-full border border-gray-200 bg-white text-gray-600 shadow-md transition hover:bg-red-50 hover:text-red-600 focus:outline-none focus:ring-2 focus:ring-blue-500"
                                        :class="touchedMessageId === message.id || activeMessageMenuId === message.id
                                            ? 'opacity-100'
                                            : 'opacity-0 group-hover:opacity-100 group-focus-within:opacity-100'"
                                        aria-label="Delete message"
                                        title="Delete message">
                                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                              d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6M9 7V4a1 1 0 011-1h4a1 1 0 011 1v3M4 7h16"></path>
                                    </svg>
                                </button>
                                <div v-if="activeMessageMenuId === message.id"
                                     class="absolute left-0 top-full z-20 mt-1 w-44 overflow-hidden rounded-lg border border-gray-200 bg-white py-1 text-left text-xs text-gray-800 shadow-lg">
                                    <button v-if="!message.deleted_for_everyone_at"
                                            type="button" @click.stop="replyToMessage(message)"
                                            class="block w-full px-3 py-2 hover:bg-gray-100">
                                        Reply
                                    </button>
                                    <button type="button" @click.stop="deleteMessage(message, 'me')"
                                            class="block w-full px-3 py-2 hover:bg-gray-100">
                                        Delete for me
                                    </button>
                                    <button v-if="message.sender_id === currentUserId && !message.deleted_for_everyone_at"
                                            type="button"
                                            @click.stop="deleteMessage(message, 'everyone')"
                                            class="block w-full px-3 py-2 text-red-600 hover:bg-red-50">
                                        Delete for everyone
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div v-if="typingUser" class="flex gap-3">
                        <div class="w-8 h-8 rounded-full bg-gray-200 flex-shrink-0 flex items-center justify-center text-xs font-medium text-gray-600">
                            @{{ typingUser.charAt(0).toUpperCase() }}
                        </div>
                        <div class="bg-white border border-gray-200 text-gray-900 max-w-[80%] p-3 rounded-2xl shadow-sm">
                            <div class="flex items-center gap-2" :aria-label="`${typingUser} is typing`">
                                <span class="w-1.5 h-1.5 rounded-full bg-gray-400 animate-[typing_1s_ease-in-out_infinite]"></span>
                                <span class="w-1.5 h-1.5 rounded-full bg-gray-400 animate-[typing_1s_ease-in-out_infinite_0.2s]"></span>
                                <span class="w-1.5 h-1.5 rounded-full bg-gray-400 animate-[typing_1s_ease-in-out_infinite_0.4s]"></span>
                                <span class="text-xs text-gray-500">@{{ typingUser }} is typing</span>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="chat-composer sticky bottom-0 z-20 w-full shrink-0 border-t border-gray-200 bg-white px-3 pt-3 sm:px-4 sm:pt-4">
                    <div v-if="replyTarget" class="mb-3 flex items-center gap-3 rounded-lg border-l-4 border-blue-500 bg-blue-50 p-2">
                        <div class="min-w-0 flex-1">
                            <p class="text-xs font-semibold text-blue-800">
                                Replying to @{{ replyTarget.sender_name }}
                            </p>
                            <p class="truncate text-sm text-gray-700">
                                @{{ replyTarget.deleted_for_everyone_at
                                    ? 'This message was deleted'
                                    : replyTarget.body || (replyTarget.has_image ? 'Photo' : 'Message') }}
                            </p>
                        </div>
                        <button type="button" @click="cancelReply"
                                class="rounded-md px-2 py-1 text-sm text-gray-600 hover:bg-blue-100"
                                aria-label="Cancel reply">
                            ×
                        </button>
                    </div>
                    <div v-if="selectedImage" class="mb-3 flex items-center gap-3 rounded-lg bg-gray-50 p-2">
                        <img :src="imagePreviewUrl"
                             alt="Selected image preview"
                             decoding="async"
                             class="h-14 w-14 rounded-md object-cover">
                        <span class="min-w-0 flex-1 truncate text-sm text-gray-700">
                            @{{ selectedImage.name }}
                            <span class="block text-xs text-gray-500">@{{ formatImageSize(selectedImage.size) }}</span>
                        </span>
                        <button type="button" @click="clearSelectedImage"
                                :disabled="imageProcessing || sending"
                                class="rounded-md px-2 py-1 text-sm text-red-600 hover:bg-red-50"
                                aria-label="Remove selected image">
                            Remove
                        </button>
                    </div>
                    <p v-if="imageError" class="mb-2 text-sm text-red-600" role="alert">@{{ imageError }}</p>
                    <p class="mb-2 text-xs text-gray-500">Images are optimized to under 1 MB. Large GIFs are sent as still images.</p>
                    <input ref="imageInput"
                           type="file"
                           accept="image/jpeg,image/png,image/gif,image/webp"
                           :disabled="imageProcessing || sending"
                           class="sr-only"
                           @change="handleImageSelection">
                    <input ref="cameraInput"
                           type="file"
                           accept="image/*"
                           capture="environment"
                           :disabled="imageProcessing || sending"
                           class="sr-only"
                           @change="handleImageSelection">
                    <div class="flex min-w-0 items-center gap-2 sm:gap-3">
                        <button type="button" @click="openImagePicker" :disabled="sending || imageProcessing"
                                class="shrink-0 rounded-xl border border-gray-300 p-3 text-gray-600 transition hover:bg-gray-100 disabled:opacity-50"
                                aria-label="Attach an image" title="Attach an image">
                            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                      d="M4 5a2 2 0 012-2h12a2 2 0 012 2v14a2 2 0 01-2 2H6a2 2 0 01-2-2V5zm4 4h.01M20 15l-5-5L5 20"></path>
                            </svg>
                        </button>
                        <button type="button" @click="openCamera" :disabled="sending || imageProcessing"
                                class="shrink-0 rounded-xl border border-gray-300 p-3 text-gray-600 transition hover:bg-gray-100 disabled:opacity-50"
                                aria-label="Take a photo" title="Take a photo">
                            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                      d="M3 8a2 2 0 012-2h2l1.5-2h5L15 6h2a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V8zm9 8a3 3 0 100-6 3 3 0 000 6z"></path>
                            </svg>
                        </button>
                        <input ref="messageInput" v-model="newMessage" @keyup.enter="sendMessage" @input="typing"
                               :disabled="sending || imageProcessing"
                               placeholder="Type a message..."
                               class="min-w-0 flex-1 rounded-xl border border-gray-300 px-3 py-3 text-base outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-500 sm:px-4 sm:text-sm">
                        <button @click="sendMessage"
                                :disabled="(!newMessage.trim() && !selectedImage) || sending || imageProcessing"
                                class="shrink-0 whitespace-nowrap rounded-xl bg-blue-600 px-4 py-3 font-medium text-white transition hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500 disabled:bg-gray-300 sm:px-6">
                            Send
                        </button>
                    </div>
                    <p v-if="imageProcessing" class="mt-2 text-xs text-gray-500" role="status">Optimizing image…</p>
                    <p v-else-if="sending" class="text-xs text-gray-500 mt-2">Sending...</p>
                </div>
            </div>
        </div>
        <audio ref="remoteAudio" autoplay playsinline></audio>

        <div v-if="incomingCall" class="fixed inset-0 z-50 flex items-center justify-center bg-gray-950/70 p-4">
            <div class="w-full max-w-sm rounded-2xl bg-white p-6 text-center shadow-2xl">
                <div class="mx-auto mb-4 flex h-16 w-16 items-center justify-center rounded-full bg-green-100 text-green-700">
                    <svg class="h-8 w-8" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.128a11.042 11.042 0 005.516 5.516l1.128-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.948V19a2 2 0 01-2 2h-1C9.163 21 3 14.837 3 7V5z"></path>
                    </svg>
                </div>
                <h2 class="text-xl font-semibold text-gray-900">Incoming voice call</h2>
                <p class="mt-2 text-gray-600">
                    @{{ incomingCall.status === 'preparing' ? incomingCall.caller_name + ' is preparing a call…' : incomingCall.caller_name + ' is calling' }}
                </p>
                <p v-if="callError" class="mt-3 text-sm text-red-600">@{{ callError }}</p>
                <div class="mt-6 flex justify-center gap-4">
                    <button type="button" @click="declineVoiceCall"
                            class="rounded-xl bg-red-600 px-5 py-3 font-medium text-white hover:bg-red-700">
                        Decline
                    </button>
                    <button type="button" @click="acceptVoiceCall"
                            :disabled="incomingCall.status !== 'ringing'"
                            class="rounded-xl bg-green-600 px-5 py-3 font-medium text-white hover:bg-green-700 disabled:cursor-not-allowed disabled:opacity-50">
                        Answer
                    </button>
                </div>
            </div>
        </div>

        <div v-if="callState" class="fixed inset-0 z-50 flex items-center justify-center bg-gray-950/80 p-4">
            <div class="max-h-[90vh] w-full max-w-sm overflow-y-auto rounded-2xl bg-white p-6 text-center shadow-2xl">
                <div class="mx-auto mb-4 flex h-16 w-16 items-center justify-center rounded-full bg-blue-100 text-blue-700">
                    <svg class="h-8 w-8" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.128a11.042 11.042 0 005.516 5.516l1.128-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.948V19a2 2 0 01-2 2h-1C9.163 21 3 14.837 3 7V5z"></path>
                    </svg>
                </div>
                <h2 class="text-xl font-semibold text-gray-900">@{{ callState.peerName }}</h2>
                <p class="mt-2 text-gray-600">
                    @{{ callState.phase === 'preparing' ? 'Preparing call…' : callState.phase === 'requesting_microphone' ? 'Allow microphone access…' : callState.phase === 'calling' ? 'Calling…' : callState.phase === 'connecting' ? 'Connecting…' : callState.phase === 'connected' ? 'Connected' : callState.phase === 'reconnecting' ? 'Network interrupted — reconnecting…' : callState.phase === 'declined' ? 'Call declined' : callState.phase === 'missed' ? 'Call not answered' : callState.phase === 'failed' ? 'Call failed' : 'Call ended' }}
                </p>
                <p v-if="callError" class="mt-3 text-sm text-red-600">@{{ callError }}</p>
                <p v-if="callState.relayUnavailable" class="mt-3 text-sm text-amber-700" role="status">
                    Using STUN only—there is no audio relay. Calls may still fail between different networks; try both devices on the same Wi-Fi.
                </p>
                <p v-if="callState.peerReconnecting" class="mt-3 text-sm font-medium text-amber-700" role="status">
                    @{{ callState.peerName }} lost connection. Waiting for them to reconnect…
                </p>
                <p v-else-if="callState.peerMuted" class="mt-3 text-sm text-gray-600" role="status">
                    @{{ callState.peerName }} muted their microphone.
                </p>
                <p v-else-if="callState.peerAudioInactive" class="mt-3 text-sm text-gray-600" role="status">
                    No audio is arriving. They may be quiet, or their microphone or network may have a problem.
                </p>
                <p v-if="callMuted" class="mt-2 text-sm font-medium text-amber-700" role="status">
                    Your microphone is muted.
                </p>
                <div v-if="nativeAudioRouting" class="mt-5 text-left">
                    <label for="call-native-audio-route" class="mb-1 block text-sm font-medium text-gray-700">
                        Audio output
                    </label>
                    <select v-if="callAudioRoutes.length" id="call-native-audio-route" :value="selectedCallAudioRoute"
                            @change="changeCallAudioRoute($event.target.value)"
                            class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-gray-800">
                        <option v-for="route in callAudioRoutes" :key="route.id" :value="route.id">
                            @{{ route.label }}
                        </option>
                    </select>
                    <p v-else class="text-sm text-gray-500">Phone earpiece is selected when available.</p>
                </div>
                <div v-else-if="canSelectCallAudioOutput" class="mt-5 text-left">
                    <label for="call-audio-output" class="mb-1 block text-sm font-medium text-gray-700">
                        Audio output
                    </label>
                    <select id="call-audio-output" :value="selectedCallAudioOutput"
                            @change="changeCallAudioOutput($event.target.value)"
                            class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-gray-800">
                        <option value="">Browser default</option>
                        <option v-for="output in callAudioOutputs" :key="output.deviceId" :value="output.deviceId">
                            @{{ output.label }}
                        </option>
                    </select>
                    <button v-if="canOpenCallAudioPicker" type="button" @click="chooseCallAudioOutput"
                            class="mt-2 text-sm font-medium text-blue-700 underline">
                        Choose audio device
                    </button>
                </div>
                <p v-else class="mt-5 text-sm text-gray-500">
                    Audio output is controlled by your browser on this device. If supported, connect a Bluetooth headset to use it for the call.
                </p>
                <div class="mt-6 flex justify-center gap-4">
                    <button v-if="callState.phase === 'connected'" type="button" @click="toggleCallMute"
                            class="rounded-xl px-5 py-3 font-medium text-white"
                            :class="callMuted ? 'bg-gray-600 hover:bg-gray-700' : 'bg-blue-600 hover:bg-blue-700'">
                        @{{ callMuted ? 'Unmute' : 'Mute' }}
                    </button>
                    <button v-if="!['ended', 'declined', 'missed', 'failed'].includes(callState.phase)"
                            type="button" @click="endVoiceCall"
                            class="rounded-xl bg-red-600 px-5 py-3 font-medium text-white hover:bg-red-700">
                        End call
                    </button>
                </div>
                <template v-if="false">
                    <button type="button" @click="callDiagnosticsVisible = !callDiagnosticsVisible"
                            class="mt-4 text-sm font-medium text-blue-700 underline"
                            :aria-expanded="callDiagnosticsVisible">
                        @{{ callDiagnosticsVisible ? 'Hide diagnostics' : 'Show diagnostics' }}
                    </button>
                    <section v-if="callDiagnosticsVisible"
                             class="mt-3 rounded-lg border border-gray-200 bg-gray-50 p-3 text-left text-xs text-gray-700"
                             aria-label="Call diagnostics">
                        <div class="flex items-center justify-between gap-2">
                            <strong>Call diagnostics</strong>
                            <button type="button" @click="copyCallDiagnostics"
                                    class="rounded border border-gray-300 bg-white px-2 py-1 font-medium">
                                Copy details
                            </button>
                        </div>
                        <p class="mt-2"><strong>Latest:</strong> @{{ callDiagnostics.method }} @{{ callDiagnostics.endpoint }}</p>
                        <p><strong>Result:</strong> @{{ callDiagnostics.result }}</p>
                        <p><strong>WebRTC:</strong> @{{ callState.connectionState || 'not created' }} / ICE @{{ callState.iceConnectionState || 'not started' }}</p>
                        <p v-if="callDiagnostics.error" class="mt-1 break-words text-red-700">
                            <strong>Error:</strong> @{{ callDiagnostics.error }}
                        </p>
                        <p v-if="callDiagnostics.copied" class="mt-1 text-green-700">@{{ callDiagnostics.copied }}</p>
                        <ol class="mt-2 max-h-32 space-y-1 overflow-y-auto border-t border-gray-200 pt-2">
                            <li v-for="(entry, index) in callDiagnostics.history" :key="index" class="break-words">
                                @{{ entry.time }} — @{{ entry.request }} — @{{ entry.result }}<span v-if="entry.error"> — Error: @{{ entry.error }}</span><span v-if="entry.count > 1"> (x@{{ entry.count }})</span>
                            </li>
                        </ol>
                    </section>
                </template>
            </div>
        </div>

        <div v-if="callError && !incomingCall && !callState"
             class="fixed inset-x-4 bottom-4 z-50 mx-auto max-w-lg rounded-xl bg-red-50 p-4 text-sm text-red-800 shadow-lg"
             role="alert">
            <div class="flex items-start justify-between gap-3">
                <span>@{{ callError }}</span>
                <button type="button" @click="callError = ''" class="font-semibold" aria-label="Dismiss">×</button>
            </div>
            <template v-if="false">
                <button type="button" @click="callDiagnosticsVisible = !callDiagnosticsVisible"
                        class="mt-2 font-medium underline"
                        :aria-expanded="callDiagnosticsVisible">
                    @{{ callDiagnosticsVisible ? 'Hide diagnostics' : 'Show diagnostics' }}
                </button>
                <section v-if="callDiagnosticsVisible"
                         class="mt-2 rounded-lg border border-red-200 bg-white p-3 text-left text-xs text-gray-700"
                         aria-label="Call diagnostics">
                    <div class="flex items-center justify-between gap-2">
                        <strong>Call diagnostics</strong>
                        <button type="button" @click="copyCallDiagnostics"
                                class="rounded border border-gray-300 px-2 py-1 font-medium">
                            Copy details
                        </button>
                    </div>
                    <p class="mt-2"><strong>Latest:</strong> @{{ callDiagnostics.method }} @{{ callDiagnostics.endpoint }}</p>
                    <p><strong>Result:</strong> @{{ callDiagnostics.result }}</p>
                    <p v-if="callDiagnostics.error" class="break-words text-red-700">
                        <strong>Error:</strong> @{{ callDiagnostics.error }}
                    </p>
                    <p v-if="callDiagnostics.copied" class="text-green-700">@{{ callDiagnostics.copied }}</p>
                    <ol class="mt-2 max-h-32 space-y-1 overflow-y-auto border-t border-gray-200 pt-2">
                        <li v-for="(entry, index) in callDiagnostics.history" :key="index" class="break-words">
                            @{{ entry.time }} — @{{ entry.request }} — @{{ entry.result }}<span v-if="entry.error"> — Error: @{{ entry.error }}</span><span v-if="entry.count > 1"> (x@{{ entry.count }})</span>
                        </li>
                    </ol>
                </section>
            </template>
        </div>

        <div v-if="showUserList" class="fixed inset-0 z-50 bg-black bg-opacity-50 flex items-center justify-center lg:hidden">
            <div class="bg-white rounded-xl w-full max-w-md p-6 shadow-xl">
                <h2 class="text-xl font-bold mb-6">Start New Conversation</h2>
                <div class="space-y-2">
                    <template v-for="user in users">
                        <button @click="startConversation(user.id)" :key="user.id"
                                class="w-full px-4 py-3 rounded-lg text-left hover:bg-gray-100 transition flex items-center gap-3">
                            <div class="w-8 h-8 rounded-full bg-blue-100 flex items-center justify-center text-blue-600 font-medium text-xs">
                                @{{ user.name.charAt(0).toUpperCase() }}
                            </div>
                            <span class="font-medium text-gray-900">@{{ user.name }}</span>
                        </button>
                    </template>
                </div>
                <button @click="showUserList = false" class="mt-6 w-full py-2 border border-gray-300 rounded-lg text-gray-700 hover:bg-gray-50 transition">
                    Cancel
                </button>
            </div>
        </div>

        <div v-if="imageModalMessageId && currentImageModalMessage"
             class="fixed inset-0 z-[70] flex items-center justify-center bg-black/95 p-4 sm:p-8"
             role="dialog"
             aria-modal="true"
             aria-label="Image viewer"
             @click.self="closeImageModal">
            <button id="image-modal-close" type="button" @click="closeImageModal"
                    class="absolute right-4 top-4 z-10 flex h-11 w-11 items-center justify-center rounded-full bg-white/15 text-3xl leading-none text-white transition hover:bg-white/25 focus:outline-none focus:ring-2 focus:ring-white"
                    aria-label="Close image viewer"
                    title="Close">
                ×
            </button>
            <p class="absolute left-4 top-5 text-sm text-white/80" aria-live="polite">
                @{{ imageModalIndex + 1 }} / @{{ imageModalMessages.length }}
            </p>
            <button type="button" @click.stop="showPreviousImage"
                    :disabled="imageModalIndex <= 0"
                    class="absolute left-3 top-1/2 z-10 flex h-11 w-11 -translate-y-1/2 items-center justify-center rounded-full bg-white/15 text-3xl text-white transition hover:bg-white/25 disabled:cursor-not-allowed disabled:opacity-30 sm:left-6 sm:h-14 sm:w-14"
                    aria-label="Previous image"
                    title="Previous image">
                ‹
            </button>
            <img :src="messageImageUrl(currentImageModalMessage)"
                 :alt="`Image ${imageModalIndex + 1} of ${imageModalMessages.length}`"
                 class="max-h-[85vh] max-w-[75vw] select-none object-contain"
                 decoding="async">
            <button type="button" @click.stop="showNextImage"
                    :disabled="imageModalIndex < 0 || imageModalIndex >= imageModalMessages.length - 1"
                    class="absolute right-3 top-1/2 z-10 flex h-11 w-11 -translate-y-1/2 items-center justify-center rounded-full bg-white/15 text-3xl text-white transition hover:bg-white/25 disabled:cursor-not-allowed disabled:opacity-30 sm:right-6 sm:h-14 sm:w-14"
                    aria-label="Next image"
                    title="Next image">
                ›
            </button>
        </div>

    </div>

    <script>
        const { createApp, ref, computed, watch, nextTick, onMounted, onUnmounted } = Vue;
        const appUrl = @json(rtrim(config('app.url'), '/'));
        const appBasePath = new URL(appUrl).pathname.replace(/\/$/, '');
        const appPath = (path) => `${window.location.origin}${appBasePath}${path}`;
        const setChatViewportHeight = () => {
            document.getElementById('chat-app')?.style.setProperty('--chat-viewport-height', `${window.visualViewport?.height || window.innerHeight}px`);
        };
        setChatViewportHeight();
        window.visualViewport?.addEventListener('resize', setChatViewportHeight);
        window.addEventListener('resize', setChatViewportHeight);

        createApp({
            setup() {
                const currentUserId = @json(auth()->id());
                const conversations = ref(@json($conversations ?? []));
                const activeConversationId = ref(@json($activeConversation->id ?? null));
                const messagesContainer = ref(null);
                const cameraInput = ref(null);
                const activeConversation = ref(
                    conversations.value.find(conversation => conversation.id === activeConversationId.value) || null
                );
                const messages = ref((activeConversation.value?.messages || []).slice().sort(
                    (a, b) => new Date(a.created_at) - new Date(b.created_at)
                ));
                const imageModalMessageId = ref(null);
                const imageModalMessages = computed(() => messages.value.filter(
                    message => message.has_image && !message.deleted_for_everyone_at
                ));
                const currentImageModalMessage = computed(() => imageModalMessages.value.find(
                    message => String(message.id) === imageModalMessageId.value
                ) || null);
                const imageModalIndex = computed(() => imageModalMessages.value.findIndex(
                    message => String(message.id) === imageModalMessageId.value
                ));
                const newMessage = ref('');
                const messageInput = ref(null);
                const replyTarget = ref(null);
                const imageInput = ref(null);
                const selectedImage = ref(null);
                const imagePreviewUrl = ref('');
                const imageError = ref('');
                const imageProcessing = ref(false);
                const searchQuery = ref('');
                const showUserList = ref(false);
                const users = ref(@json($users ?? []));
                const typingUser = ref(null);
                const sending = ref(false);
                const clearingChat = ref(false);
                const callState = ref(null);
                const incomingCall = ref(null);
                const callError = ref('');
                const callDiagnosticsVisible = ref(true);
                const callDiagnostics = ref({
                    checkedAt: 'Not checked yet',
                    method: 'GET',
                    endpoint: '/api/calls/incoming',
                    result: 'Waiting for first check',
                    error: '',
                    copied: '',
                    history: [],
                });
                const callMuted = ref(false);
                const remoteAudio = ref(null);
                const nativeAudioRouting = Boolean(window.AndroidCallAudio);
                const callAudioRoutes = ref([]);
                const selectedCallAudioRoute = ref('');
                const canSelectCallAudioOutput = ref(false);
                const canOpenCallAudioPicker = Boolean(navigator.mediaDevices?.selectAudioOutput);
                const callAudioOutputs = ref([]);
                const selectedCallAudioOutput = ref('');
                const activeMessageMenuId = ref(null);
                const touchedMessageId = ref(null);
                let typingTimeout = null;
                let lastTypingRequestAt = 0;
                let imageModalPreviousOverflow = '';
                let imageModalReturnFocus = null;
                let peerConnection = null;
                let localAudioStream = null;
                let incomingCallPoll = null;
                let activeCallPoll = null;
                let lastIceCandidateId = 0;
                let localCandidateQueue = [];
                let remoteCandidateQueue = [];
                let activeCallPollBusy = false;
                let callFinishTimeout = null;
                let callConnectionTimeout = null;
                let callDisconnectTimeout = null;
                let incomingCallTimeout = null;
                let incomingCallPollBusy = false;
                let incomingCallPollFailures = 0;
                let callAttempt = 0;
                let connectionSignalCallId = null;
                let lastConnectionSignal = null;
                let connectionSignalQueue = Promise.resolve();

                const isCurrentCall = (state, attempt = state.attempt) =>
                    attempt === callAttempt && callState.value?.attempt === attempt;

                const MAX_IMAGE_BYTES = 900 * 1024;
                const MAX_IMAGE_DIMENSION = 1920;

                const messageImageUrl = (message) =>
                    appPath(`/api/messages/${encodeURIComponent(message.id)}/image`);

                const replyToMessage = (message) => {
                    if (message.deleted_for_everyone_at) return;
                    replyTarget.value = message;
                    activeMessageMenuId.value = null;
                    nextTick(() => messageInput.value?.focus());
                };

                const cancelReply = () => {
                    replyTarget.value = null;
                };

                const jumpToMessage = (messageId) => {
                    document.getElementById(`message-${messageId}`)?.scrollIntoView({
                        behavior: 'smooth',
                        block: 'center',
                    });
                };

                const openImageModal = (message, event) => {
                    if (!imageModalMessages.value.some(
                        image => String(image.id) === String(message.id)
                    )) return;
                    imageModalReturnFocus = event?.currentTarget || null;
                    imageModalPreviousOverflow = document.body.style.overflow;
                    document.body.style.overflow = 'hidden';
                    imageModalMessageId.value = String(message.id);
                    nextTick(() => document.getElementById('image-modal-close')?.focus());
                };

                const closeImageModal = () => {
                    if (!imageModalMessageId.value) return;
                    imageModalMessageId.value = null;
                    document.body.style.overflow = imageModalPreviousOverflow;
                    const returnFocus = imageModalReturnFocus;
                    imageModalReturnFocus = null;
                    nextTick(() => {
                        if (returnFocus?.isConnected) returnFocus.focus();
                    });
                };

                const showPreviousImage = () => {
                    if (imageModalIndex.value <= 0) return;
                    imageModalMessageId.value = String(imageModalMessages.value[imageModalIndex.value - 1].id);
                };

                const showNextImage = () => {
                    if (imageModalIndex.value < 0
                        || imageModalIndex.value >= imageModalMessages.value.length - 1) return;
                    imageModalMessageId.value = String(imageModalMessages.value[imageModalIndex.value + 1].id);
                };

                const handleImageModalKeydown = (event) => {
                    if (!imageModalMessageId.value) return;
                    if (event.key === 'Escape') {
                        event.preventDefault();
                        closeImageModal();
                    } else if (event.key === 'ArrowLeft') {
                        event.preventDefault();
                        showPreviousImage();
                    } else if (event.key === 'ArrowRight') {
                        event.preventDefault();
                        showNextImage();
                    }
                };

                watch(currentImageModalMessage, image => {
                    if (imageModalMessageId.value && !image) closeImageModal();
                });

                const formatImageSize = (bytes) =>
                    `${Math.max(1, Math.round(bytes / 1024))} KB`;

                const loadImageForCompression = async (file) => {
                    if (typeof createImageBitmap === 'function') {
                        const bitmap = await createImageBitmap(file);
                        return {
                            source: bitmap,
                            width: bitmap.width,
                            height: bitmap.height,
                            cleanup: () => bitmap.close(),
                        };
                    }

                    const objectUrl = URL.createObjectURL(file);
                    const image = new Image();
                    try {
                        await new Promise((resolve, reject) => {
                            image.onload = resolve;
                            image.onerror = () => reject(new Error('Could not read this image.'));
                            image.src = objectUrl;
                        });
                    } catch (error) {
                        URL.revokeObjectURL(objectUrl);
                        throw error;
                    }

                    return {
                        source: image,
                        width: image.naturalWidth,
                        height: image.naturalHeight,
                        cleanup: () => URL.revokeObjectURL(objectUrl),
                    };
                };

                const canvasToBlob = (canvas, type, quality) => new Promise((resolve, reject) => {
                    canvas.toBlob(blob => {
                        if (blob) resolve(blob);
                        else reject(new Error('Could not optimize this image. Please try another image.'));
                    }, type, quality);
                });

                const optimizeImage = async (file) => {
                    const image = await loadImageForCompression(file);
                    try {
                        if (file.size <= MAX_IMAGE_BYTES
                            && image.width <= MAX_IMAGE_DIMENSION
                            && image.height <= MAX_IMAGE_DIMENSION) {
                            return file;
                        }

                        const canvas = document.createElement('canvas');
                        const context = canvas.getContext('2d');
                        if (!context) throw new Error('Image optimization is not supported by this browser.');

                        let width = Math.min(image.width, MAX_IMAGE_DIMENSION);
                        let height = Math.min(image.height, MAX_IMAGE_DIMENSION);
                        let outputType = 'image/webp';
                        const qualities = [0.82, 0.74, 0.66, 0.58, 0.5];

                        for (let resizeAttempt = 0; resizeAttempt < 6; resizeAttempt++) {
                            canvas.width = width;
                            canvas.height = height;
                            context.clearRect(0, 0, width, height);
                            if (outputType === 'image/jpeg') {
                                context.fillStyle = '#ffffff';
                                context.fillRect(0, 0, width, height);
                            }
                            context.drawImage(image.source, 0, 0, width, height);

                            for (const quality of qualities) {
                                let blob = await canvasToBlob(canvas, outputType, quality);
                                if (outputType === 'image/webp' && blob.type !== 'image/webp') {
                                    outputType = 'image/jpeg';
                                    context.fillStyle = '#ffffff';
                                    context.fillRect(0, 0, width, height);
                                    context.drawImage(image.source, 0, 0, width, height);
                                    blob = await canvasToBlob(canvas, outputType, quality);
                                }
                                if (blob.size <= MAX_IMAGE_BYTES) {
                                    const extension = blob.type === 'image/webp' ? 'webp' : 'jpg';
                                    const name = file.name.replace(/\.[^.]+$/, '') || 'image';
                                    return new File([blob], `${name}-optimized.${extension}`, {
                                        type: blob.type,
                                        lastModified: Date.now(),
                                    });
                                }
                            }

                            width = Math.max(1, Math.round(width * 0.8));
                            height = Math.max(1, Math.round(height * 0.8));
                        }

                        throw new Error('Could not reduce this image below 1 MB. Please choose a smaller image.');
                    } finally {
                        image.cleanup();
                    }
                };

                const updateCallDiagnostics = ({ method, path, result, error = '' }) => {
                    const checkedAt = new Date().toLocaleString();
                    const endpoint = new URL(appPath(path), window.location.origin).pathname
                        .replace(/\/\d+(?=\/|$)/g, '/{id}');
                    const safeError = String(error).slice(0, 300);
                    const request = `${method} ${endpoint}`;
                    const history = callDiagnostics.value.history;
                    const previous = history[history.length - 1];
                    const signature = `${request}|${result}|${safeError}`;
                    if (previous?.signature === signature) {
                        previous.count++;
                        previous.time = checkedAt;
                    } else {
                        history.push({
                            time: checkedAt,
                            request,
                            result,
                            error: safeError,
                            signature,
                            count: 1,
                        });
                    }
                    if (history.length > 20) history.splice(0, history.length - 20);
                    callDiagnostics.value = {
                        checkedAt,
                        method,
                        endpoint,
                        result,
                        error: safeError,
                        copied: '',
                        history,
                    };
                };

                const scheduleIncomingCallPoll = () => {
                    clearTimeout(incomingCallPoll);
                    const delay = callState.value
                        ? 10000
                        : incomingCallPollFailures
                        ? Math.min(30000, 3000 * (2 ** Math.min(incomingCallPollFailures - 1, 3)))
                        : 2000;
                    incomingCallPoll = setTimeout(refreshIncomingCall, delay);
                };

                const copyCallDiagnostics = async () => {
                    const details = [
                        `Time: ${callDiagnostics.value.checkedAt}`,
                        `Request: ${callDiagnostics.value.method} ${callDiagnostics.value.endpoint}`,
                        `Result: ${callDiagnostics.value.result}`,
                        `Error: ${callDiagnostics.value.error || 'None'}`,
                        'Recent call requests:',
                        ...callDiagnostics.value.history.map(entry =>
                            `${entry.time} - ${entry.request} - ${entry.result}${entry.error ? ` - Error: ${entry.error}` : ''}${entry.count > 1 ? ` (x${entry.count})` : ''}`
                        ),
                    ].join('\n');

                    try {
                        await navigator.clipboard.writeText(details);
                        callDiagnostics.value.copied = 'Details copied.';
                    } catch (error) {
                        callDiagnostics.value.copied = 'Copy unavailable; please send the visible details manually.';
                        console.error('Could not copy call diagnostics:', error);
                    }
                };

                const refreshCallAudioRoutes = () => {
                    if (!nativeAudioRouting) return;
                    try {
                        const result = JSON.parse(window.AndroidCallAudio.getAvailableRoutes());
                        callAudioRoutes.value = result.routes || [];
                        selectedCallAudioRoute.value = result.selectedId || '';
                    } catch (error) {
                        console.error('Could not read native call audio routes:', error);
                    }
                };

                const startNativeCallAudio = () => {
                    if (!nativeAudioRouting) return;
                    if (!window.AndroidCallAudio.startCall()) {
                        throw new Error('Could not route call audio on this device.');
                    }
                    refreshCallAudioRoutes();
                };

                const endNativeCallAudio = () => {
                    if (!nativeAudioRouting) return;
                    window.AndroidCallAudio.endCall();
                    callAudioRoutes.value = [];
                    selectedCallAudioRoute.value = '';
                };

                const changeCallAudioRoute = (routeId) => {
                    if (!nativeAudioRouting) return;
                    if (!window.AndroidCallAudio.setAudioRoute(routeId)) {
                        callError.value = 'That audio output is no longer available. Choose another device.';
                    }
                    refreshCallAudioRoutes();
                };

                const refreshCallAudioOutputs = async () => {
                    if (nativeAudioRouting) return;
                    if (!remoteAudio.value || typeof remoteAudio.value.setSinkId !== 'function') {
                        canSelectCallAudioOutput.value = false;
                        return;
                    }

                    canSelectCallAudioOutput.value = true;
                    try {
                        const devices = await navigator.mediaDevices.enumerateDevices();
                        callAudioOutputs.value = devices
                            .filter(device => device.kind === 'audiooutput' && device.deviceId !== 'default')
                            .map((device, index) => ({
                                deviceId: device.deviceId,
                                label: device.label || `Audio output ${index + 1}`,
                            }));
                        selectedCallAudioOutput.value = remoteAudio.value.sinkId || '';
                    } catch (error) {
                        console.error('Could not list call audio outputs:', error);
                    }
                };

                const changeCallAudioOutput = async (deviceId) => {
                    if (!remoteAudio.value || typeof remoteAudio.value.setSinkId !== 'function') return;
                    try {
                        await remoteAudio.value.setSinkId(deviceId);
                        selectedCallAudioOutput.value = deviceId;
                    } catch (error) {
                        callError.value = `Could not switch audio output: ${error.message}`;
                        console.error('Could not switch call audio output:', error);
                    }
                };

                const chooseCallAudioOutput = async () => {
                    if (!navigator.mediaDevices?.selectAudioOutput) return;
                    try {
                        const output = await navigator.mediaDevices.selectAudioOutput();
                        await changeCallAudioOutput(output.deviceId);
                        await refreshCallAudioOutputs();
                    } catch (error) {
                        if (error.name !== 'NotAllowedError' && error.name !== 'AbortError') {
                            callError.value = `Could not choose an audio output: ${error.message}`;
                            console.error('Could not choose call audio output:', error);
                        }
                    }
                };

                const clearSelectedImage = () => {
                    if (imagePreviewUrl.value) URL.revokeObjectURL(imagePreviewUrl.value);
                    selectedImage.value = null;
                    imagePreviewUrl.value = '';
                    imageError.value = '';
                    if (imageInput.value) imageInput.value.value = '';
                    if (cameraInput.value) cameraInput.value.value = '';
                };

                const openImagePicker = () => {
                    if (sending.value || imageProcessing.value) return;
                    imageError.value = '';
                    imageInput.value?.click();
                };

                const openCamera = () => {
                    if (sending.value || imageProcessing.value) return;
                    imageError.value = '';
                    cameraInput.value?.click();
                };

                const handleImageSelection = async (event) => {
                    const file = event.target.files?.[0];
                    event.target.value = '';
                    if (!file) return;

                    const allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
                    if (!allowedTypes.includes(file.type)) {
                        imageError.value = 'Choose a JPEG, PNG, GIF, or WebP image.';
                        return;
                    }
                    if (file.size > 5 * 1024 * 1024) {
                        imageError.value = 'Images must be 5 MB or smaller before optimization.';
                        return;
                    }

                    imageError.value = '';
                    imageProcessing.value = true;
                    try {
                        const optimizedImage = await optimizeImage(file);
                        if (imagePreviewUrl.value) URL.revokeObjectURL(imagePreviewUrl.value);
                        selectedImage.value = optimizedImage;
                        imagePreviewUrl.value = URL.createObjectURL(optimizedImage);
                    } catch (error) {
                        imageError.value = error.message || 'Could not optimize this image.';
                    } finally {
                        imageProcessing.value = false;
                    }
                };

                const callApi = async (path, method = 'GET', payload = null) => {
                    const headers = {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                    };
                    const controller = new AbortController();
                    const timeout = setTimeout(() => controller.abort(), 15000);
                    const options = { method, headers, signal: controller.signal, cache: 'no-store' };

                    if (payload !== null) {
                        headers['Content-Type'] = 'application/json';
                        options.body = JSON.stringify(payload);
                    }

                    try {
                        const response = await fetch(appPath(path), options);
                        const contentType = response.headers.get('content-type') || '';
                        if (!contentType.includes('application/json')) {
                            const message = response.redirected
                                ? 'Request redirected; session may have expired or host URL may be wrong.'
                                : `Unexpected response content type: ${contentType || 'missing'} (HTTP ${response.status}).`;
                            updateCallDiagnostics({
                                method,
                                path,
                                result: `HTTP ${response.status}; non-JSON response`,
                                error: message,
                            });
                            throw new Error(
                                response.redirected
                                    ? 'The call request was redirected. Please sign in again and check the site URL configuration.'
                                    : `The call server returned an unexpected response (${response.status}).`
                            );
                        }
                        const data = await response.json();

                        if (!response.ok) {
                            const message = data.error || data.message || `Call request failed (${response.status})`;
                            updateCallDiagnostics({
                                method,
                                path,
                                result: `HTTP ${response.status}`,
                                error: message,
                            });
                            throw new Error(message);
                        }

                        const summary = path === '/api/calls/incoming'
                            ? data.call ? `HTTP ${response.status}; call ${data.call.status}` : `HTTP ${response.status}; no incoming call`
                            : `HTTP ${response.status}; ${data.status || 'OK'}`;
                        updateCallDiagnostics({ method, path, result: summary });
                        return data;
                    } catch (error) {
                        if (error.name === 'AbortError') {
                            updateCallDiagnostics({
                                method,
                                path,
                                result: 'Request timed out',
                                error: 'Call API did not respond within 15 seconds.',
                            });
                            throw new Error('The call server did not respond within 15 seconds. Check your connection and try again.');
                        }
                        if (!callDiagnostics.value.error || callDiagnostics.value.endpoint !== new URL(appPath(path), window.location.origin).pathname.replace(/\/\d+(?=\/|$)/g, '/{id}')) {
                            updateCallDiagnostics({
                                method,
                                path,
                                result: 'Request failed',
                                error: error.message || 'Network request failed.',
                            });
                        }
                        throw error;
                    } finally {
                        clearTimeout(timeout);
                    }
                };

                const publishConnectionState = (state) => {
                    const callId = callState.value?.id;
                    if (!callId || !callState.value?.hasConnected) return;
                    if (connectionSignalCallId !== callId) {
                        connectionSignalCallId = callId;
                        lastConnectionSignal = null;
                        connectionSignalQueue = Promise.resolve();
                    }
                    const signalKey = `${state}:${callMuted.value}`;
                    if (lastConnectionSignal === signalKey) return;

                    lastConnectionSignal = signalKey;
                    connectionSignalQueue = connectionSignalQueue
                        .catch(() => {})
                        .then(async () => {
                            if (callState.value?.id !== callId) return;
                            await callApi(`/api/calls/${callId}/connection-state`, 'POST', {
                                state,
                                muted: callMuted.value,
                            });
                        })
                        .catch(error => {
                            if (callState.value?.id === callId && lastConnectionSignal === signalKey) {
                                lastConnectionSignal = null;
                            }
                            console.error('Could not share voice-call connection state:', error);
                        });
                };

                const requestCallAudio = async (attempt, state) => {
                    let requestTimedOut = false;
                    let timeoutId;
                    const streamRequest = navigator.mediaDevices.getUserMedia({ audio: true, video: false })
                        .then(stream => {
                            if (requestTimedOut || !isCurrentCall(state, attempt)) {
                                stream.getTracks().forEach(track => track.stop());
                                return null;
                            }
                            return stream;
                        });
                    const timeoutRequest = new Promise((resolve, reject) => {
                        timeoutId = setTimeout(() => {
                            requestTimedOut = true;
                            reject(new Error('Microphone permission timed out. Allow microphone access and try again.'));
                        }, 30000);
                    });

                    try {
                        return await Promise.race([streamRequest, timeoutRequest]);
                    } finally {
                        clearTimeout(timeoutId);
                    }
                };

                const startCallConnectionTimeout = () => {
                    clearTimeout(callConnectionTimeout);
                    const attempt = callState.value?.attempt;
                    callConnectionTimeout = setTimeout(() => {
                        if (callState.value?.attempt !== attempt || peerConnection?.connectionState === 'connected') return;
                        callError.value = 'Could not connect directly. One or both networks may block peer-to-peer calls. Try both devices on the same Wi-Fi network.';
                        finishVoiceCall('failed', true);
                    }, 35000);
                };

                const stopCallMedia = () => {
                    clearInterval(activeCallPoll);
                    activeCallPoll = null;
                    clearTimeout(callConnectionTimeout);
                    callConnectionTimeout = null;
                    clearTimeout(callDisconnectTimeout);
                    callDisconnectTimeout = null;
                    if (peerConnection) {
                        peerConnection.onicecandidate = null;
                        peerConnection.ontrack = null;
                        peerConnection.close();
                        peerConnection = null;
                    }
                    if (localAudioStream) {
                        localAudioStream.getTracks().forEach(track => track.stop());
                        localAudioStream = null;
                    }
                    if (remoteAudio.value) {
                        remoteAudio.value.pause();
                        remoteAudio.value.srcObject = null;
                    }
                    localCandidateQueue = [];
                    remoteCandidateQueue = [];
                    lastIceCandidateId = 0;
                    activeCallPollBusy = false;
                    callMuted.value = false;
                    connectionSignalCallId = null;
                    lastConnectionSignal = null;
                    connectionSignalQueue = Promise.resolve();
                    endNativeCallAudio();
                };

                const finishVoiceCall = (phase, notifyPeer = false) => {
                    const callId = callState.value?.id;
                    const finishedCallAttempt = callState.value?.attempt;
                    callAttempt += 1;
                    if (notifyPeer && callId) {
                        callApi(`/api/calls/${callId}/end`, 'POST').catch(error => {
                            console.error('Could not notify the other participant that the call ended:', error);
                        });
                    }
                    if (callFinishTimeout) clearTimeout(callFinishTimeout);
                    if (callState.value) callState.value.phase = phase;
                    stopCallMedia();
                    callFinishTimeout = setTimeout(() => {
                        if (callState.value?.attempt === finishedCallAttempt) {
                            callState.value = null;
                            callError.value = '';
                        }
                        callFinishTimeout = null;
                    }, 2500);
                };

                const sendIceCandidate = async (callId, candidate) => {
                    try {
                        await callApi(`/api/calls/${callId}/candidates`, 'POST', { candidate });
                    } catch (error) {
                        if (callState.value?.id === callId) {
                            callError.value = error.message;
                        }
                        console.error('Could not send voice-call connection data:', error);
                    }
                };

                const flushLocalCandidates = async () => {
                    if (!callState.value?.id || !localCandidateQueue.length) return;
                    if (callState.value.role === 'caller' && !callState.value.offerReady) return;
                    const queued = localCandidateQueue;
                    localCandidateQueue = [];
                    await Promise.all(queued.map(candidate =>
                        sendIceCandidate(callState.value.id, candidate)
                    ));
                };

                const flushRemoteCandidates = async () => {
                    if (!peerConnection?.remoteDescription || !remoteCandidateQueue.length) return;
                    const queued = remoteCandidateQueue;
                    remoteCandidateQueue = [];
                    for (const candidate of queued) {
                        await peerConnection.addIceCandidate(new RTCIceCandidate(candidate));
                    }
                };

                const fetchCallIceServers = async () => {
                    const data = await callApi('/api/calls/ice-servers');
                    if (!Array.isArray(data.ice_servers)) {
                        throw new Error('The call server returned invalid ICE server settings.');
                    }
                    return {
                        iceServers: data.ice_servers,
                        relayAvailable: Boolean(data.relay_available),
                    };
                };

                const createPeerConnection = (iceServers) => {
                    peerConnection = new RTCPeerConnection({
                        iceServers,
                    });
                    peerConnection.onicecandidate = event => {
                        if (!event.candidate) return;
                        const candidate = event.candidate.toJSON();
                        if (callState.value?.id
                            && (callState.value.role !== 'caller' || callState.value.offerReady)) {
                            sendIceCandidate(callState.value.id, candidate);
                        } else {
                            localCandidateQueue.push(candidate);
                        }
                    };
                    peerConnection.ontrack = event => {
                        if (!remoteAudio.value) return;
                        remoteAudio.value.srcObject = event.streams[0] || new MediaStream([event.track]);
                        const track = event.track;
                        track.onmute = () => {
                            if (callState.value) callState.value.peerAudioInactive = true;
                        };
                        track.onunmute = () => {
                            if (callState.value) callState.value.peerAudioInactive = false;
                        };
                        callState.value.peerAudioInactive = track.muted;
                        if (nativeAudioRouting) window.AndroidCallAudio.reapplyAudioRoute();
                        refreshCallAudioRoutes();
                        refreshCallAudioOutputs();
                        remoteAudio.value.play().catch(error => {
                            callError.value = 'Tap the call screen to allow audio playback.';
                            console.warn('Remote audio playback needs user interaction:', error);
                        });
                    };
                    peerConnection.oniceconnectionstatechange = () => {
                        if (!callState.value || !peerConnection) return;
                        callState.value.iceConnectionState = peerConnection.iceConnectionState;
                        updateCallDiagnostics({
                            method: 'WEBRTC',
                            path: '/api/calls/media',
                            result: `ICE ${peerConnection.iceConnectionState}`,
                            error: ['failed', 'disconnected'].includes(peerConnection.iceConnectionState)
                                ? 'The direct network path is interrupted.'
                                : '',
                        });
                    };
                    peerConnection.onconnectionstatechange = () => {
                        if (!callState.value) return;
                        callState.value.connectionState = peerConnection.connectionState;
                        updateCallDiagnostics({
                            method: 'WEBRTC',
                            path: '/api/calls/media',
                            result: `Peer connection ${peerConnection.connectionState}`,
                            error: ['failed', 'disconnected'].includes(peerConnection.connectionState)
                                ? 'The direct media connection is interrupted.'
                                : '',
                        });
                        if (peerConnection.connectionState === 'connected') {
                            clearTimeout(callConnectionTimeout);
                            callConnectionTimeout = null;
                            clearTimeout(callDisconnectTimeout);
                            callDisconnectTimeout = null;
                            callState.value.phase = 'connected';
                            callState.value.hasConnected = true;
                            callError.value = '';
                            publishConnectionState('connected');
                        } else if (peerConnection.connectionState === 'disconnected') {
                            callState.value.phase = 'reconnecting';
                            if (callState.value.hasConnected) publishConnectionState('reconnecting');
                            clearTimeout(callDisconnectTimeout);
                            const disconnectedCallAttempt = callState.value.attempt;
                            const disconnectedPeer = peerConnection;
                            callDisconnectTimeout = setTimeout(() => {
                                if (callState.value?.attempt !== disconnectedCallAttempt
                                    || peerConnection !== disconnectedPeer
                                    || peerConnection.connectionState === 'connected') return;
                                callError.value = 'Connection was lost. The call has ended.';
                                finishVoiceCall('failed', true);
                            }, 15000);
                        } else if (peerConnection.connectionState === 'failed') {
                            if (callState.value.hasConnected) {
                                callState.value.phase = 'reconnecting';
                                publishConnectionState('reconnecting');
                                clearTimeout(callDisconnectTimeout);
                                const failedCallAttempt = callState.value.attempt;
                                const failedPeer = peerConnection;
                                callDisconnectTimeout = setTimeout(() => {
                                    if (callState.value?.attempt !== failedCallAttempt
                                        || peerConnection !== failedPeer
                                        || peerConnection.connectionState === 'connected') return;
                                    callError.value = 'Connection could not be restored. The call has ended.';
                                    finishVoiceCall('failed', true);
                                }, 15000);
                                return;
                            }
                            callError.value = 'Could not establish a direct media connection. Try both devices on the same Wi-Fi network.';
                            updateCallDiagnostics({
                                method: 'WEBRTC',
                                path: '/api/calls/media',
                                result: 'Direct media connection failed',
                                error: callError.value,
                            });
                            finishVoiceCall('failed', true);
                        }
                    };
                };

                const applyRemoteCandidates = async (candidates) => {
                    for (const entry of candidates) {
                        lastIceCandidateId = Math.max(lastIceCandidateId, Number(entry.id));
                        const candidate = typeof entry.candidate === 'string'
                            ? JSON.parse(entry.candidate)
                            : entry.candidate;
                        if (peerConnection?.remoteDescription) {
                            await peerConnection.addIceCandidate(new RTCIceCandidate(candidate));
                        } else {
                            remoteCandidateQueue.push(candidate);
                        }
                    }
                };

                const pollActiveCall = async () => {
                    if (!callState.value?.id || activeCallPollBusy) return;
                    activeCallPollBusy = true;
                    try {
                        const callId = callState.value.id;
                        const data = await callApi(
                            `/api/calls/${callId}?after_id=${lastIceCandidateId}`
                        );

                        if (['declined', 'ended', 'missed'].includes(data.status)) {
                            finishVoiceCall(data.status);
                            return;
                        }
                        const peerRole = callState.value.role === 'caller' ? 'callee' : 'caller';
                        callState.value.peerReconnecting = data.status === 'reconnecting_both'
                            || data.status === `reconnecting_${peerRole}`;
                        callState.value.peerConnectionState = data.peer_connection_state || 'connecting';
                        callState.value.peerMuted = Boolean(data.peer_muted);
                        if (callState.value.hasConnected) {
                            publishConnectionState(callState.value.phase === 'reconnecting'
                                ? 'reconnecting'
                                : 'connected');
                        }

                        if (callState.value.role === 'caller'
                            && data.status === 'accepted'
                            && data.answer_sdp
                            && !peerConnection.remoteDescription) {
                            await peerConnection.setRemoteDescription(JSON.parse(data.answer_sdp));
                            await flushRemoteCandidates();
                            if (callState.value?.role === 'caller') {
                                callState.value.phase = 'connecting';
                            }
                            startCallConnectionTimeout();
                        }

                        await applyRemoteCandidates(data.candidates || []);
                    } catch (error) {
                        callError.value = error.message;
                        updateCallDiagnostics({
                            method: 'POLL',
                            path: `/api/calls/${callState.value?.id || 'active'}`,
                            result: 'Call signaling failed',
                            error: error.message,
                        });
                        console.error('Voice-call signaling poll failed:', error);
                    } finally {
                        activeCallPollBusy = false;
                    }
                };

                const startActiveCallPolling = () => {
                    clearInterval(activeCallPoll);
                    pollActiveCall();
                    activeCallPoll = setInterval(pollActiveCall, 2500);
                };

                const startVoiceCall = async () => {
                    if (!activeConversation.value || callState.value || incomingCall.value) return;
                    callError.value = '';
                    const conversationId = activeConversationId.value;
                    const attempt = ++callAttempt;
                    let state = {
                        id: null,
                        role: 'caller',
                        attempt,
                        offerReady: false,
                        peerName: activeConversation.value.other_user_name,
                        peerReconnecting: false,
                        phase: 'preparing',
                    };
                    callState.value = state;
                    state = callState.value;

                    try {
                        if (!navigator.mediaDevices?.getUserMedia || !window.RTCPeerConnection) {
                            throw new Error('Voice calls need a supported browser and a secure HTTPS connection.');
                        }
                        const { iceServers, relayAvailable } = await fetchCallIceServers();
                        state.relayUnavailable = !relayAvailable;

                        const data = await callApi(`/api/conversations/${conversationId}/calls`, 'POST');
                        if (!isCurrentCall(state, attempt)) {
                            callApi(`/api/calls/${data.call.id}/end`, 'POST').catch(endError => {
                                console.error('Could not cancel the voice call after it was ended locally:', endError);
                            });
                            return;
                        }
                        state.id = data.call.id;
                        state.peerName = data.call.callee_name;
                        startActiveCallPolling();

                        createPeerConnection(iceServers);
                        const audioTransceiver = peerConnection.addTransceiver('audio', { direction: 'sendrecv' });

                        const offer = await peerConnection.createOffer();
                        if (!isCurrentCall(state, attempt)) return;
                        await peerConnection.setLocalDescription(offer);
                        if (!isCurrentCall(state, attempt)) return;
                        await callApi(`/api/calls/${state.id}/offer`, 'POST', {
                            offer_sdp: JSON.stringify(peerConnection.localDescription),
                        });
                        if (!isCurrentCall(state, attempt)) return;
                        state.offerReady = true;
                        state.phase = 'calling';
                        await flushLocalCandidates();
                        if (!isCurrentCall(state, attempt)) return;

                        state.phase = 'requesting_microphone';
                        const stream = await requestCallAudio(attempt, state);
                        if (!stream) return;
                        localAudioStream = stream;
                        startNativeCallAudio();
                        await audioTransceiver.sender.replaceTrack(stream.getAudioTracks()[0]);
                        if (!isCurrentCall(state, attempt)) return;
                        state.phase = peerConnection.remoteDescription ? 'connecting' : 'calling';
                    } catch (error) {
                        console.error('Could not start voice call:', error);
                        if (attempt === callAttempt) {
                            updateCallDiagnostics({
                                method: 'SETUP',
                                path: state.id ? `/api/calls/${state.id}/setup` : `/api/conversations/${conversationId}/calls`,
                                result: 'Call setup failed',
                                error: error.message,
                            });
                            if (state.id) {
                                callApi(`/api/calls/${state.id}/end`, 'POST').catch(endError => {
                                    console.error('Could not end the call after setup failed:', endError);
                                });
                            }
                            stopCallMedia();
                            callError.value = error.message;
                            callState.value = null;
                        }
                    }
                };

                const refreshIncomingCall = async () => {
                    if (callState.value) {
                        scheduleIncomingCallPoll();
                        return;
                    }
                    if (incomingCallPollBusy) return;
                    clearTimeout(incomingCallPoll);
                    incomingCallPollBusy = true;
                    let requestSucceeded = false;
                    try {
                        const data = await callApi('/api/calls/incoming');
                        if (!Object.prototype.hasOwnProperty.call(data, 'call')) {
                            throw new Error('The call server returned an invalid incoming-call response.');
                        }
                        requestSucceeded = true;
                        if (callState.value) return;
                        incomingCallPollFailures = 0;
                        callError.value = '';
                        if (data.call) {
                            if (String(incomingCall.value?.id) !== String(data.call.id)) {
                                incomingCall.value = data.call;
                                clearTimeout(incomingCallTimeout);
                                const remainingMs = Math.max(
                                    0,
                                    new Date(data.call.expires_at).getTime() - Date.now()
                                );
                                incomingCallTimeout = setTimeout(() => {
                                    if (incomingCall.value?.id === data.call.id) {
                                        incomingCall.value = null;
                                        callError.value = 'Missed call.';
                                    }
                                }, remainingMs);
                            } else {
                                incomingCall.value = {
                                    ...incomingCall.value,
                                    status: data.call.status,
                                    offer_sdp: data.call.offer_sdp,
                                };
                            }
                        } else if (incomingCall.value) {
                            incomingCall.value = null;
                            clearTimeout(incomingCallTimeout);
                            incomingCallTimeout = null;
                        }
                    } catch (error) {
                        callError.value = error.message || 'Could not check for incoming voice calls.';
                        updateCallDiagnostics({
                            method: 'POLL',
                            path: '/api/calls/incoming',
                            result: 'Incoming call check failed',
                            error: callError.value,
                        });
                        console.error('Could not check for incoming voice calls:', error);
                    } finally {
                        incomingCallPollBusy = false;
                        if (!requestSucceeded) incomingCallPollFailures++;
                        scheduleIncomingCallPoll();
                    }
                };

                const handleCallVisibilityChange = () => {
                    if (!document.hidden) {
                        clearTimeout(incomingCallPoll);
                        refreshIncomingCall();
                    }
                };

                const acceptVoiceCall = async () => {
                    const call = incomingCall.value;
                    if (!call || call.status !== 'ringing' || callState.value) return;
                    clearTimeout(incomingCallTimeout);
                    incomingCall.value = null;
                    callError.value = '';
                    const attempt = ++callAttempt;

                    try {
                        if (!navigator.mediaDevices?.getUserMedia || !window.RTCPeerConnection) {
                            throw new Error('Voice calls need a supported browser and a secure HTTPS connection.');
                        }
                        const { iceServers, relayAvailable } = await fetchCallIceServers();

                        let state = {
                            id: call.id,
                            role: 'callee',
                            attempt,
                            peerName: call.caller_name,
                            peerReconnecting: false,
                            relayUnavailable: !relayAvailable,
                            phase: 'connecting',
                        };
                        callState.value = state;
                        state = callState.value;
                        state.phase = 'requesting_microphone';
                        const conversation = conversations.value.find(
                            item => String(item.id) === String(call.conversation_id)
                        );
                        if (conversation) selectConversation(conversation);

                        const stream = await requestCallAudio(attempt, state);
                        if (!stream) return;
                        localAudioStream = stream;
                        startNativeCallAudio();
                        createPeerConnection(iceServers);
                        await peerConnection.setRemoteDescription(JSON.parse(call.offer_sdp));
                        if (!isCurrentCall(state, attempt)) return;
                        localAudioStream.getAudioTracks().forEach(track => peerConnection.addTrack(track, localAudioStream));
                        await flushRemoteCandidates();

                        state.phase = 'connecting';
                        const answer = await peerConnection.createAnswer();
                        await peerConnection.setLocalDescription(answer);
                        if (!isCurrentCall(state, attempt)) return;
                        await callApi(`/api/calls/${call.id}/accept`, 'POST', {
                            answer_sdp: JSON.stringify(peerConnection.localDescription),
                        });
                        if (!isCurrentCall(state, attempt)) {
                            callApi(`/api/calls/${call.id}/end`, 'POST').catch(endError => {
                                console.error('Could not end the call after it was ended locally:', endError);
                            });
                            return;
                        }
                        await flushLocalCandidates();
                        if (!isCurrentCall(state, attempt)) return;
                        startCallConnectionTimeout();
                        startActiveCallPolling();
                    } catch (error) {
                        console.error('Could not answer voice call:', error);
                        if (attempt === callAttempt) {
                            updateCallDiagnostics({
                                method: 'SETUP',
                                path: `/api/calls/${call.id}/answer`,
                                result: 'Answer setup failed',
                                error: error.message,
                            });
                            callApi(`/api/calls/${call.id}/decline`, 'POST').catch(declineError => {
                                console.error('Could not decline the failed incoming call:', declineError);
                            });
                            stopCallMedia();
                            callError.value = error.message;
                            callState.value = null;
                        }
                    }
                };

                const declineVoiceCall = async () => {
                    const call = incomingCall.value;
                    if (!call) return;
                    try {
                        await callApi(`/api/calls/${call.id}/decline`, 'POST');
                        incomingCall.value = null;
                        callError.value = '';
                        clearTimeout(incomingCallTimeout);
                    } catch (error) {
                        callError.value = error.message;
                        console.error('Could not decline voice call:', error);
                    }
                };

                const endVoiceCall = async () => {
                    if (!callState.value) return;
                    const shouldNotify = Boolean(callState.value.id);
                    finishVoiceCall('ended', shouldNotify);
                };

                const toggleCallMute = () => {
                    if (!localAudioStream) return;
                    callMuted.value = !callMuted.value;
                    localAudioStream.getAudioTracks().forEach(track => {
                        track.enabled = !callMuted.value;
                    });
                    publishConnectionState(callState.value?.phase === 'reconnecting'
                        ? 'reconnecting'
                        : 'connected');
                };

                const filteredConversations = computed(() => {
                    return conversations.value.filter(c =>
                        c.other_user_name.toLowerCase().includes(searchQuery.value.toLowerCase())
                    );
                });

                const formatTime = (timestamp) => {
                    const date = new Date(timestamp);
                    return date.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
                };

                const formatLastSeen = (timestamp) => {
                    if (!timestamp) return 'Last seen: unknown';

                    const date = new Date(timestamp);
                    if (Number.isNaN(date.getTime())) return 'Last seen: unknown';

                    const today = new Date();
                    const yesterday = new Date();
                    yesterday.setDate(today.getDate() - 1);
                    const time = formatTime(timestamp);

                    if (date.toDateString() === today.toDateString()) return `Last seen today at ${time}`;
                    if (date.toDateString() === yesterday.toDateString()) return `Last seen yesterday at ${time}`;

                    return `Last seen ${date.toLocaleDateString()} at ${time}`;
                };

                const scrollToBottom = () => {
                    nextTick(() => {
                        requestAnimationFrame(() => {
                            const container = messagesContainer.value;
                            if (container) container.scrollTop = container.scrollHeight;
                        });
                    });
                };

                const closeConversation = () => {
                    closeImageModal();
                    cancelReply();
                    activeConversationId.value = null;
                    activeConversation.value = null;
                    messages.value = [];
                    typingUser.value = null;
                };

                const addMessage = (message) => {
                    if (messages.value.some(existing => String(existing.id) === String(message.id))) return;

                    messages.value = [...messages.value, message].sort(
                        (a, b) => new Date(a.created_at) - new Date(b.created_at)
                    );
                    scrollToBottom();
                };

                const deleteMessage = async (message, scope) => {
                    activeMessageMenuId.value = null;
                    if (scope === 'everyone' && !window.confirm('Delete this message for everyone?')) return;
                    if (scope === 'me' && !window.confirm('Delete this message for you?')) return;

                    try {
                        const response = await fetch(appPath(`/api/messages/${message.id}`), {
                            method: 'DELETE',
                            headers: {
                                'Content-Type': 'application/json',
                                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                                'Accept': 'application/json',
                            },
                            body: JSON.stringify({ scope }),
                        });
                        if (!response.ok) {
                            throw new Error(`Message deletion failed (${response.status})`);
                        }

                        const data = await response.json();
                        if (scope === 'me') {
                            if (String(replyTarget.value?.id) === String(data.message_id)) cancelReply();
                            messages.value = messages.value.filter(
                                existing => String(existing.id) !== String(data.message_id)
                            );
                            const conversation = conversations.value.find(
                                item => item.id === message.conversation_id
                            );
                            if (conversation?.messages) {
                                conversation.messages = conversation.messages.filter(
                                    item => String(item.id) !== String(message.id)
                                );
                                updateConversationPreview(conversation);
                                if (message.sender_id !== currentUserId
                                    && !message.read_at
                                    && conversation.unread_count > 0) {
                                    conversation.unread_count -= 1;
                                }
                            }
                        } else {
                            const index = messages.value.findIndex(
                                existing => String(existing.id) === String(data.message.id)
                            );
                            if (index !== -1) messages.value[index] = data.message;
                            const conversation = conversations.value.find(
                                item => item.id === message.conversation_id
                            );
                            if (conversation?.messages) {
                                const conversationMessage = conversation.messages.find(
                                    item => String(item.id) === String(message.id)
                                );
                                if (conversationMessage) Object.assign(conversationMessage, data.message);
                                updateConversationPreview(conversation);
                            }
                        }
                    } catch (error) {
                        console.error('Delete message error:', error);
                        alert('Failed to delete message. Please try again.');
                    }
                };

                const clearChat = async () => {
                    if (!activeConversationId.value || clearingChat.value) return;
                    if (!window.confirm('Clear this entire chat for you? The other person will still see their messages.')) return;

                    clearingChat.value = true;
                    try {
                        const response = await fetch(
                            appPath(`/api/conversations/${activeConversationId.value}/messages`),
                            {
                                method: 'DELETE',
                                headers: {
                                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                                    'Accept': 'application/json',
                                },
                            }
                        );
                        if (!response.ok) {
                            throw new Error(`Clear chat failed (${response.status})`);
                        }

                        messages.value = [];
                        activeMessageMenuId.value = null;
                        cancelReply();
                        const conversation = conversations.value.find(
                            item => item.id === activeConversationId.value
                        );
                        if (conversation) {
                            conversation.messages = [];
                            conversation.last_message_id = null;
                            conversation.last_message_body = null;
                            conversation.last_message_time = null;
                            conversation.unread_count = 0;
                        }
                    } catch (error) {
                        console.error('Clear chat error:', error);
                        alert('Failed to clear chat. Please try again.');
                    } finally {
                        clearingChat.value = false;
                    }
                };

                const updateConversationPreview = (conversation) => {
                    const latestMessage = (conversation.messages || [])
                        .slice()
                        .sort((a, b) => new Date(b.created_at) - new Date(a.created_at))[0];
                    conversation.last_message_id = latestMessage?.id ?? null;
                    conversation.last_message_body = latestMessage
                        ? (latestMessage.body || (latestMessage.has_image ? 'Image' : null))
                        : null;
                    conversation.last_message_time = latestMessage
                        ? formatTime(latestMessage.created_at)
                        : null;
                };

                const selectConversation = (conv) => {
                    closeImageModal();
                    cancelReply();
                    activeConversationId.value = conv.id;
                    activeConversation.value = conv;
                    messages.value = (conv.messages || []).slice().sort(
                        (a, b) => new Date(a.created_at) - new Date(b.created_at)
                    );
                    typingUser.value = null;
                    showUserList.value = false;
                    scrollToBottom();
                };

                const startConversation = async (userId) => {
                    showUserList.value = false;

                    try {
                        const response = await fetch(appPath('/conversations'), {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                            },
                            body: JSON.stringify({ user_id: userId }),
                        });

                        if (!response.ok) {
                            throw new Error(`Conversation request failed (${response.status})`);
                        }

                        window.location.assign(response.url);
                    } catch (error) {
                        console.error('Start conversation error:', error);
                        alert('Failed to start conversation. Please try again.');
                    }
                };
                const sendMessage = async () => {
                    if ((!newMessage.value.trim() && !selectedImage.value)
                        || !activeConversationId.value
                        || sending.value
                        || imageProcessing.value) return;

                    sending.value = true;
                    const body = newMessage.value;
                    const image = selectedImage.value;
                    const replyTo = replyTarget.value;
                    const conversationId = activeConversationId.value;
                    const payload = new FormData();
                    payload.append('conversation_id', conversationId);
                    payload.append('body', body);
                    if (image) payload.append('image', image);
                    if (replyTo) payload.append('reply_to_message_id', replyTo.id);

                    try {
                        const response = await fetch(appPath('/api/messages'), {
                            method: 'POST',
                            headers: {
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                            },
                            body: payload,
                        });

                        const result = await response.json().catch(() => ({}));
                        if (!response.ok) {
                            throw new Error(result.error || result.message || `Message request failed (${response.status})`);
                        }

                        newMessage.value = '';
                        cancelReply();
                        if (selectedImage.value === image) clearSelectedImage();
                        imageError.value = '';
                        addMessage(result.message);
                        const conv = conversations.value.find(c => c.id === conversationId);
                        if (conv) {
                            conv.messages = conv.messages || [];
                            conv.messages.push(result.message);
                            conv.last_message_body = body.trim() || (result.message.has_image ? 'Image' : '');
                            conv.last_message_time = formatTime(result.message.created_at);
                            conv.last_message_id = result.message.id;
                            conv.updated_at = result.message.created_at;
                        }
                    } catch (error) {
                        console.error('Send error:', error);
                        imageError.value = error.message || 'Failed to send message. Please try again.';
                    } finally {
                        sending.value = false;
                    }
                };

                const typing = () => {
                    if (activeConversationId.value && newMessage.value.trim()) {
                        const now = Date.now();
                        if (now - lastTypingRequestAt >= 2000) {
                            lastTypingRequestAt = now;
                            fetch(appPath(`/api/conversations/${activeConversationId.value}/typing`), {
                                method: 'POST',
                                headers: {
                                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                                    'Accept': 'application/json',
                                },
                            }).then(response => {
                                if (!response.ok) {
                                    throw new Error(`Typing status failed (${response.status})`);
                                }
                            }).catch(error => console.error('Typing status error:', error));
                        }
                    }

                    if (window.echo && activeConversationId.value) {
                        window.echo.private('chat.' + activeConversationId.value)
                            .whisper('typing', {
                                user: currentUserId,
                                name: @json(auth()->user()->name ?? 'User')
                            });
                    }
                    clearTimeout(typingTimeout);
                };
                let echo = null;
                let messagePoll = null;
                let presencePoll = null;

                const refreshMessages = async () => {
                    if (!activeConversationId.value) return;

                    try {
                        const response = await fetch(appPath(`/api/conversations/${activeConversationId.value}/messages`));
                        if (!response.ok) {
                            throw new Error(`Message refresh failed (${response.status})`);
                        }

                        const data = await response.json();
                        const mergedMessages = new Map(
                            messages.value.map(message => [String(message.id), message])
                        );
                        (data.data || []).forEach(message => {
                            mergedMessages.set(String(message.id), {
                                ...message,
                                sender_name: message.sender_name || message.sender?.name || 'Unknown user',
                            });
                        });

                        const updatedMessages = [...mergedMessages.values()].sort(
                            (a, b) => new Date(a.created_at) - new Date(b.created_at)
                        );
                        const hasMessageChanges = updatedMessages.length !== messages.value.length
                            || updatedMessages.some((message, index) => {
                                const previous = messages.value[index];
                                return !previous
                                    || String(previous.id) !== String(message.id)
                                    || previous.read_at !== message.read_at
                                    || previous.body !== message.body
                                    || previous.deleted_for_everyone_at !== message.deleted_for_everyone_at;
                            });
                        if (hasMessageChanges) {
                            messages.value = updatedMessages;
                            const conversation = conversations.value.find(
                                item => item.id === activeConversationId.value
                            );
                            if (conversation) {
                                conversation.messages = updatedMessages;
                                updateConversationPreview(conversation);
                            }
                            scrollToBottom();
                        }
                        typingUser.value = data.typing_users?.[0]?.name || null;
                    } catch (error) {
                        console.error('Message refresh error:', error);
                    }
                };

                const refreshPresence = async () => {
                    try {
                        const response = await fetch(appPath('/api/presence'), {
                            method: 'POST',
                            headers: {
                                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                                'Accept': 'application/json',
                            },
                        });
                        if (!response.ok) {
                            throw new Error(`Presence refresh failed (${response.status})`);
                        }

                        const data = await response.json();
                        const statuses = new Map((data.users || []).map(user => [String(user.id), user]));
                        conversations.value.forEach(conversation => {
                            const status = statuses.get(String(conversation.other_user_id));
                            if (status) {
                                conversation.online = status.online;
                                conversation.last_seen_at = status.last_seen_at;
                            }
                        });
                    } catch (error) {
                        console.error('Presence refresh error:', error);
                    }
                };

                onMounted(() => {
                    refreshIncomingCall();
                    document.addEventListener('keydown', handleImageModalKeydown);
                    document.addEventListener('visibilitychange', handleCallVisibilityChange);
                    window.addEventListener('native-audio-routes-changed', refreshCallAudioRoutes);
                    refreshCallAudioOutputs();
                    navigator.mediaDevices?.addEventListener('devicechange', refreshCallAudioOutputs);

                    const pusherKey = @json(config('broadcasting.connections.pusher.key'));

                    if (pusherKey && typeof Echo !== 'undefined') {
                        try {
                            echo = new Echo({
                                broadcaster: 'pusher',
                                key: pusherKey,
                                cluster: @json(config('broadcasting.connections.pusher.options.cluster')),
                                forceTLS: true,
                                enabledTransports: ['wss'],
                            });
                            window.echo = echo;

                            echo.join('online')
                                .here((users) => {
                                    users.forEach(user => {
                                        const conv = conversations.value.find(c => String(c.other_user_id) === String(user.id));
                                        if (conv) conv.online = true;
                                    });
                                })
                                .joining((user) => {
                                    const conv = conversations.value.find(c => String(c.other_user_id) === String(user.id));
                                    if (conv) conv.online = true;
                                })
                                .leaving((user) => {
                                    const conv = conversations.value.find(c => String(c.other_user_id) === String(user.id));
                                    if (conv) conv.online = false;
                                });

                            conversations.value.forEach(conv => {
                                if (conv.id) {
                                    echo.private('chat.' + conv.id)
                                        .listen('.MessageSent', (event) => {
                                            if (activeConversationId.value === conv.id) {
                                                addMessage(event);
                                            }
                                            const currentConversation = conversations.value.find(c => c.id === conv.id);
                                            if (currentConversation) {
                                                currentConversation.messages = currentConversation.messages || [];
                                                currentConversation.messages.push(event);
                                                currentConversation.last_message_body = event.body || (event.has_image ? 'Image' : '');
                                                currentConversation.last_message_time = formatTime(event.created_at);
                                                currentConversation.last_message_id = event.id;
                                                currentConversation.updated_at = event.created_at;
                                                if (activeConversationId.value !== conv.id) {
                                                    currentConversation.unread_count = (currentConversation.unread_count || 0) + 1;
                                                }
                                            }
                                        })
                                        .listenForWhisper('typing', (event) => {
                                            if (activeConversationId.value === conv.id) {
                                                typingUser.value = event.name;
                                                setTimeout(() => {
                                                    if (typingUser.value === event.name) typingUser.value = null;
                                                }, 3000);
                                            }
                                        });
                                }
                            });
                        } catch (error) {
                            console.error('Realtime connection error; polling remains active:', error);
                        }
                    }

                    scrollToBottom();
                    refreshMessages();
                    refreshPresence();
                    messagePoll = setInterval(refreshMessages, 3000);
                    presencePoll = setInterval(refreshPresence, 15000);
                });

                onUnmounted(() => {
                    document.removeEventListener('keydown', handleImageModalKeydown);
                    if (imageModalMessageId.value) {
                        document.body.style.overflow = imageModalPreviousOverflow;
                    }
                    if (echo) {
                        echo.disconnect();
                    }
                    clearInterval(messagePoll);
                    clearInterval(presencePoll);
                    clearTimeout(incomingCallPoll);
                    clearTimeout(incomingCallTimeout);
                    document.removeEventListener('visibilitychange', handleCallVisibilityChange);
                    window.removeEventListener('native-audio-routes-changed', refreshCallAudioRoutes);
                    navigator.mediaDevices?.removeEventListener('devicechange', refreshCallAudioOutputs);
                    if (callState.value?.id) {
                        callApi(`/api/calls/${callState.value.id}/end`, 'POST').catch(error => {
                            console.error('Could not end the call when leaving the chat:', error);
                        });
                    }
                    stopCallMedia();
                    if (callFinishTimeout) clearTimeout(callFinishTimeout);
                    if (imagePreviewUrl.value) URL.revokeObjectURL(imagePreviewUrl.value);
                });

                return {
                    conversations,
                    activeConversation,
                    activeConversationId,
                    messages,
                    messagesContainer,
                    imageModalMessageId,
                    imageModalMessages,
                    currentImageModalMessage,
                    imageModalIndex,
                    replyTarget,
                    messageInput,
                    openImageModal,
                    closeImageModal,
                    showPreviousImage,
                    showNextImage,
                    imageInput,
                    cameraInput,
                    selectedImage,
                    imagePreviewUrl,
                    imageError,
                    imageProcessing,
                    callState,
                    incomingCall,
                    callError,
                    callDiagnosticsVisible,
                    callDiagnostics,
                    copyCallDiagnostics,
                    callMuted,
                    remoteAudio,
                    nativeAudioRouting,
                    callAudioRoutes,
                    selectedCallAudioRoute,
                    changeCallAudioRoute,
                    canSelectCallAudioOutput,
                    canOpenCallAudioPicker,
                    callAudioOutputs,
                    selectedCallAudioOutput,
                    changeCallAudioOutput,
                    chooseCallAudioOutput,
                    activeMessageMenuId,
                    touchedMessageId,
                    newMessage,
                    searchQuery,
                    showUserList,
                    users,
                    typingUser,
                    sending,
                    clearingChat,
                    filteredConversations,
                    messageImageUrl,
                    formatImageSize,
                    clearSelectedImage,
                    openImagePicker,
                    openCamera,
                    handleImageSelection,
                    replyToMessage,
                    cancelReply,
                    jumpToMessage,
                    selectConversation,
                    closeConversation,
                    startConversation,
                    sendMessage,
                    deleteMessage,
                    clearChat,
                    startVoiceCall,
                    acceptVoiceCall,
                    declineVoiceCall,
                    endVoiceCall,
                    toggleCallMute,
                    typing,
                    formatTime,
                    formatLastSeen,
                    currentUserId,
                    computed
                };
            }
        }).mount('#chat-app');
    </script>
</x-layout>