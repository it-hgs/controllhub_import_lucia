<?php

namespace App\Filament\Pages;

use App\Events\MessageRead;
use App\Events\MessageSent;
use App\Events\UserTyping;
use App\Models\ChatGroup;
use App\Models\ChatMessage;
use App\Models\User;
use Filament\Pages\Page;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\On;
use Livewire\WithFileUploads;
use Filament\Support\Enums\Width;

class ChatRoom extends Page
{
    use WithFileUploads;

    protected static \BackedEnum|string|null $navigationIcon = 'heroicon-o-chat-bubble-left-right';
    protected static ?string $navigationLabel = 'Chat Room';
    protected static ?string $title = 'Chat Room';
    protected static ?string $slug = 'chat';
    protected static ?int $navigationSort = 100;
    protected Width|string|null $maxContentWidth = Width::Full;

    public function getView(): string
    {
        return 'filament.pages.chat-room';
    }

    // Properties
    public ?int $selectedGroupId = null;
    public ?ChatGroup $selectedGroup = null;
    public array $messages = [];
    public string $messageText = '';
    public ?int $replyToId = null;
    public array $attachments = []; // Changed from single $attachment
    public array $newAttachments = []; // Temporary property for appending validation
    public array $typingUsers = [];
    public string $searchQuery = '';

    // Create Group Form Data
    public ?string $groupName = '';
    public ?string $groupDescription = '';
    public array $groupMembers = [];

    public function updatedNewAttachments(): void
    {
        $this->attachments = array_merge($this->attachments, $this->newAttachments);
        $this->newAttachments = [];
    }

    public function mount(): void
    {
        // Just load groups, don't auto-select any chat
        $this->refreshGroups();
    }

    public $groups = [];

    public function refreshGroups(): void
    {
        $this->groups = Auth::user()->chatGroups()
            ->with(['latestMessage.user'])
            ->withCount(['messages as unread_count' => function ($query) {
                $query->whereDoesntHave('reads', function ($q) {
                    $q->where('user_id', Auth::id());
                })->where('user_id', '!=', Auth::id());
            }])
            ->orderByDesc(
                ChatMessage::select('created_at')
                    ->whereColumn('chat_group_id', 'chat_groups.id')
                    ->latest()
                    ->take(1)
            )
            ->get();
    }

    public function getGroups()
    {
        if (empty($this->searchQuery)) {
            return $this->groups;
        }

        return collect($this->groups)->filter(function ($group) {
            $displayName = $this->getDisplayName($group);
            return str_contains(strtolower($displayName), strtolower($this->searchQuery));
        });
    }

    public function getDisplayName($group): string
    {
        // For private chats, show the OTHER person's name
        if ($group->type === 'private') {
            $otherMember = $group->members->firstWhere('id', '!=', Auth::id());
            return $otherMember ? $otherMember->name : $group->name;
        }
        return $group->name;
    }

    public function getDisplayInitials($group): string
    {
        $displayName = $this->getDisplayName($group);
        return strtoupper(substr($displayName, 0, 2));
    }

    public function getSharedFiles(): array
    {
        if (!$this->selectedGroupId) {
            return [
                'images' => collect(),
                'documents' => collect(),
                'other' => collect(),
                'total_count' => 0,
                'total_size' => 0,
            ];
        }

        $files = ChatMessage::where('chat_group_id', $this->selectedGroupId)
            ->whereNotNull('file_path')
            ->with('user')
            ->orderBy('created_at', 'desc')
            ->get();

        $images = $files->filter(fn($f) => $f->type === 'image');
        $documents = $files->filter(fn($f) => $f->type === 'pdf');
        $other = $files->filter(fn($f) => !in_array($f->type, ['image', 'pdf', 'text']));

        return [
            'images' => $images->map(fn($f) => [
                'id' => $f->id,
                'url' => $f->file_url,
                'name' => $f->file_name,
                'size' => $f->file_size,
            ]),
            'documents' => $documents->map(fn($f) => [
                'id' => $f->id,
                'url' => $f->file_url,
                'name' => $f->file_name,
                'size' => $f->file_size,
            ]),
            'other' => $other->take(5)->map(fn($f) => [
                'id' => $f->id,
                'url' => $f->file_url,
                'name' => $f->file_name,
                'size' => $f->file_size,
            ]),
            'total_count' => $files->count(),
            'total_size' => $files->sum('file_size'),
            'images_count' => $images->count(),
            'documents_count' => $documents->count(),
            'other_count' => $other->count(),
        ];
    }

