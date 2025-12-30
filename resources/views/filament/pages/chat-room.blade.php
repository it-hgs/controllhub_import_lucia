<x-filament-panels::page>
    <div 
        x-data="{ 
            showSidebar: true,
            isMobile: window.innerWidth < 768,
            showMobileInfo: false,
            init() {
                this.checkMobile();
                window.addEventListener('resize', () => this.checkMobile());
            },
            checkMobile() {
                this.isMobile = window.innerWidth < 768;
                if (!this.isMobile) {
                    this.showSidebar = true;
                }
            },
            selectChat() {
                if (this.isMobile) {
                    this.showSidebar = false;
                }
            },
            backToList() {
                this.showSidebar = true;
            }
        }"
        x-on:back-to-list.window="backToList()"
        class="flex flex-col md:flex-row gap-4 h-[calc(100vh-200px)] md:h-[calc(100vh-200px)]"
    >
        <!-- Sidebar - Group List -->
        <div 
            x-show="showSidebar || !isMobile"
            x-transition:enter="transition ease-out duration-200"
            x-transition:enter-start="opacity-0 -translate-x-full md:translate-x-0"
            x-transition:enter-end="opacity-100 translate-x-0"
            class="w-full md:w-80 flex-shrink-0 bg-white dark:bg-gray-900 rounded-xl shadow-sm border border-gray-200 dark:border-gray-700 overflow-hidden flex flex-col"
            :class="{ 'absolute inset-0 z-50 md:relative md:inset-auto': isMobile && showSidebar }"
        >
            <!-- Header -->
            <div class="p-4 border-b border-gray-200 dark:border-gray-700 flex items-center justify-between">
                <h3 class="font-semibold text-gray-900 dark:text-white">Chat Groups</h3>
                <x-filament::dropdown placement="bottom-end">
                    <x-slot name="trigger">
                        <x-filament::button size="sm" icon="heroicon-m-plus">
                            New
                        </x-filament::button>
                    </x-slot>
                    
                    <x-filament::dropdown.list>
                        <x-filament::dropdown.list.item 
                            icon="heroicon-o-user-group"
                            x-on:click="$dispatch('open-modal', { id: 'create-group-modal' })"
                        >
                            Buat Grup
                        </x-filament::dropdown.list.item>
                        <x-filament::dropdown.list.item 
                            icon="heroicon-o-chat-bubble-left-right"
                            x-on:click="$dispatch('open-modal', { id: 'create-private-chat-modal' })"
                        >
                            Chat Personal
                        </x-filament::dropdown.list.item>
                    </x-filament::dropdown.list>
                </x-filament::dropdown>
            </div>

            <!-- Search -->
            <div class="p-3 border-b border-gray-200 dark:border-gray-700">
                <div class="relative">
                    <x-heroicon-o-magnifying-glass class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-gray-400"/>
                    <input 
                        type="text" 
                        wire:model.live.debounce.300ms="searchQuery"
                        placeholder="Cari chat..."
                        class="w-full pl-9 pr-4 py-2 text-sm rounded-lg border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 focus:border-primary-500 focus:ring-primary-500"
                    />
                </div>
            </div>

            <!-- Group List -->
            <div class="flex-1 overflow-y-auto">
                @forelse($this->getGroups() as $group)
                    <button
                        wire:click="selectGroup({{ $group->id }})"
                        x-on:click="selectChat()"
                        class="w-full p-4 text-left hover:bg-gray-50 dark:hover:bg-gray-800 transition-colors border-b border-gray-100 dark:border-gray-800 {{ $selectedGroupId === $group->id ? 'bg-primary-50 dark:bg-primary-900/20 border-l-4 border-l-primary-500' : '' }}"
                    >
                        <div class="flex items-center gap-3">
                            <div class="w-10 h-10 rounded-full {{ $group->type === 'private' ? 'bg-green-100 dark:bg-green-900' : 'bg-primary-100 dark:bg-primary-900' }} flex items-center justify-center flex-shrink-0">
                                <span class="{{ $group->type === 'private' ? 'text-green-600 dark:text-green-400' : 'text-primary-600 dark:text-primary-400' }} font-semibold text-sm">
                                    {{ $this->getDisplayInitials($group) }}
                                </span>
                            </div>
                            <div class="flex-1 min-w-0">
                                <div class="flex items-center justify-between">
                                    <p class="font-medium text-gray-900 dark:text-white truncate">{{ $this->getDisplayName($group) }}</p>
                                    @if($group->unread_count > 0)
                                        <span class="bg-primary-500 text-white text-xs rounded-full px-2 py-0.5 ml-2">
                                            {{ $group->unread_count }}
                                        </span>
                                    @endif
                                </div>
                                @if($group->latestMessage)
                                    <p class="text-sm text-gray-500 dark:text-gray-400 truncate">
                                        {{ $group->latestMessage->user->name }}: {{ Str::limit($group->latestMessage->message ?? '[File]', 25) }}
                                    </p>
                                @else
                                    <p class="text-sm text-gray-400 dark:text-gray-500 italic">No messages yet</p>
                                @endif
                            </div>
                        </div>
                    </button>
                @empty
                    <div class="p-8 text-center text-gray-500 dark:text-gray-400">
                        <x-heroicon-o-chat-bubble-left-right class="w-12 h-12 mx-auto mb-4 opacity-50"/>
                        <p>Belum ada grup chat</p>
                        <p class="text-sm mt-2">Klik "New" untuk membuat grup baru</p>
                    </div>
                @endforelse
            </div>
        </div>

        <!-- Main Chat Area -->
        <div 
            x-show="!showSidebar || !isMobile"
            class="flex-1 bg-white dark:bg-gray-900 rounded-xl shadow-sm border border-gray-200 dark:border-gray-700 overflow-hidden flex flex-col"
            :class="{ 'hidden md:flex': showSidebar && isMobile }"
        >
            @if($selectedGroup)
            <div class="flex flex-col h-full" x-data="{ 
                        atBottom: true, 
                        hasNewMessages: false,
                        groupId: {{ $selectedGroupId }},
                        isConnected: false,
                        
                        init() {
                            this.scrollToBottom();
                            this.setupEcho();
                            
                            // Smart Polling fallback
                            setInterval(() => {
                                if (!this.isConnected) {
                                    console.log('WebSocket disconnected, polling messages...');
                                    @this.call('loadMessages');
                                }
                            }, 5000);
                        },
                        
                        setupEcho() {
                            if (typeof window.Echo === 'undefined') {
                                console.log('Echo not defined');
                                return;
                            }
                            
                            // console.log('Setting up Echo for group ' + this.groupId);
                            
                            window.Echo.connector.pusher.connection.bind('connected', () => {
                                // console.log('WebSocket Connected!');
                                this.isConnected = true;
                            });
                            
                            window.Echo.connector.pusher.connection.bind('unavailable', () => {
                                // console.log('WebSocket Unavailable');
                                this.isConnected = false;
                            });

                            window.Echo.connector.pusher.connection.bind('failed', () => {
                                // console.log('WebSocket Failed');
                                this.isConnected = false;
                            });
                            
                            // Check initial state
                            if (window.Echo && window.Echo.connector && window.Echo.connector.pusher && window.Echo.connector.pusher.connection.state === 'connected') {
                                this.isConnected = true;
                            }
                            
                            // Leave channel if already listening
                             window.Echo.leave('chat.group.' + this.groupId);
                            
                            window.Echo.private('chat.group.' + this.groupId)
                                .listen('.message.sent', (e) => {
                                    // console.log('Event .message.sent received:', e);
                                    @this.call('loadMessages');
                                    this.onMessagesLoaded();
                                })
                                .listen('message.sent', (e) => {
                                    // console.log('Event message.sent received:', e);
                                    @this.call('loadMessages');
                                    this.onMessagesLoaded();
                                })
                                .listen('MessageSent', (e) => {
                                    // console.log('Event MessageSent received:', e);
                                    @this.call('loadMessages');
                                    this.onMessagesLoaded();
                                })
                                .listen('.user.typing', (e) => {
                                    @this.call('onUserTyping', { 
                                        user_id: e.user_id, 
                                        user_name: e.user_name, 
                                        is_typing: e.is_typing 
                                    });
                                })
                                .listen('.message.read', (e) => {
                                    // console.log('Event .message.read received:', e);
                                    @this.call('loadMessages');
                                });
                        },

                        scrollToBottom() { 
                            this.$nextTick(() => {
                                const container = this.$refs.messagesContainer;
                                if (container) {
                                    container.scrollTo({ top: container.scrollHeight, behavior: 'smooth' });
                                }
                                this.atBottom = true;
                                this.hasNewMessages = false;
                            });
                        },
                        checkScroll() {
                            const container = this.$refs.messagesContainer;
                            if (!container) return;
                            const threshold = 100;
                            this.atBottom = (container.scrollHeight - container.scrollTop - container.clientHeight) < threshold;
                            if (this.atBottom) {
                                this.hasNewMessages = false;
                            }
                        },
                        onMessagesLoaded() {
                            if (this.atBottom) {
                                this.scrollToBottom();
                            } else {
                                this.hasNewMessages = true;
                            }
                        }
                    }"
                    x-init="init()"
                    x-on:scroll-to-bottom.window="scrollToBottom()"
                    x-on:messages-loaded.window="onMessagesLoaded()"
                >
                <!-- Chat Header -->
                <div class="p-2 md:p-4 border-b border-gray-200 dark:border-gray-700 flex items-center justify-between flex-shrink-0">
                    <div class="flex items-center gap-2 md:gap-3">
                        <!-- Back Button (Mobile Only) -->
                        <button 
                            class="p-1.5 -ml-1 rounded-lg hover:bg-gray-100 dark:hover:bg-gray-800 text-gray-500 md:hidden"
                            x-on:click="$dispatch('back-to-list')"
                        >
                            <x-heroicon-o-arrow-left class="w-5 h-5"/>
                        </button>
                        <div class="w-8 h-8 md:w-10 md:h-10 rounded-full {{ $selectedGroup->type === 'private' ? 'bg-green-100 dark:bg-green-900' : 'bg-primary-100 dark:bg-primary-900' }} flex items-center justify-center">
                            <span class="{{ $selectedGroup->type === 'private' ? 'text-green-600 dark:text-green-400' : 'text-primary-600 dark:text-primary-400' }} font-semibold text-xs md:text-base">
                                {{ $this->getDisplayInitials($selectedGroup) }}
                            </span>
                        </div>
                        <div>
                            <h3 class="font-semibold text-gray-900 dark:text-white flex items-center gap-2 text-sm md:text-base">
                                {{ $this->getDisplayName($selectedGroup) }}
                                @if($selectedGroup->type === 'private')
                                    <span class="text-[10px] md:text-xs bg-green-100 text-green-600 dark:bg-green-900 dark:text-green-400 px-1.5 py-0.5 rounded-full">Private</span>
                                @endif
                            </h3>
                            <p class="text-xs md:text-sm text-gray-500 dark:text-gray-400">
                                {{ $selectedGroup->members->count() }} anggota
                            </p>
                        </div>
                    </div>
                    <div class="flex items-center gap-1 md:gap-3">
                        <!-- Connection Status (Hidden on Mobile) -->
                        <div class="hidden md:flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-medium border transition-colors duration-300"
                             :class="isConnected ? 'bg-green-500/10 text-green-600 border-green-200 dark:border-green-800' : 'bg-red-500/10 text-red-600 border-red-200 dark:border-red-800'"
                             title="Status Real-time"
                        >
                            <span class="relative flex h-2 w-2">
                              <span class="animate-ping absolute inline-flex h-full w-full rounded-full opacity-75" :class="isConnected ? 'bg-green-500' : 'bg-red-500'"></span>
                              <span class="relative inline-flex rounded-full h-2 w-2" :class="isConnected ? 'bg-green-500' : 'bg-red-500'"></span>
                            </span>
                            <span x-text="isConnected ? 'Live' : 'Connecting...'"></span>
                        </div>
                        
                        <!-- Manage Members Button (only for groups, not private) -->
                        @if($selectedGroup->type !== 'private')
                        <button 
                            x-on:click="$dispatch('open-modal', { id: 'manage-members-modal' })"
                            class="p-1.5 md:p-2 rounded-lg hover:bg-gray-100 dark:hover:bg-gray-800 text-gray-500"
                            title="Kelola Anggota"
                        >
                            <x-heroicon-o-user-group class="w-5 h-5"/>
                        </button>
                        @endif

                        <button 
                            wire:click="loadMessages" 
                            class="p-1.5 md:p-2 rounded-lg hover:bg-gray-100 dark:hover:bg-gray-800 text-gray-500"
                            title="Refresh pesan"
                        >
                            <x-heroicon-o-arrow-path class="w-5 h-5" wire:loading.class="animate-spin" wire:target="loadMessages"/>
                        </button>
                        
                        <!-- Mobile Info Button -->
                        <button 
                            x-on:click="showMobileInfo = true"
                            class="p-2 rounded-lg hover:bg-gray-100 dark:hover:bg-gray-800 text-gray-500 lg:hidden"
                            title="Info Chat"
                        >
                            <x-heroicon-o-information-circle class="w-5 h-5"/>
                        </button>
                    </div>
                </div>

                <!-- Messages Area Wrapper (for scroll button positioning) -->
                <div class="flex-1 relative overflow-hidden">
                    <div 
                        x-ref="messagesContainer"
                        class="absolute inset-0 overflow-y-auto p-4 space-y-4"
                        x-on:scroll="checkScroll()"
                    >
                        @php $currentDate = null; @endphp
                        @forelse($messages as $message)
                            {{-- Date Divider --}}
                            @if($currentDate !== $message['date_key'])
                                @php $currentDate = $message['date_key']; @endphp
                                <div class="flex items-center justify-center my-4">
                                    <div class="bg-gray-100 dark:bg-gray-800 text-gray-500 dark:text-gray-400 px-4 py-1.5 rounded-full text-xs font-medium shadow-sm">
                                        {{ $message['date_label'] }}
                                    </div>
                                </div>
                            @endif

                            @if($this->firstUnreadMessageId === $message['id'])
                                <div class="flex items-center justify-center my-6">
                                    <div class="bg-red-100 text-red-600 px-4 py-1.5 rounded-full text-xs font-medium border border-red-200 shadow-sm flex items-center gap-2">
                                        <x-heroicon-m-arrow-down class="w-3 h-3" />
                                        <span>Pesan Belum Dibaca</span>
                                        <x-heroicon-m-arrow-down class="w-3 h-3" />
                                    </div>
                                </div>
                            @endif

                            <div id="message-{{ $message['id'] }}" class="flex {{ $message['is_mine'] ? 'justify-end' : 'justify-start' }} items-start gap-2 group">
                                <!-- 3-Dot Menu (shows on hover for other's messages) -->
                                @if(!$message['is_mine'])
                                    <x-filament::dropdown placement="bottom-start">
                                        <x-slot name="trigger">
                                            <button class="p-1.5 rounded-full hover:bg-gray-100 dark:hover:bg-gray-800 text-gray-400 opacity-0 group-hover:opacity-100 transition-opacity">
                                                <x-heroicon-o-ellipsis-vertical class="w-4 h-4"/>
                                            </button>
                                        </x-slot>
                                        <x-filament::dropdown.list>
                                            <x-filament::dropdown.list.item icon="heroicon-o-arrow-uturn-left" wire:click="setReplyTo({{ $message['id'] }})">
                                                Reply
                                            </x-filament::dropdown.list.item>
                                            <x-filament::dropdown.list.item icon="heroicon-o-arrow-top-right-on-square" x-on:click="$dispatch('open-forward-modal', { messageId: {{ $message['id'] }} })">
                                                Forward
                                            </x-filament::dropdown.list.item>
                                            @if($message['type'] === 'text' && $message['message'])
                                            <x-filament::dropdown.list.item icon="heroicon-o-clipboard-document" x-on:click="navigator.clipboard.writeText('{{ addslashes($message['message'] ?? '') }}'); $dispatch('notify', { type: 'success', message: 'Copied!' })">
                                                Copy
                                            </x-filament::dropdown.list.item>
                                            @endif
                                            <x-filament::dropdown.list.item icon="heroicon-o-information-circle" x-on:click="$dispatch('open-message-info-modal', { message: {{ json_encode($message) }} })">
                                                Info
                                            </x-filament::dropdown.list.item>
                                        </x-filament::dropdown.list>
                                    </x-filament::dropdown>
                                @endif

                                <div class="max-w-[85%] md:max-w-md">
                                    <!-- Reply Preview (clickable to scroll) -->
                                    @if($message['reply_to'])
                                        <div 
                                            class="mb-1 px-3 py-1 rounded-lg bg-gray-100 dark:bg-gray-800 border-l-2 border-primary-500 text-sm cursor-pointer hover:bg-gray-200 dark:hover:bg-gray-700 transition-colors"
                                            x-on:click="
                                                const target = document.getElementById('message-{{ $message['reply_to']['id'] }}');
                                                if (target) {
                                                    target.scrollIntoView({ behavior: 'smooth', block: 'center' });
                                                    target.classList.add('bg-yellow-100', 'dark:bg-yellow-900/30');
                                                    setTimeout(() => target.classList.remove('bg-yellow-100', 'dark:bg-yellow-900/30'), 2000);
                                                }
                                            "
                                        >
                                            <p class="font-medium text-primary-600 dark:text-primary-400">{{ $message['reply_to']['user_name'] }}</p>
                                            <p class="text-gray-600 dark:text-gray-400 truncate">{{ Str::limit($message['reply_to']['message'], 50) }}</p>
                                        </div>
                                    @endif

                                    <!-- Message Bubble -->
                                    <div class="{{ $message['is_mine'] ? 'bg-primary-500 text-white' : 'bg-gray-100 dark:bg-gray-800 text-gray-900 dark:text-white' }} rounded-2xl px-4 py-2 shadow-sm">
                                        <!-- Forwarded Indicator (inside bubble) -->
                                        @if($message['is_forwarded'] ?? false)
                                            <div class="flex items-center gap-1 mb-1 text-xs italic {{ $message['is_mine'] ? 'text-primary-200' : 'text-green-500' }}">
                                                <x-heroicon-o-arrow-uturn-right class="w-3 h-3"/>
                                                <span>Forwarded</span>
                                            </div>
                                        @endif
                                        
                                        @if(!$message['is_mine'])
                                            <p class="text-xs font-semibold mb-1 text-primary-600 dark:text-primary-400">
                                                {{ $message['user_name'] }}
                                            </p>
                                        @endif

                                        {{-- Enhanced Image Display --}}
                                        @if($message['type'] === 'image' && $message['file_url'])
                                            <div class="relative mb-2">
                                                <img 
                                                    src="{{ $message['file_url'] }}" 
                                                    alt="{{ $message['file_name'] }}" 
                                                    class="max-w-full md:max-w-xs max-h-64 min-h-[100px] w-auto h-auto object-cover rounded-lg cursor-pointer hover:opacity-90 transition-opacity"
                                                    @click="$dispatch('open-lightbox', { src: '{{ $message['file_url'] }}', name: '{{ $message['file_name'] }}' })"
                                                />
                                                {{-- Download button overlay --}}
                                                <a 
                                                    href="{{ $message['file_url'] }}" 
                                                    download="{{ $message['file_name'] }}"
                                                    class="absolute top-2 right-2 p-2 rounded-full bg-black/50 hover:bg-black/70 text-white transition-colors"
                                                    title="Download"
                                                >
                                                    <x-heroicon-o-arrow-down-tray class="w-4 h-4"/>
                                                </a>
                                            </div>
                                        
                                        {{-- Enhanced PDF/File Display --}}
                                        @elseif(in_array($message['type'], ['pdf', 'file']) && $message['file_url'])
                                            <div class="flex items-center gap-3 p-3 rounded-lg {{ $message['is_mine'] ? 'bg-primary-600' : 'bg-gray-200 dark:bg-gray-700' }} mb-2">
                                                {{-- File Icon --}}
                                                <div class="flex-shrink-0 w-12 h-12 rounded-lg {{ $message['is_mine'] ? 'bg-primary-700' : 'bg-red-100 dark:bg-red-900' }} flex items-center justify-center">
                                                    @if($message['type'] === 'pdf')
                                                        <span class="text-xs font-bold {{ $message['is_mine'] ? 'text-white' : 'text-red-600 dark:text-red-400' }}">PDF</span>
                                                    @else
                                                        <x-heroicon-o-document class="w-6 h-6"/>
                                                    @endif
                                                </div>
                                                {{-- File Info --}}
                                                <div class="flex-1 min-w-0">
                                                    <p class="font-medium truncate">{{ $message['file_name'] }}</p>
                                                    <p class="text-xs opacity-70">
                                                        @if(isset($message['file_size']))
                                                            {{ number_format($message['file_size'] / 1024, 1) }} KB
                                                        @endif
                                                        @if(isset($message['file_pages']) && $message['file_pages'] > 0)
                                                            • {{ $message['file_pages'] }} Pages
                                                        @endif
                                                        @if($message['type'] === 'pdf')
                                                            • PDF
                                                        @endif
                                                    </p>
                                                </div>
                                                {{-- Download Button --}}
                                                <a 
                                                    href="{{ $message['file_url'] }}" 
                                                    download="{{ $message['file_name'] }}"
                                                    target="_blank"
                                                    class="flex-shrink-0 p-2 rounded-full {{ $message['is_mine'] ? 'bg-primary-700 hover:bg-primary-800' : 'bg-gray-300 hover:bg-gray-400 dark:bg-gray-600 dark:hover:bg-gray-500' }} transition-colors"
                                                    title="Download"
                                                >
                                                    <x-heroicon-o-arrow-down-tray class="w-5 h-5"/>
                                                </a>
                                            </div>
                                        @endif

                                        @if($message['message'])
                                            <p class="whitespace-pre-wrap break-words">{{ $message['message'] }}</p>
                                        @endif

                                        <div class="flex items-center justify-end gap-1 mt-1">
                                            <span class="text-xs opacity-70">{{ $message['created_at'] }}</span>
                                            @if($message['is_mine'] && $message['is_read'])
                                                <x-heroicon-s-check-circle class="w-4 h-4 text-primary-200"/>
                                            @endif
                                        </div>
                                    </div>
                                </div>

                                <!-- 3-Dot Menu (shows on hover for own messages) -->
                                @if($message['is_mine'])
                                    <x-filament::dropdown placement="bottom-end">
                                        <x-slot name="trigger">
                                            <button class="p-1.5 rounded-full hover:bg-gray-100 dark:hover:bg-gray-800 text-gray-400 opacity-0 group-hover:opacity-100 transition-opacity">
                                                <x-heroicon-o-ellipsis-vertical class="w-4 h-4"/>
                                            </button>
                                        </x-slot>
                                        <x-filament::dropdown.list>
                                            <x-filament::dropdown.list.item icon="heroicon-o-arrow-top-right-on-square" x-on:click="$dispatch('open-forward-modal', { messageId: {{ $message['id'] }} })">
                                                Forward
                                            </x-filament::dropdown.list.item>
                                            @if($message['type'] === 'text' && $message['message'])
                                            <x-filament::dropdown.list.item icon="heroicon-o-clipboard-document" x-on:click="navigator.clipboard.writeText('{{ addslashes($message['message'] ?? '') }}'); $dispatch('notify', { type: 'success', message: 'Copied!' })">
                                                Copy
                                            </x-filament::dropdown.list.item>
                                            @endif
                                            <x-filament::dropdown.list.item icon="heroicon-o-information-circle" x-on:click="$dispatch('open-message-info-modal', { message: {{ json_encode($message) }} })">
                                                Info
                                            </x-filament::dropdown.list.item>
                                        </x-filament::dropdown.list>
                                    </x-filament::dropdown>
                                @endif
                            </div>
                        @empty
                            <div class="flex items-center justify-center h-full text-gray-500 dark:text-gray-400">
                                <div class="text-center">
                                    <x-heroicon-o-chat-bubble-bottom-center-text class="w-16 h-16 mx-auto mb-4 opacity-50"/>
                                    <p>Belum ada pesan</p>
                                    <p class="text-sm">Mulai percakapan!</p>
                                </div>
                            </div>
                        @endforelse
                    </div>

                    <!-- Floating Scroll to Bottom Button (outside overflow container) -->
                    <button 
                        x-show="!atBottom || hasNewMessages"
                        x-transition
                        @click="scrollToBottom()"
                        class="absolute bottom-4 right-4 z-10 bg-primary-500 hover:bg-primary-600 text-white rounded-full p-3 shadow-lg flex items-center gap-2"
                    >
                        <x-heroicon-o-arrow-down class="w-5 h-5"/>
                        <span x-show="hasNewMessages" class="text-sm font-medium">Pesan baru</span>
                    </button>
                </div>

                <!-- Typing Indicator -->
                @if(count($typingUsers) > 0)
                    <div class="px-4 py-2 text-sm text-gray-500 dark:text-gray-400 italic flex-shrink-0">
                        {{ implode(', ', $typingUsers) }} sedang mengetik...
                    </div>
                @endif

                <!-- Reply Preview -->
                @if($replyToId && $this->getReplyMessage())
                    <div class="px-4 py-2 bg-gray-50 dark:bg-gray-800 border-t border-gray-200 dark:border-gray-700 flex items-center justify-between flex-shrink-0">
                        <div class="flex-1">
                            <p class="text-sm font-medium text-primary-600 dark:text-primary-400">
                                Replying to {{ $this->getReplyMessage()['user_name'] }}
                            </p>
                            <p class="text-sm text-gray-600 dark:text-gray-400 truncate">
                                {{ Str::limit($this->getReplyMessage()['message'], 50) }}
                            </p>
                        </div>
                        <button wire:click="cancelReply" class="text-gray-400 hover:text-gray-600 ml-2">
                            <x-heroicon-o-x-mark class="w-5 h-5"/>
                        </button>
                    </div>
                @endif

                <!-- Message Input with Drag & Drop -->
                <div 
                    class="p-4 border-t border-gray-200 dark:border-gray-700 flex-shrink-0"
                    x-data="{
                        isDragging: false,
                        handleDrop(e) {
                            this.isDragging = false;
                            const files = e.dataTransfer.files;
                            if (files.length > 0) {
                                this.uploadFiles(files);
                            }
                        },
                        handlePaste(e) {
                            const items = e.clipboardData.items;
                            const files = [];
                            for (let i = 0; i < items.length; i++) {
                                if (items[i].type.indexOf('image') !== -1) {
                                    files.push(items[i].getAsFile());
                                }
                            }
                            if (files.length > 0) {
                                this.uploadFiles(files);
                                e.preventDefault();
                            }
                        },
                        uploadFiles(files) {
                            const input = this.$refs.fileInput;
                            const dt = new DataTransfer();
                            
                            // Keep existing files if input alr has them? No, livewire handles the append usually?
                            // Actually for livewire multiple file upload, we need to interact differently.
                            // But dispatching change event with new files works for basic cases.
                            // For appending, we might need to handle it carefully. 
                            // Let's just process the new batch.
                            
                            for (let i = 0; i < files.length; i++) {
                                if (files[i] && (files[i].type.startsWith('image/') || files[i].type === 'application/pdf')) {
                                    dt.items.add(files[i]);
                                }
                            }
                            
                            if (dt.items.length > 0) {
                                input.files = dt.files;
                                input.dispatchEvent(new Event('change', { bubbles: true }));
                            }
                        }
                    }"
                    x-on:dragover.prevent="isDragging = true"
                    x-on:dragleave.prevent="isDragging = false"
                    x-on:drop.prevent="handleDrop($event)"
                    x-on:paste="handlePaste($event)"
                    :class="isDragging ? 'bg-primary-50 dark:bg-primary-900/20 border-2 border-dashed border-primary-400' : ''"
                >
                    <!-- Drag Overlay -->
                    <div x-show="isDragging" class="text-center py-4 text-primary-600 dark:text-primary-400">
                        <x-heroicon-o-cloud-arrow-up class="w-8 h-8 mx-auto mb-2"/>
                        <p class="text-sm font-medium">Lepaskan file di sini</p>
                    </div>

                    <!-- Attachment Preview -->
                    <!-- Attachment Previews -->
                    @if(count($attachments) > 0)
                        <div class="mb-3 flex overflow-x-auto gap-3 pb-2">
                            @foreach($attachments as $index => $file)
                                <div class="flex-shrink-0 w-48 p-2 bg-gray-100 dark:bg-gray-800 rounded-lg flex items-center gap-2 relative group">
                                    @if(str_starts_with($file->getMimeType(), 'image/'))
                                        <img src="{{ $file->temporaryUrl() }}" class="h-12 w-12 object-cover rounded-lg"/>
                                    @else
                                        <div class="h-12 w-12 bg-gray-200 dark:bg-gray-700 rounded-lg flex items-center justify-center flex-shrink-0">
                                            <x-heroicon-o-document class="w-6 h-6 text-gray-500"/>
                                        </div>
                                    @endif
                                    <div class="flex-1 min-w-0">
                                        <p class="text-xs font-medium text-gray-900 dark:text-white truncate">{{ $file->getClientOriginalName() }}</p>
                                        <p class="text-[10px] text-gray-500">{{ number_format($file->getSize() / 1024, 1) }} KB</p>
                                    </div>
                                    <button 
                                        wire:click="deleteAttachment({{ $index }})" 
                                        type="button"
                                        class="absolute -top-1 -right-1 p-1 bg-red-500 text-white rounded-full hover:bg-red-600 opacity-0 group-hover:opacity-100 transition-opacity"
                                    >
                                        <x-heroicon-o-x-mark class="w-3 h-3"/>
                                    </button>
                                </div>
                            @endforeach
                        </div>
                    @endif

                    <form wire:submit.prevent="sendMessage" class="flex items-end gap-3" x-show="!isDragging">
                        <!-- File Upload -->
                        <div>
                            <label class="cursor-pointer p-2 rounded-lg hover:bg-gray-100 dark:hover:bg-gray-800 inline-block">
                                <input 
                                    type="file" 
                                    wire:model="newAttachments" 
                                    x-ref="fileInput"
                                    class="hidden" 
                                    accept="image/*,.pdf"
                                    multiple
                                />
                                <x-heroicon-o-paper-clip class="w-6 h-6 text-gray-500"/>
                            </label>
                        </div>

                        <!-- Text Input -->
                        <div class="flex-1">
                            <textarea
                                wire:model="messageText"
                                wire:keydown.debounce.500ms="typing"
                                placeholder="Ketik pesan... (Ctrl+V untuk paste gambar)"
                                rows="3"
                                class="w-full rounded-xl border-0 outline-none shadow-none bg-gray-100 dark:bg-gray-800 focus:ring-0 focus:border-0 focus:outline-none resize-none min-h-[80px] max-h-[200px] p-4"
                                
                                x-on:keydown.enter.prevent="if (!$event.shiftKey) { $wire.sendMessage(); }"
                                x-on:input="$el.style.height = 'auto'; $el.style.height = Math.min($el.scrollHeight, 200) + 'px';"
                            ></textarea>
                        </div>

                        <!-- Send Button -->
                        <x-filament::button type="submit" icon="heroicon-m-paper-airplane">
                            Kirim
                        </x-filament::button>
                    </form>
                    
                    <p class="text-xs text-gray-400 mt-2 text-center" x-show="!isDragging">
                        💡 Tip: Drag & drop atau Ctrl+V untuk upload gambar
                    </p>
                </div>
            </div>
            @else
                <!-- No Group Selected -->
                <div class="flex items-center justify-center h-full text-gray-500 dark:text-gray-400">
                    <div class="text-center">
                        <x-heroicon-o-chat-bubble-left-right class="w-24 h-24 mx-auto mb-4 opacity-30"/>
                        <p class="text-xl">Pilih grup untuk memulai chat</p>
                        <p class="text-sm mt-2">Atau buat grup baru dengan klik tombol "New"</p>
                    </div>
                </div>
            @endif
        </div>

        <!-- Mobile Backdrop for Right Sidebar -->
        <div 
            x-show="showMobileInfo && isMobile"
            x-transition:enter="transition ease-out duration-200"
            x-transition:enter-start="opacity-0"
            x-transition:enter-end="opacity-100"
            x-transition:leave="transition ease-in duration-100"
            x-transition:leave-start="opacity-100"
            x-transition:leave-end="opacity-0"
            class="fixed inset-0 z-40 bg-black/50 lg:hidden"
            @click="showMobileInfo = false"
        ></div>

        <!-- Right Sidebar - Chat Details -->
        @if($selectedGroup)
        <div 
            x-data="{ showDetails: true }"
            :class="isMobile ? 'fixed inset-y-0 right-0 z-50 w-80 shadow-xl transition-transform duration-300 flex ' + (showMobileInfo ? 'translate-x-0' : 'translate-x-full') : 'w-72 hidden lg:flex'"
            class="flex-shrink-0 bg-white dark:bg-gray-900 rounded-xl shadow-sm border border-gray-200 dark:border-gray-700 overflow-hidden flex-col"
        >
            <!-- Header -->
            <div class="p-4 border-b border-gray-200 dark:border-gray-700 flex items-center justify-between">
                <h3 class="font-semibold text-gray-900 dark:text-white text-sm">
                    {{ $selectedGroup->type === 'private' ? 'Chat Info' : 'Group Info' }}
                </h3>
                
                <div class="flex items-center gap-1">
                    <!-- Mobile Close Button -->
                    <button 
                        x-show="isMobile"
                        @click="showMobileInfo = false"
                        class="p-1 rounded-lg hover:bg-gray-100 dark:hover:bg-gray-800 text-gray-400"
                    >
                        <x-heroicon-o-x-mark class="w-5 h-5"/>
                    </button>

                    <!-- Desktop Collapse Button -->
                    <button 
                        x-show="!isMobile"
                        x-on:click="showDetails = !showDetails"
                        class="p-1 rounded-lg hover:bg-gray-100 dark:hover:bg-gray-800 text-gray-400"
                    >
                        <x-heroicon-o-chevron-right class="w-4 h-4 transition-transform" x-bind:class="{ 'rotate-90': showDetails }"/>
                    </button>
                </div>
            </div>

            <div x-show="showDetails || isMobile" class="flex-1 overflow-y-auto">
                <!-- Group/Chat Avatar & Name -->
                <div class="p-6 text-center border-b border-gray-100 dark:border-gray-800">
                    <div class="w-20 h-20 rounded-full {{ $selectedGroup->type === 'private' ? 'bg-green-100 dark:bg-green-900' : 'bg-primary-100 dark:bg-primary-900' }} flex items-center justify-center mx-auto mb-3">
                        <span class="{{ $selectedGroup->type === 'private' ? 'text-green-600 dark:text-green-400' : 'text-primary-600 dark:text-primary-400' }} font-bold text-2xl">
                            {{ $this->getDisplayInitials($selectedGroup) }}
                        </span>
                    </div>
                    <h4 class="font-semibold text-gray-900 dark:text-white">{{ $this->getDisplayName($selectedGroup) }}</h4>
                    <p class="text-sm text-gray-500 mt-1">
                        @if($selectedGroup->type === 'private')
                            Private Chat
                        @else
                            {{ $selectedGroup->members->count() }} anggota
                        @endif
                    </p>
                </div>

                @php 
                    $sharedFiles = $this->getSharedFiles();
                    $members = $this->getChatMembers();
                @endphp

                <!-- Stats -->
                <div class="p-4 border-b border-gray-100 dark:border-gray-800">
                    <div class="grid grid-cols-2 gap-3">
                        <div class="bg-blue-50 dark:bg-blue-900/20 rounded-lg p-3 text-center">
                            <p class="text-lg font-bold text-blue-600 dark:text-blue-400">{{ $sharedFiles['total_count'] }}</p>
                            <p class="text-xs text-gray-500">All files</p>
                        </div>
                        <div class="bg-green-50 dark:bg-green-900/20 rounded-lg p-3 text-center">
                            <p class="text-lg font-bold text-green-600 dark:text-green-400">
                                {{ $sharedFiles['total_size'] > 0 ? number_format($sharedFiles['total_size'] / 1024 / 1024, 1) : 0 }}
                            </p>
                            <p class="text-xs text-gray-500">MB Total</p>
                        </div>
                    </div>
                </div>

                <!-- Members (for groups) -->
                @if($selectedGroup->type !== 'private')
                <div class="p-4 border-b border-gray-100 dark:border-gray-800">
                    <h5 class="text-xs font-semibold text-gray-500 uppercase tracking-wide mb-3">Anggota ({{ $members->count() }})</h5>
                    <div class="space-y-2 max-h-32 overflow-y-auto">
                        @foreach($members as $member)
                            <div class="flex items-center gap-2">
                                <div class="w-7 h-7 rounded-full bg-primary-100 dark:bg-primary-900 flex items-center justify-center flex-shrink-0">
                                    <span class="text-xs text-primary-600 dark:text-primary-400">{{ $member['initials'] }}</span>
                                </div>
                                <span class="text-sm text-gray-700 dark:text-gray-300 truncate">{{ $member['name'] }}</span>
                            </div>
                        @endforeach
                    </div>
                </div>
                @endif

                <!-- Shared Photos -->
                @if($sharedFiles['images']->count() > 0)
                <div class="p-4 border-b border-gray-100 dark:border-gray-800">
                    <div class="flex items-center justify-between mb-3">
                        <h5 class="text-xs font-semibold text-gray-500 uppercase tracking-wide">Photos ({{ $sharedFiles['images_count'] }})</h5>
                        @if($sharedFiles['images_count'] > 6)
                            <button 
                                type="button"
                                x-on:click="$dispatch('open-all-photos-modal', { images: {{ json_encode($sharedFiles['images']) }} })"
                                class="text-xs text-primary-600 dark:text-primary-400 hover:underline"
                            >
                                Lihat Semua
                            </button>
                        @endif
                    </div>
                    <div class="grid grid-cols-3 gap-1">
                        @foreach($sharedFiles['images']->take(6) as $image)
                            <button 
                                type="button"
                                x-on:click="$dispatch('open-lightbox', { src: '{{ $image['url'] }}', name: '{{ $image['name'] }}' })"
                                class="aspect-square rounded-lg overflow-hidden bg-gray-100 dark:bg-gray-800 cursor-pointer"
                            >
                                <img src="{{ $image['url'] }}" alt="{{ $image['name'] }}" class="w-full h-full object-cover hover:opacity-80 transition-opacity"/>
                            </button>
                        @endforeach
                    </div>
                </div>
                @endif

                <!-- Shared Documents -->
                @if($sharedFiles['documents']->count() > 0)
                <div class="p-4 border-b border-gray-100 dark:border-gray-800">
                    <div class="flex items-center justify-between mb-3">
                        <h5 class="text-xs font-semibold text-gray-500 uppercase tracking-wide">Documents ({{ $sharedFiles['documents_count'] }})</h5>
                        @if($sharedFiles['documents_count'] > 5)
                            <button 
                                type="button"
                                x-on:click="$dispatch('open-all-documents-modal', { documents: {{ json_encode($sharedFiles['documents']) }} })"
                                class="text-xs text-primary-600 dark:text-primary-400 hover:underline"
                            >
                                Lihat Semua
                            </button>
                        @endif
                    </div>
                    <div class="space-y-2">
                        @foreach($sharedFiles['documents']->take(5) as $doc)
                            <a 
                                href="{{ $doc['url'] }}" 
                                target="_blank"
                                class="flex items-center gap-2 p-2 rounded-lg hover:bg-gray-50 dark:hover:bg-gray-800 transition-colors"
                            >
                                <div class="w-8 h-8 rounded bg-red-100 dark:bg-red-900 flex items-center justify-center flex-shrink-0">
                                    <span class="text-xs font-bold text-red-600 dark:text-red-400">PDF</span>
                                </div>
                                <div class="flex-1 min-w-0">
                                    <p class="text-sm text-gray-700 dark:text-gray-300 truncate">{{ $doc['name'] }}</p>
                                    <p class="text-xs text-gray-400">{{ $doc['size'] ? number_format($doc['size'] / 1024, 1) . ' KB' : '' }}</p>
                                </div>
                            </a>
                        @endforeach
                    </div>
                </div>
                @endif

                <!-- File Type Breakdown -->
                <div class="p-4">
                    <h5 class="text-xs font-semibold text-gray-500 uppercase tracking-wide mb-3">File Type</h5>
                    <div class="space-y-2">
                        <div class="flex items-center gap-3 text-sm">
                            <div class="w-8 h-8 rounded bg-blue-100 dark:bg-blue-900 flex items-center justify-center">
                                <x-heroicon-o-document class="w-4 h-4 text-blue-600 dark:text-blue-400"/>
                            </div>
                            <span class="text-gray-700 dark:text-gray-300">Documents</span>
                            <span class="ml-auto text-gray-400">{{ $sharedFiles['documents_count'] }}</span>
                        </div>
                        <div class="flex items-center gap-3 text-sm">
                            <div class="w-8 h-8 rounded bg-green-100 dark:bg-green-900 flex items-center justify-center">
                                <x-heroicon-o-photo class="w-4 h-4 text-green-600 dark:text-green-400"/>
                            </div>
                            <span class="text-gray-700 dark:text-gray-300">Photos</span>
                            <span class="ml-auto text-gray-400">{{ $sharedFiles['images_count'] }}</span>
                        </div>
                        <div class="flex items-center gap-3 text-sm">
                            <div class="w-8 h-8 rounded bg-purple-100 dark:bg-purple-900 flex items-center justify-center">
                                <x-heroicon-o-folder class="w-4 h-4 text-purple-600 dark:text-purple-400"/>
                            </div>
                            <span class="text-gray-700 dark:text-gray-300">Other</span>
                            <span class="ml-auto text-gray-400">{{ $sharedFiles['other_count'] }}</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        @endif
    </div>

    <!-- Create Group Modal -->
    <x-filament::modal id="create-group-modal" width="md">
        <x-slot name="heading">
            Buat Grup Baru
        </x-slot>

        <form wire:submit.prevent="createGroup" class="space-y-4">
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Nama Grup *</label>
                <input 
                    type="text" 
                    wire:model="groupName" 
                    class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-gray-50 dark:bg-gray-800 focus:border-primary-500 focus:ring-primary-500 p-3"
                    placeholder="Masukkan nama grup"
                />
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Deskripsi</label>
                <textarea 
                    wire:model="groupDescription" 
                    rows="2"
                    class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-gray-50 dark:bg-gray-800 focus:border-primary-500 focus:ring-primary-500 p-3"
                    placeholder="Deskripsi grup (opsional)"
                ></textarea>
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Anggota *</label>
                <div class="max-h-48 overflow-y-auto space-y-2 border border-gray-200 dark:border-gray-700 rounded-lg p-3 bg-gray-50 dark:bg-gray-800">
                    @foreach(\App\Models\User::where('id', '!=', auth()->id())->get() as $user)
                        <label class="flex items-center gap-3 p-2 rounded-lg hover:bg-gray-100 dark:hover:bg-gray-700 cursor-pointer transition-colors">
                            <input 
                                type="checkbox" 
                                wire:model="groupMembers" 
                                value="{{ $user->id }}"
                                class="rounded border-gray-300 text-primary-600 focus:ring-primary-500"
                            />
                            <div class="w-8 h-8 rounded-full bg-primary-100 dark:bg-primary-900 flex items-center justify-center flex-shrink-0">
                                <span class="text-xs font-medium text-primary-600 dark:text-primary-400">
                                    {{ strtoupper(substr($user->name, 0, 2)) }}
                                </span>
                            </div>
                            <span class="text-sm text-gray-900 dark:text-white">{{ $user->name }}</span>
                        </label>
                    @endforeach
                </div>
                <p class="text-xs text-gray-500 mt-1">Pilih anggota yang ingin ditambahkan ke grup</p>
            </div>

            <div class="flex justify-end pt-4 border-t border-gray-200 dark:border-gray-700">
                <button 
                    type="submit"
                    class="inline-flex items-center justify-center px-4 py-2 text-sm font-medium text-white bg-primary-600 border border-transparent rounded-lg hover:bg-primary-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-primary-500"
                >
                    <x-heroicon-o-user-group class="w-4 h-4 mr-2"/>
                    Buat Grup
                </button>
            </div>
        </form>
    </x-filament::modal>

    <!-- Create Private Chat Modal -->
    <x-filament::modal id="create-private-chat-modal" width="md">
        <x-slot name="heading">
            <div class="flex items-center gap-2">
                <x-heroicon-o-chat-bubble-left-right class="w-5 h-5 text-primary-500"/>
                Chat Personal
            </div>
        </x-slot>

        <form wire:submit.prevent="createPrivateChat" class="space-y-4">
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Pilih User</label>
                <div class="max-h-64 overflow-y-auto space-y-2">
                    @forelse($this->getAvailableUsersForPrivateChat() as $user)
                        <label 
                            class="flex items-center gap-3 p-3 rounded-lg border cursor-pointer transition-colors
                                {{ $privateUserId == $user->id ? 'border-primary-500 bg-primary-50 dark:bg-primary-900/20' : 'border-gray-200 dark:border-gray-700 hover:bg-gray-50 dark:hover:bg-gray-800' }}"
                        >
                            <input 
                                type="radio" 
                                wire:model="privateUserId" 
                                value="{{ $user->id }}"
                                class="text-primary-500 focus:ring-primary-500"
                            />
                            <div class="w-10 h-10 rounded-full bg-primary-100 dark:bg-primary-900 flex items-center justify-center flex-shrink-0">
                                <span class="text-sm font-medium text-primary-600 dark:text-primary-400">
                                    {{ strtoupper(substr($user->name, 0, 2)) }}
                                </span>
                            </div>
                            <div>
                                <p class="font-medium text-gray-900 dark:text-white">{{ $user->name }}</p>
                                <p class="text-xs text-gray-500">{{ $user->email }}</p>
                            </div>
                        </label>
                    @empty
                        <div class="text-center py-8 text-gray-500">
                            <x-heroicon-o-user-group class="w-12 h-12 mx-auto mb-2 opacity-50"/>
                            <p>Tidak ada user tersedia</p>
                            <p class="text-xs mt-1">Anda sudah memiliki chat dengan semua user</p>
                        </div>
                    @endforelse
                </div>
            </div>

            <div class="flex justify-end pt-4 border-t border-gray-200 dark:border-gray-700">
                <button 
                    type="submit"
                    class="inline-flex items-center justify-center px-4 py-2 text-sm font-medium text-white bg-primary-600 border border-transparent rounded-lg hover:bg-primary-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-primary-500"
                >
                    <x-heroicon-o-chat-bubble-left-right class="w-4 h-4 mr-2"/>
                    Mulai Chat
                </button>
            </div>
        </form>
    </x-filament::modal>

    <!-- Manage Members Modal -->
    @if($selectedGroup)
    <x-filament::modal id="manage-members-modal" width="md">
        <x-slot name="heading">
            Kelola Anggota - {{ $selectedGroup->name }}
        </x-slot>

        <div class="space-y-6">
            <!-- Current Members -->
            <div>
                <h4 class="text-sm font-medium text-gray-700 dark:text-gray-300 mb-3">Anggota Saat Ini ({{ $selectedGroup->members->count() }})</h4>
                <div class="space-y-2 max-h-48 overflow-y-auto">
                    @foreach($selectedGroup->members as $member)
                        <div class="flex items-center justify-between p-2 bg-gray-50 dark:bg-gray-800 rounded-lg">
                            <div class="flex items-center gap-2">
                                <div class="w-8 h-8 rounded-full bg-primary-100 dark:bg-primary-900 flex items-center justify-center">
                                    <span class="text-xs font-medium text-primary-600 dark:text-primary-400">
                                        {{ strtoupper(substr($member->name, 0, 2)) }}
                                    </span>
                                </div>
                                <div>
                                    <p class="text-sm font-medium text-gray-900 dark:text-white">{{ $member->name }}</p>
                                    @if($selectedGroup->created_by === $member->id)
                                        <span class="text-xs text-primary-500">Admin</span>
                                    @endif
                                </div>
                            </div>
                            @if($selectedGroup->created_by !== $member->id && $selectedGroup->created_by === auth()->id())
                                <button 
                                    type="button"
                                    x-on:click="$dispatch('open-remove-member-modal', { memberId: {{ $member->id }}, memberName: '{{ $member->name }}' })"
                                    class="text-red-500 hover:text-red-700 p-1"
                                    title="Hapus anggota"
                                >
                                    <x-heroicon-o-x-mark class="w-5 h-5"/>
                                </button>
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>

            <!-- Add New Members -->
            @if($selectedGroup->created_by === auth()->id())
            @php $availableUsers = $this->getAvailableUsersForGroup(); @endphp
            @if($availableUsers->count() > 0)
            <div class="border-t border-gray-200 dark:border-gray-700 pt-4">
                <h4 class="text-sm font-medium text-gray-700 dark:text-gray-300 mb-3">Tambah Anggota Baru</h4>
                <form wire:submit.prevent="addMembersToGroup" class="space-y-3">
                    <div class="max-h-40 overflow-y-auto space-y-2 border border-gray-200 dark:border-gray-700 rounded-lg p-2">
                        @foreach($availableUsers as $user)
                            <label 
                                class="flex items-center gap-3 p-2 rounded-lg cursor-pointer transition-colors hover:bg-gray-50 dark:hover:bg-gray-800"
                                :class="{ 'bg-primary-50 dark:bg-primary-900/20': $wire.newMembersToAdd.includes({{ $user->id }}) }"
                            >
                                <input 
                                    type="checkbox" 
                                    wire:model="newMembersToAdd" 
                                    value="{{ $user->id }}"
                                    class="rounded border-gray-300 text-primary-600 focus:ring-primary-500"
                                />
                                <div class="w-8 h-8 rounded-full bg-primary-100 dark:bg-primary-900 flex items-center justify-center flex-shrink-0">
                                    <span class="text-xs font-medium text-primary-600 dark:text-primary-400">
                                        {{ strtoupper(substr($user->name, 0, 2)) }}
                                    </span>
                                </div>
                                <div class="flex-1 min-w-0">
                                    <p class="text-sm font-medium text-gray-900 dark:text-white truncate">{{ $user->name }}</p>
                                    <p class="text-xs text-gray-500 truncate">{{ $user->email }}</p>
                                </div>
                            </label>
                        @endforeach
                    </div>
                    
                    <button 
                        type="submit"
                        class="w-full inline-flex items-center justify-center px-4 py-2 text-sm font-medium text-white bg-primary-600 border border-transparent rounded-lg hover:bg-primary-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-primary-500 disabled:opacity-50 disabled:cursor-not-allowed"
                        :disabled="!$wire.newMembersToAdd.length"
                    >
                        <x-heroicon-o-user-plus class="w-4 h-4 mr-2"/>
                        Tambah Anggota
                    </button>
                </form>
            </div>
            @else
            <div class="border-t border-gray-200 dark:border-gray-700 pt-4">
                <p class="text-sm text-gray-500 dark:text-gray-400 text-center italic">Semua user sudah menjadi anggota grup ini</p>
            </div>
            @endif
            @endif
        </div>
    </x-filament::modal>
    @endif

    <!-- Image Lightbox Modal -->
    <div 
        x-data="{ 
            show: false, 
            imageSrc: '', 
            imageName: '',
            open(src, name) {
                this.imageSrc = src;
                this.imageName = name;
                this.show = true;
            },
            close() {
                this.show = false;
            }
        }"
        x-on:open-lightbox.window="open($event.detail.src, $event.detail.name)"
        x-on:keydown.escape.window="close()"
        x-show="show"
        x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        x-transition:leave="transition ease-in duration-150"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
        class="fixed inset-0 z-[9999] flex items-center justify-center p-4"
        style="display: none;"
    >
        <!-- Backdrop -->
        <div 
            class="absolute inset-0 bg-black/80 backdrop-blur-sm"
            @click="close()"
        ></div>

        <!-- Content -->
        <div class="relative z-10 w-full max-w-[90%] md:max-w-5xl max-h-[85vh] flex flex-col">
            <!-- Header -->
            <div class="flex items-center justify-between mb-3 text-white">
                <span class="text-sm font-medium truncate max-w-md" x-text="imageName"></span>
                <div class="flex items-center gap-2">
                    <a 
                        :href="imageSrc" 
                        download 
                        class="p-2 rounded-lg bg-white/10 hover:bg-white/20 transition-colors"
                        title="Download"
                    >
                        <x-heroicon-o-arrow-down-tray class="w-5 h-5"/>
                    </a>
                    <a 
                        :href="imageSrc" 
                        target="_blank"
                        class="p-2 rounded-lg bg-white/10 hover:bg-white/20 transition-colors"
                        title="Buka di tab baru"
                    >
                        <x-heroicon-o-arrow-top-right-on-square class="w-5 h-5"/>
                    </a>
                    <button 
                        @click="close()"
                        class="p-2 rounded-lg bg-white/10 hover:bg-white/20 transition-colors"
                        title="Tutup"
                    >
                        <x-heroicon-o-x-mark class="w-5 h-5"/>
                    </button>
                </div>
            </div>

            <!-- Image -->
            <img 
                :src="imageSrc" 
                :alt="imageName"
                class="max-h-[80vh] max-w-full object-contain rounded-lg shadow-2xl"
                @click.stop
            />
        </div>
    </div>

    <!-- Readers Modal -->
    <div 
        x-data="{ 
            show: false, 
            readers: [],
            messageTime: '',
            open(data) {
                this.readers = data.readers;
                this.messageTime = data.time;
                this.show = true;
            },
            close() {
                this.show = false;
            }
        }"
        x-on:open-readers-modal.window="open($event.detail)"
        x-on:keydown.escape.window="if(show) close()"
        x-show="show"
        x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        x-transition:leave="transition ease-in duration-150"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
        class="fixed inset-0 z-[9998] flex items-center justify-center p-4"
        style="display: none;"
    >
        <!-- Backdrop -->
        <div 
            class="absolute inset-0 bg-black/50"
            @click="close()"
        ></div>

        <!-- Content -->
        <div 
            class="relative z-10 bg-white dark:bg-gray-900 rounded-xl shadow-2xl w-full max-w-sm overflow-hidden"
            @click.stop
        >
            <!-- Header -->
            <div class="p-4 border-b border-gray-200 dark:border-gray-700 flex items-center justify-between">
                <div>
                    <h3 class="font-semibold text-gray-900 dark:text-white">Dilihat Oleh</h3>
                    <p class="text-xs text-gray-500" x-text="messageTime"></p>
                </div>
                <button 
                    @click="close()"
                    class="p-1 rounded-lg hover:bg-gray-100 dark:hover:bg-gray-800 text-gray-500"
                >
                    <x-heroicon-o-x-mark class="w-5 h-5"/>
                </button>
            </div>

            <!-- Readers List -->
            <div class="p-4 max-h-64 overflow-y-auto">
                <template x-if="readers.length > 0">
                    <div class="space-y-3">
                        <template x-for="reader in readers" :key="reader.id">
                            <div class="flex items-center gap-3">
                                <div class="w-10 h-10 rounded-full bg-primary-100 dark:bg-primary-900 flex items-center justify-center">
                                    <span class="text-sm font-medium text-primary-600 dark:text-primary-400" x-text="reader.initials"></span>
                                </div>
                                <div>
                                    <p class="text-sm font-medium text-gray-900 dark:text-white" x-text="reader.name"></p>
                                    <p class="text-xs text-green-500 flex items-center gap-1">
                                        <x-heroicon-s-check-circle class="w-3 h-3"/>
                                        Sudah dibaca
                                    </p>
                                </div>
                            </div>
                        </template>
                    </div>
                </template>
                <template x-if="readers.length === 0">
                    <div class="text-center text-gray-500 py-4">
                        <x-heroicon-o-eye-slash class="w-8 h-8 mx-auto mb-2 opacity-50"/>
                        <p class="text-sm">Belum ada yang membaca</p>
                    </div>
                </template>
            </div>
        </div>
    </div>

    <!-- Forward Message Modal -->
    <div 
        x-data="{
            show: false,
            messageId: null,
            selectedGroupId: null,
            search: '',
            open(id) {
                this.messageId = id;
                this.selectedGroupId = null;
                this.search = '';
                this.show = true;
            },
            close() {
                this.show = false;
            },
            forward() {
                if (this.selectedGroupId && this.messageId) {
                    $wire.forwardMessage(this.messageId, this.selectedGroupId);
                    this.close();
                }
            }
        }"
        x-on:open-forward-modal.window="open($event.detail.messageId)"
        x-show="show"
        x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        x-transition:leave="transition ease-in duration-100"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
        class="fixed inset-0 z-50 flex items-center justify-center p-4"
        style="display: none;"
    >
        <!-- Backdrop -->
        <div class="absolute inset-0 bg-black/50" @click="close()"></div>

        <!-- Content -->
        <div class="relative z-10 bg-white dark:bg-gray-900 rounded-xl shadow-2xl w-full max-w-md overflow-hidden" @click.stop>
            <!-- Header -->
            <div class="p-4 border-b border-gray-200 dark:border-gray-700 flex items-center justify-between">
                <h3 class="font-semibold text-gray-900 dark:text-white flex items-center gap-2">
                    <x-heroicon-o-arrow-top-right-on-square class="w-5 h-5"/>
                    Forward Message
                </h3>
                <button @click="close()" class="p-1 rounded-lg hover:bg-gray-100 dark:hover:bg-gray-800 text-gray-500">
                    <x-heroicon-o-x-mark class="w-5 h-5"/>
                </button>
            </div>

            <!-- Search -->
            <div class="p-4 border-b border-gray-200 dark:border-gray-700">
                <input 
                    type="text" 
                    x-model="search" 
                    placeholder="Cari chat..."
                    class="w-full px-4 py-2 rounded-lg border border-gray-300 dark:border-gray-600 bg-gray-50 dark:bg-gray-800 focus:border-primary-500 focus:ring-primary-500"
                />
            </div>

            <!-- Chat List -->
            <div class="max-h-64 overflow-y-auto">
                @foreach($this->getGroups() as $group)
                    <button 
                        @click="selectedGroupId = {{ $group->id }}"
                        x-show="'{{ strtolower($this->getDisplayName($group)) }}'.includes(search.toLowerCase())"
                        :class="selectedGroupId === {{ $group->id }} ? 'bg-primary-50 dark:bg-primary-900/20 border-l-4 border-l-primary-500' : ''"
                        class="w-full p-3 text-left hover:bg-gray-50 dark:hover:bg-gray-800 transition-colors border-b border-gray-100 dark:border-gray-800 flex items-center gap-3"
                    >
                        <div class="w-10 h-10 rounded-full {{ $group->type === 'private' ? 'bg-green-100 dark:bg-green-900' : 'bg-primary-100 dark:bg-primary-900' }} flex items-center justify-center flex-shrink-0">
                            <span class="{{ $group->type === 'private' ? 'text-green-600 dark:text-green-400' : 'text-primary-600 dark:text-primary-400' }} font-semibold text-sm">
                                {{ $this->getDisplayInitials($group) }}
                            </span>
                        </div>
                        <div>
                            <p class="font-medium text-gray-900 dark:text-white">{{ $this->getDisplayName($group) }}</p>
                            <p class="text-xs text-gray-500">{{ $group->type === 'private' ? 'Private' : $group->members->count() . ' anggota' }}</p>
                        </div>
                    </button>
                @endforeach
            </div>

            <!-- Footer -->
            <div class="p-4 border-t border-gray-200 dark:border-gray-700 flex justify-end gap-2">
                <button @click="close()" class="px-4 py-2 text-sm font-medium text-gray-700 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-800 rounded-lg transition-colors">
                    Batal
                </button>
                <button 
                    @click="forward()"
                    :disabled="!selectedGroupId"
                    :class="selectedGroupId ? 'bg-primary-600 hover:bg-primary-700' : 'bg-gray-300 cursor-not-allowed'"
                    class="px-4 py-2 text-sm font-medium text-white rounded-lg transition-colors flex items-center gap-2"
                >
                    <x-heroicon-o-paper-airplane class="w-4 h-4"/>
                    Forward
                </button>
            </div>
        </div>
    </div>

    <!-- Message Info Modal -->
    <div 
        x-data="{
            show: false,
            message: null,
            open(msg) {
                this.message = msg;
                this.show = true;
            },
            close() {
                this.show = false;
            }
        }"
        x-on:open-message-info-modal.window="open($event.detail.message)"
        x-show="show"
        x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        x-transition:leave="transition ease-in duration-100"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
        class="fixed inset-0 z-50 flex items-center justify-center p-4"
        style="display: none;"
    >
        <!-- Backdrop -->
        <div class="absolute inset-0 bg-black/50" @click="close()"></div>

        <!-- Content -->
        <div class="relative z-10 bg-white dark:bg-gray-900 rounded-xl shadow-2xl w-full max-w-sm overflow-hidden" @click.stop>
            <!-- Header -->
            <div class="p-4 border-b border-gray-200 dark:border-gray-700 flex items-center justify-between">
                <h3 class="font-semibold text-gray-900 dark:text-white flex items-center gap-2">
                    <x-heroicon-o-information-circle class="w-5 h-5"/>
                    Info Pesan
                </h3>
                <button @click="close()" class="p-1 rounded-lg hover:bg-gray-100 dark:hover:bg-gray-800 text-gray-500">
                    <x-heroicon-o-x-mark class="w-5 h-5"/>
                </button>
            </div>

            <!-- Info Content -->
            <div class="p-4 space-y-4">
                <!-- Sent -->
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-full bg-blue-100 dark:bg-blue-900 flex items-center justify-center">
                        <x-heroicon-o-paper-airplane class="w-5 h-5 text-blue-600 dark:text-blue-400"/>
                    </div>
                    <div>
                        <p class="text-sm font-medium text-gray-900 dark:text-white">Terkirim</p>
                        <p class="text-xs text-gray-500" x-text="message?.created_at_full || message?.created_at"></p>
                    </div>
                </div>

                <!-- Delivered -->
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-full bg-green-100 dark:bg-green-900 flex items-center justify-center">
                        <x-heroicon-o-check class="w-5 h-5 text-green-600 dark:text-green-400"/>
                    </div>
                    <div>
                        <p class="text-sm font-medium text-gray-900 dark:text-white">Delivered</p>
                        <p class="text-xs text-gray-500" x-text="message?.created_at_full || message?.created_at"></p>
                    </div>
                </div>

                <!-- Read By -->
                <div>
                    <p class="text-sm font-medium text-gray-900 dark:text-white mb-2 flex items-center gap-2">
                        <x-heroicon-o-eye class="w-4 h-4"/>
                        Dibaca oleh
                    </p>
                    <div class="space-y-2 max-h-32 overflow-y-auto">
                        <template x-if="message?.readers && message.readers.length > 0">
                            <template x-for="reader in message.readers" :key="reader.id">
                                <div class="flex items-center gap-2 text-sm">
                                    <div class="w-6 h-6 rounded-full bg-primary-100 dark:bg-primary-900 flex items-center justify-center">
                                        <span class="text-xs text-primary-600 dark:text-primary-400" x-text="reader.initials"></span>
                                    </div>
                                    <span class="text-gray-700 dark:text-gray-300" x-text="reader.name"></span>
                                    <x-heroicon-s-check-circle class="w-4 h-4 text-green-500 ml-auto"/>
                                </div>
                            </template>
                        </template>
                        <template x-if="!message?.readers || message.readers.length === 0">
                            <p class="text-xs text-gray-500 italic">Belum ada yang membaca</p>
                        </template>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Remove Member Confirmation Modal -->
    <div 
        x-data="{
            show: false,
            memberId: null,
            memberName: '',
            open(id, name) {
                this.memberId = id;
                this.memberName = name;
                this.show = true;
            },
            close() {
                this.show = false;
            },
            confirm() {
                if (this.memberId) {
                    $wire.removeMemberFromGroup(this.memberId);
                    this.close();
                }
            }
        }"
        x-on:open-remove-member-modal.window="open($event.detail.memberId, $event.detail.memberName)"
        x-show="show"
        x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        x-transition:leave="transition ease-in duration-100"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
        class="fixed inset-0 z-50 flex items-center justify-center p-4"
        style="display: none;"
    >
        <!-- Backdrop -->
        <div class="absolute inset-0 bg-black/50" @click="close()"></div>

        <!-- Content -->
        <div class="relative z-10 bg-white dark:bg-gray-900 rounded-xl shadow-2xl w-full max-w-md overflow-hidden" @click.stop>
            <!-- Header -->
            <div class="p-6">
                <div class="flex items-center gap-4">
                    <div class="w-12 h-12 rounded-full bg-red-100 dark:bg-red-900/30 flex items-center justify-center flex-shrink-0">
                        <x-heroicon-o-exclamation-triangle class="w-6 h-6 text-red-600 dark:text-red-500"/>
                    </div>
                    <div>
                        <h3 class="text-lg font-semibold text-gray-900 dark:text-white">Hapus Anggota</h3>
                        <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">
                            Apakah Anda yakin ingin menghapus <span class="font-medium text-gray-900 dark:text-white" x-text="memberName"></span> dari grup ini?
                        </p>
                    </div>
                </div>
            </div>

            <!-- Footer -->
            <div class="px-6 py-4 bg-gray-50 dark:bg-gray-800 flex justify-end gap-3">
                <button 
                    @click="close()" 
                    class="px-4 py-2 text-sm font-medium text-gray-700 dark:text-gray-300 bg-white dark:bg-gray-900 border border-gray-300 dark:border-gray-600 rounded-lg hover:bg-gray-50 dark:hover:bg-gray-800 transition-colors"
                >
                    Batal
                </button>
                <button 
                    @click="confirm()"
                    class="px-4 py-2 text-sm font-medium text-white bg-red-600 rounded-lg hover:bg-red-700 transition-colors flex items-center gap-2"
                >
                    <x-heroicon-o-trash class="w-4 h-4"/>
                    Hapus
                </button>
            </div>
        </div>
    </div>




    <!-- All Photos Modal -->
    <div 
        x-data="{ 
            show: false, 
            images: [],
            open(data) {
                this.images = data.images;
                this.show = true;
            },
            close() {
                this.show = false;
            }
        }"
        x-on:open-all-photos-modal.window="open($event.detail)"
        x-on:keydown.escape.window="close()"
        x-show="show"
        x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        x-transition:leave="transition ease-in duration-100"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
        class="fixed inset-0 z-[60] flex items-center justify-center p-4"
        style="display: none;"
    >
        <!-- Backdrop -->
        <div class="absolute inset-0 bg-black/50" @click="close()"></div>

        <!-- Content -->
        <div class="relative z-10 bg-white dark:bg-gray-900 rounded-xl shadow-2xl w-full max-w-2xl max-h-[85vh] flex flex-col" @click.stop>
            <!-- Header -->
            <div class="p-4 border-b border-gray-200 dark:border-gray-700 flex items-center justify-between flex-shrink-0">
                <h3 class="font-semibold text-gray-900 dark:text-white flex items-center gap-2">
                    <x-heroicon-o-photo class="w-5 h-5"/>
                    Semua Foto
                </h3>
                <button @click="close()" class="p-1 rounded-lg hover:bg-gray-100 dark:hover:bg-gray-800 text-gray-500">
                    <x-heroicon-o-x-mark class="w-5 h-5"/>
                </button>
            </div>

            <!-- Grid -->
            <div class="p-4 overflow-y-auto flex-1">
                <div class="grid grid-cols-3 sm:grid-cols-4 gap-2">
                    <template x-for="image in images" :key="image.id">
                        <button 
                            type="button"
                            x-on:click="$dispatch('open-lightbox', { src: image.url, name: image.name })"
                            class="aspect-square rounded-lg overflow-hidden bg-gray-100 dark:bg-gray-800 cursor-pointer relative group"
                        >
                            <img :src="image.url" :alt="image.name" class="w-full h-full object-cover group-hover:opacity-80 transition-opacity"/>
                        </button>
                    </template>
                </div>
            </div>
        </div>
    </div>

    <!-- All Documents Modal -->
    <div 
        x-data="{ 
            show: false, 
            documents: [],
            open(data) {
                this.documents = data.documents;
                this.show = true;
            },
            close() {
                this.show = false;
            }
        }"
        x-on:open-all-documents-modal.window="open($event.detail)"
        x-on:keydown.escape.window="close()"
        x-show="show"
        x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        x-transition:leave="transition ease-in duration-100"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
        class="fixed inset-0 z-[60] flex items-center justify-center p-4"
        style="display: none;"
    >
        <!-- Backdrop -->
        <div class="absolute inset-0 bg-black/50" @click="close()"></div>

        <!-- Content -->
        <div class="relative z-10 bg-white dark:bg-gray-900 rounded-xl shadow-2xl w-full max-w-lg max-h-[85vh] flex flex-col" @click.stop>
            <!-- Header -->
            <div class="p-4 border-b border-gray-200 dark:border-gray-700 flex items-center justify-between flex-shrink-0">
                <h3 class="font-semibold text-gray-900 dark:text-white flex items-center gap-2">
                    <x-heroicon-o-document class="w-5 h-5"/>
                    Semua Dokumen
                </h3>
                <button @click="close()" class="p-1 rounded-lg hover:bg-gray-100 dark:hover:bg-gray-800 text-gray-500">
                    <x-heroicon-o-x-mark class="w-5 h-5"/>
                </button>
            </div>

            <!-- List -->
            <div class="p-4 overflow-y-auto flex-1 space-y-2">
                <template x-for="doc in documents" :key="doc.id">
                    <a 
                        :href="doc.url" 
                        target="_blank"
                        class="flex items-center gap-3 p-3 rounded-lg hover:bg-gray-50 dark:hover:bg-gray-800 transition-colors border border-gray-100 dark:border-gray-800"
                    >
                        <div class="w-10 h-10 rounded bg-red-100 dark:bg-red-900 flex items-center justify-center flex-shrink-0">
                            <span class="text-xs font-bold text-red-600 dark:text-red-400">PDF</span>
                        </div>
                        <div class="flex-1 min-w-0">
                            <p class="text-sm font-medium text-gray-900 dark:text-white truncate" x-text="doc.name"></p>
                            <p class="text-xs text-gray-500" x-text="doc.size ? (doc.size / 1024).toFixed(1) + ' KB' : ''"></p>
                        </div>
                        <x-heroicon-o-arrow-down-tray class="w-5 h-5 text-gray-400"/>
                    </a>
                </template>
            </div>
        </div>
    </div>

</x-filament-panels::page>