    public function getChatMembers(): \Illuminate\Support\Collection
    {
        if (!$this->selectedGroup) {
            return collect();
        }

        return $this->selectedGroup->members->map(fn($member) => [
            'id' => $member->id,
            'name' => $member->name,
            'initials' => strtoupper(substr($member->name, 0, 2)),
            'email' => $member->email,
        ]);
    }

    public function selectGroup(int $groupId): void
    {
        $this->selectedGroupId = $groupId;
        $this->selectedGroup = ChatGroup::with('members')->find($groupId);
        $this->loadMessages();
        $this->markMessagesAsRead();
        $this->replyToId = null;
    }

    public ?int $firstUnreadMessageId = null;

    public function loadMessages(): void
    {
        if (!$this->selectedGroupId) {
            $this->messages = [];
            return;
        }

        $previousCount = count($this->messages);

        // Calculate first unread message ID for current user before loading all
        $firstUnread = ChatMessage::where('chat_group_id', $this->selectedGroupId)
            ->where('user_id', '!=', Auth::id())
            ->whereDoesntHave('reads', function ($q) {
                $q->where('user_id', Auth::id());
            })
            ->orderBy('created_at', 'asc')
            ->first();

        // Only set if we found one, and if it's different from current (or on first load)
        if ($firstUnread) {
             $this->firstUnreadMessageId = $firstUnread->id;
        } elseif (empty($this->messages)) {
             // If messages are empty (first load) and no unread, reset. 
             // But if we are refreshing, we might just keep the old one? 
             // No, if no unread found, it means everything is read.
             $this->firstUnreadMessageId = null;
        }
        
        // Note: We don't reset firstUnreadMessageId to null immediately if we just loaded messages.
        // But markMessagesAsRead() comes right after selectGroup(). 
        // So on first render: load -> set ID -> mark read -> render. 
        // The ID is preserved for this render. 
        // Next poll: load -> no unread -> ID becomes null -> render -> divider gone.
        // PERFECT.

        $this->messages = ChatMessage::where('chat_group_id', $this->selectedGroupId)
            ->with(['user', 'replyTo.user', 'reads'])
            ->orderBy('created_at', 'asc')
            ->get()
            ->map(function ($message) {
                $isReadByMe = $message->reads->contains('user_id', Auth::id());
                $messageDate = $message->created_at->startOfDay();
                $today = now()->startOfDay();
                $yesterday = now()->subDay()->startOfDay();
                
                // Determine date label
                if ($messageDate->equalTo($today)) {
                    $dateLabel = 'Hari Ini';
                } elseif ($messageDate->equalTo($yesterday)) {
                    $dateLabel = 'Kemarin';
                } else {
                    $dateLabel = $message->created_at->translatedFormat('d F Y');
                }
                
                return [
                    'id' => $message->id,
                    'user_id' => $message->user_id,
                    'user_name' => $message->user->name,
                    'message' => $message->message,
                    'type' => $message->type,
                    'file_path' => $message->file_path,
                    'file_name' => $message->file_name,
                    'file_url' => $message->file_url,
                    'file_size' => $message->file_size,
                    'reply_to' => $message->replyTo ? [
                        'id' => $message->replyTo->id,
                        'message' => $message->replyTo->message,
                        'user_name' => $message->replyTo->user->name,
                    ] : null,
                    'created_at' => $message->created_at->format('H:i'),
                    'created_at_full' => $message->created_at->format('d M Y H:i'),
                    'date_key' => $message->created_at->format('Y-m-d'),
                    'date_label' => $dateLabel,
                    'is_read' => $message->reads->where('user_id', '!=', $message->user_id)->count() > 0,
                    'is_read_by_me' => $isReadByMe,
                    'is_mine' => $message->user_id === Auth::id(),
                    'is_forwarded' => $message->is_forwarded ?? false,
                    'read_count' => $message->reads->where('user_id', '!=', $message->user_id)->count(),
                    'readers' => $message->reads
                        ->where('user_id', '!=', $message->user_id)
                        ->map(function ($read) {
                            return [
                                'id' => $read->user_id,
                                'name' => $read->user->name ?? 'Unknown',
                                'initials' => strtoupper(substr($read->user->name ?? 'U', 0, 2)),
                            ];
                        })->values()->toArray(),
                ];
            })
            ->toArray();

        // Dispatch event if there are new messages
        if (count($this->messages) > $previousCount) {
            $this->dispatch('messages-loaded');
        }

        // Also refresh groups sidebar to show latest messages
        $this->refreshGroups();
    }

    public function markMessagesAsRead(): void
    {
        if (!$this->selectedGroupId) return;

        $unreadMessages = ChatMessage::where('chat_group_id', $this->selectedGroupId)
            ->where('user_id', '!=', Auth::id())
            ->whereDoesntHave('reads', function ($query) {
                $query->where('user_id', Auth::id());
            })
            ->get();

        foreach ($unreadMessages as $message) {
            $message->markAsReadBy(Auth::user());
            broadcast(new MessageRead($message, Auth::user()))->toOthers();
        }
    }

    public function sendMessage(): void
    {
        if (empty(trim($this->messageText)) && empty($this->attachments)) {
            return;
        }

        if (!$this->selectedGroupId) {
            Notification::make()
                ->title('Pilih grup chat terlebih dahulu')
                ->warning()
                ->send();
            return;
        }

        // 1. Send Text Message (if any)
        if (!empty(trim($this->messageText))) {
            $message = ChatMessage::create([
                'chat_group_id' => $this->selectedGroupId,
                'user_id' => Auth::id(),
                'reply_to_id' => $this->replyToId, // Only text replies to the selected message
                'message' => $this->messageText,
                'type' => 'text',
                'file_path' => null,
                'file_name' => null,
                'file_size' => null,
            ]);

            broadcast(new MessageSent($message))->toOthers();
        }

        // 2. Send File Messages (loop through attachments)
        foreach ($this->attachments as $file) {
            $type = 'text';
            $extension = strtolower($file->getClientOriginalExtension());
            
            if (in_array($extension, ['jpg', 'jpeg', 'png', 'gif', 'webp', 'svg'])) {
                $type = 'image';
            } elseif ($extension === 'pdf') {
                $type = 'pdf';
            }

            $filePath = $file->store('chat-attachments', 'public');
            $fileName = $file->getClientOriginalName();
            $fileSize = $file->getSize();

            $fileMessage = ChatMessage::create([
                'chat_group_id' => $this->selectedGroupId,
                'user_id' => Auth::id(),
                'reply_to_id' => empty(trim($this->messageText)) ? $this->replyToId : null, // If no text, first file is reply
                'message' => null,
                'type' => $type,
                'file_path' => $filePath,
                'file_name' => $fileName,
                'file_size' => $fileSize,
            ]);

            broadcast(new MessageSent($fileMessage))->toOthers();
        }

        // Reset form
        $this->messageText = '';
        $this->attachments = [];
        $this->replyToId = null;

        // Reload messages
        $this->loadMessages();
        
        // Scroll to bottom
        $this->dispatch('scroll-to-bottom');
    }

    public function deleteAttachment($index): void
    {
        if (isset($this->attachments[$index])) {
            unset($this->attachments[$index]);
            $this->attachments = array_values($this->attachments); // Re-index array
        }
    }

    public function setReplyTo(int $messageId): void
    {
        $this->replyToId = $messageId;
    }

    public function cancelReply(): void
    {
        $this->replyToId = null;
    }

    public function getReplyMessage()
    {
        if (!$this->replyToId) return null;
        
        return collect($this->messages)->firstWhere('id', $this->replyToId);
    }

    public function forwardMessage(int $messageId, int $targetGroupId): void
    {
        $originalMessage = ChatMessage::find($messageId);
        
        if (!$originalMessage) {
            Notification::make()
                ->title('Pesan tidak ditemukan')
                ->danger()
                ->send();
            return;
        }

        // Check if user is member of target group
        $targetGroup = ChatGroup::find($targetGroupId);
        if (!$targetGroup || !$targetGroup->members()->where('user_id', Auth::id())->exists()) {
            Notification::make()
                ->title('Anda bukan anggota grup tujuan')
                ->danger()
                ->send();
            return;
        }

        // Create forwarded message
        $forwardedMessage = ChatMessage::create([
            'chat_group_id' => $targetGroupId,
            'user_id' => Auth::id(),
            'message' => $originalMessage->message, // Keep original text, no prefix
            'type' => $originalMessage->type,
            'file_path' => $originalMessage->file_path,
            'file_name' => $originalMessage->file_name,
            'file_size' => $originalMessage->file_size,
            'is_forwarded' => true, // Mark as forwarded
        ]);

        // Broadcast the forwarded message
        broadcast(new MessageSent($forwardedMessage))->toOthers();

        Notification::make()
            ->title('Pesan berhasil di-forward')
            ->success()
            ->send();

        // If forwarding to current group, reload messages immediately
        if ($targetGroupId === $this->selectedGroupId) {
            $this->loadMessages();
            $this->dispatch('scroll-to-bottom');
        }

        // Refresh groups sidebar
        $this->refreshGroups();
    }


    public function typing(): void
    {
        if ($this->selectedGroupId) {
            broadcast(new UserTyping(Auth::user(), $this->selectedGroupId, true))->toOthers();
        }
    }

    public function createGroup(): void
    {
        if (empty($this->groupName)) {
            Notification::make()
                ->title('Nama grup harus diisi')
                ->danger()
                ->send();
            return;
        }

        if (empty($this->groupMembers)) {
            Notification::make()
                ->title('Pilih minimal 1 anggota')
                ->danger()
                ->send();
            return;
        }

        $group = ChatGroup::create([
            'name' => $this->groupName,
            'description' => $this->groupDescription ?? null,
            'type' => 'custom',
            'created_by' => Auth::id(),
        ]);

        // Add creator as admin
        $group->addMember(Auth::user(), 'admin');

        // Add selected members
        foreach ($this->groupMembers as $memberId) {
            $member = User::find($memberId);
            if ($member) {
                $group->addMember($member);
            }
        }

        // Reset form
        $this->groupName = '';
        $this->groupDescription = '';
        $this->groupMembers = [];
        
        $this->selectGroup($group->id);

        Notification::make()
            ->title('Grup berhasil dibuat!')
            ->success()
            ->send();

        $this->dispatch('close-modal', id: 'create-group-modal');
    }

    // Private Chat
    public ?int $privateUserId = null;

    public function getAvailableUsersForPrivateChat()
    {
        // Get users that we don't have a private chat with yet
        $existingPrivateChatUserIds = ChatGroup::where('type', 'private')
            ->whereHas('members', function ($q) {
                $q->where('user_id', Auth::id());
            })
            ->get()
            ->flatMap(function ($group) {
                return $group->members->pluck('id');
            })
            ->filter(fn ($id) => $id !== Auth::id())
            ->unique()
            ->toArray();

        return User::where('id', '!=', Auth::id())
            ->whereNotIn('id', $existingPrivateChatUserIds)
            ->get();
    }

    public function createPrivateChat(): void
    {
        if (empty($this->privateUserId)) {
            Notification::make()
                ->title('Pilih user untuk chat')
                ->warning()
                ->send();
            return;
        }

        $otherUser = User::find($this->privateUserId);
        if (!$otherUser) {
            return;
        }

        // Check if private chat already exists
        $existingChat = ChatGroup::where('type', 'private')
            ->whereHas('members', fn ($q) => $q->where('user_id', Auth::id()))
            ->whereHas('members', fn ($q) => $q->where('user_id', $otherUser->id))
            ->first();

        if ($existingChat) {
            $this->selectGroup($existingChat->id);
            $this->privateUserId = null;
            $this->dispatch('close-modal', id: 'create-private-chat-modal');
            return;
        }

        // Create new private chat
        $group = ChatGroup::create([
            'name' => $this->getPrivateChatName($otherUser),
            'type' => 'private',
            'created_by' => Auth::id(),
        ]);

        $group->addMember(Auth::user(), 'admin');
        $group->addMember($otherUser, 'member');

        $this->privateUserId = null;
        $this->selectGroup($group->id);

        Notification::make()
            ->title('Chat dengan ' . $otherUser->name . ' dimulai!')
            ->success()
            ->send();

        $this->dispatch('close-modal', id: 'create-private-chat-modal');
    }

    private function getPrivateChatName(User $otherUser): string
    {
        return Auth::user()->name . ' & ' . $otherUser->name;
    }

    // Add Members to Group
    public array $newMembersToAdd = [];

    public function getAvailableUsersForGroup()
    {
        if (!$this->selectedGroup) {
            return collect();
        }

        $existingMemberIds = $this->selectedGroup->members->pluck('id')->toArray();
        
        return User::whereNotIn('id', $existingMemberIds)->get();
    }

    public function addMembersToGroup(): void
    {
        if (!$this->selectedGroup) {
            return;
        }

        if (empty($this->newMembersToAdd)) {
            Notification::make()
                ->title('Pilih minimal 1 anggota')
                ->warning()
                ->send();
            return;
        }

        foreach ($this->newMembersToAdd as $memberId) {
            $member = User::find($memberId);
            if ($member) {
                $this->selectedGroup->addMember($member);
            }
        }

        // Refresh group data
        $this->selectedGroup = ChatGroup::with('members')->find($this->selectedGroupId);
        $this->newMembersToAdd = [];

        Notification::make()
            ->title('Anggota berhasil ditambahkan!')
            ->success()
            ->send();

        $this->dispatch('close-modal', id: 'add-members-modal');
    }

    public function removeMemberFromGroup(int $userId): void
    {
        if (!$this->selectedGroup) {
            return;
        }

        // Prevent removing the creator
        if ($this->selectedGroup->created_by === $userId) {
            Notification::make()
                ->title('Tidak dapat menghapus pembuat grup')
                ->danger()
                ->send();
            return;
        }

        $member = User::find($userId);
        if ($member) {
            $this->selectedGroup->removeMember($member);
            $this->selectedGroup = ChatGroup::with('members')->find($this->selectedGroupId);

            Notification::make()
                ->title('Anggota berhasil dihapus')
                ->success()
                ->send();
        }
    }

    // Echo events will be handled via JavaScript in the blade template
    // These methods are called from the frontend via Livewire dispatch

    #[On('refresh-messages')]
    public function refreshMessages(): void
    {
        $this->loadMessages();
        $this->dispatch('scroll-to-bottom');
    }

    #[On('user-is-typing')]
    public function onUserTyping($data): void
    {
        $userId = $data['user_id'] ?? null;
        $userName = $data['user_name'] ?? null;
        $isTyping = $data['is_typing'] ?? true;

        if (!$userId) return;

        if ($isTyping) {
            $this->typingUsers[$userId] = $userName;
        } else {
            unset($this->typingUsers[$userId]);
        }
    }

    #[On('remove-typing-indicator')]
    public function removeTypingIndicator($userId): void
    {
        unset($this->typingUsers[$userId]);
    }

    protected function getHeaderActions(): array
    {
        return [];
    }

    public function getListeners(): array
    {
        return [
            'refresh-messages' => 'refreshMessages',
            'user-is-typing' => 'onUserTyping',
            'remove-typing-indicator' => 'removeTypingIndicator',
        ];
    }
}
