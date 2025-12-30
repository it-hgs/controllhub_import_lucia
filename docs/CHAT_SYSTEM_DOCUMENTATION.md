# 📱 Dokumentasi Sistem Chat Real-Time Laravel

## Overview

Sistem chat real-time untuk Laravel 11 + Filament v4 dengan fitur grup dan private message, menggunakan **Laravel Reverb** (WebSocket).

---

## 📊 Database Schema

### 1. `chat_groups`

```php
Schema::create('chat_groups', function (Blueprint $table) {
    $table->id();
    $table->string('name');
    $table->text('description')->nullable();
    $table->string('type')->default('custom'); // 'custom' atau 'private'
    $table->foreignId('created_by')->constrained('users');
    $table->timestamps();
});
```

### 2. `chat_group_members` (Pivot)

```php
Schema::create('chat_group_members', function (Blueprint $table) {
    $table->id();
    $table->foreignId('chat_group_id')->constrained()->cascadeOnDelete();
    $table->foreignId('user_id')->constrained()->cascadeOnDelete();
    $table->string('role')->default('member'); // 'admin' atau 'member'
    $table->unique(['chat_group_id', 'user_id']);
});
```

### 3. `chat_messages`

```php
Schema::create('chat_messages', function (Blueprint $table) {
    $table->id();
    $table->foreignId('chat_group_id')->constrained()->cascadeOnDelete();
    $table->foreignId('user_id')->constrained();
    $table->text('message')->nullable();
    $table->enum('type', ['text', 'image', 'pdf'])->default('text');
    $table->string('file_path')->nullable();
    $table->string('file_name')->nullable();
    $table->unsignedInteger('file_size')->nullable(); // in bytes
    $table->boolean('is_forwarded')->default(false); // forwarded message flag
    $table->foreignId('reply_to_id')->nullable()->constrained('chat_messages');
    $table->timestamps();
    $table->softDeletes();

    // Index for faster queries
    $table->index(['chat_group_id', 'created_at']);
});
```

### 4. `message_reads`

```php
Schema::create('message_reads', function (Blueprint $table) {
    $table->id();
    $table->foreignId('chat_message_id')->constrained()->cascadeOnDelete();
    $table->foreignId('user_id')->constrained();
    $table->timestamp('read_at');
    $table->unique(['chat_message_id', 'user_id']);
});
```

---

## 🏗️ Models

### ChatGroup Model

**Path:** `app/Models/ChatGroup.php`

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class ChatGroup extends Model
{
    protected $fillable = ['name', 'description', 'type', 'created_by'];

    public function members(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'chat_group_members')
            ->withPivot('role');
    }

    public function messages(): HasMany
    {
        return $this->hasMany(ChatMessage::class);
    }

    public function latestMessage(): HasOne
    {
        return $this->hasOne(ChatMessage::class)->latest();
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function addMember(User $user, string $role = 'member'): void
    {
        if (!$this->members()->where('user_id', $user->id)->exists()) {
            $this->members()->attach($user->id, ['role' => $role]);
        }
    }

    public function removeMember(User $user): void
    {
        $this->members()->detach($user->id);
    }

    public function isCreator(User $user): bool
    {
        return $this->created_by === $user->id;
    }

    public function isMember(User $user): bool
    {
        return $this->members()->where('user_id', $user->id)->exists();
    }
}
```

### ChatMessage Model

**Path:** `app/Models/ChatMessage.php`

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;

class ChatMessage extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'chat_group_id',
        'user_id',
        'message',
        'type',
        'file_path',
        'file_name',
        'file_size',
        'is_forwarded',
        'reply_to_id',
    ];

    public function group(): BelongsTo
    {
        return $this->belongsTo(ChatGroup::class, 'chat_group_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function reads(): HasMany
    {
        return $this->hasMany(MessageRead::class);
    }

    public function replyTo(): BelongsTo
    {
        return $this->belongsTo(ChatMessage::class, 'reply_to_id');
    }

    public function getFileUrlAttribute(): ?string
    {
        return $this->file_path ? Storage::url($this->file_path) : null;
    }

    public function markAsReadBy(User $user): void
    {
        if (!$this->reads()->where('user_id', $user->id)->exists()) {
            $this->reads()->create([
                'user_id' => $user->id,
                'read_at' => now(),
            ]);
        }
    }

    public function isReadBy(User $user): bool
    {
        return $this->reads()->where('user_id', $user->id)->exists();
    }
}
```

### MessageRead Model

**Path:** `app/Models/MessageRead.php`

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MessageRead extends Model
{
    public $timestamps = false;

    protected $fillable = ['chat_message_id', 'user_id', 'read_at'];

    protected $casts = [
        'read_at' => 'datetime',
    ];

    public function message(): BelongsTo
    {
        return $this->belongsTo(ChatMessage::class, 'chat_message_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
```

### User Model (Tambahan Relationship)

```php
// Tambahkan di app/Models/User.php

public function chatGroups(): BelongsToMany
{
    return $this->belongsToMany(ChatGroup::class, 'chat_group_members')
        ->withPivot('role');
}
```

---

## 📡 Broadcasting Events

### 1. MessageSent Event

**Path:** `app/Events/MessageSent.php`

```php
<?php

namespace App\Events;

use App\Models\ChatMessage;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class MessageSent implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(public ChatMessage $message)
    {
        $this->message->load('user');
    }

    public function broadcastOn(): array
    {
        return [new PrivateChannel('chat.group.' . $this->message->chat_group_id)];
    }

    public function broadcastWith(): array
    {
        return [
            'message' => [
                'id' => $this->message->id,
                'user_id' => $this->message->user_id,
                'user_name' => $this->message->user->name,
                'message' => $this->message->message,
                'type' => $this->message->type,
                'file_url' => $this->message->file_url,
                'file_name' => $this->message->file_name,
                'created_at' => $this->message->created_at->format('H:i'),
            ],
        ];
    }
}
```

### 2. UserTyping Event

**Path:** `app/Events/UserTyping.php`

```php
<?php

namespace App\Events;

use App\Models\User;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class UserTyping implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public int $groupId,
        public User $user
    ) {}

    public function broadcastOn(): array
    {
        return [new PrivateChannel('chat.group.' . $this->groupId)];
    }

    public function broadcastWith(): array
    {
        return [
            'user_name' => $this->user->name,
            'user_id' => $this->user->id,
        ];
    }
}
```

### 3. MessageRead Event

**Path:** `app/Events/MessageRead.php`

```php
<?php

namespace App\Events;

use App\Models\ChatMessage;
use App\Models\User;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class MessageRead implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public ChatMessage $message,
        public User $user
    ) {}

    public function broadcastOn(): array
    {
        return [new PrivateChannel('chat.group.' . $this->message->chat_group_id)];
    }

    public function broadcastWith(): array
    {
        return [
            'message_id' => $this->message->id,
            'user_id' => $this->user->id,
            'user_name' => $this->user->name,
        ];
    }
}
```

---

## 🔐 Channel Authorization

**Path:** `routes/channels.php`

```php
<?php

use Illuminate\Support\Facades\Broadcast;

Broadcast::channel('chat.group.{groupId}', function ($user, $groupId) {
    return $user->chatGroups()->where('chat_groups.id', $groupId)->exists();
}, ['guards' => ['web']]);
```

---

## ⚙️ Konfigurasi

### .env

```env
BROADCAST_CONNECTION=reverb

REVERB_APP_ID=123456
REVERB_APP_KEY=your-reverb-key
REVERB_APP_SECRET=your-reverb-secret
REVERB_HOST=127.0.0.1
REVERB_PORT=8080
REVERB_SCHEME=http

VITE_REVERB_APP_KEY="${REVERB_APP_KEY}"
VITE_REVERB_HOST="${REVERB_HOST}"
VITE_REVERB_PORT="${REVERB_PORT}"
VITE_REVERB_SCHEME="${REVERB_SCHEME}"
```

### echo.js

**Path:** `resources/js/echo.js`

```javascript
import Echo from "laravel-echo";
import Pusher from "pusher-js";

window.Pusher = Pusher;
Pusher.logToConsole = true; // Debug mode

window.Echo = new Echo({
    broadcaster: "reverb",
    key: import.meta.env.VITE_REVERB_APP_KEY,
    wsHost: import.meta.env.VITE_REVERB_HOST,
    wsPort: import.meta.env.VITE_REVERB_PORT ?? 80,
    wssPort: import.meta.env.VITE_REVERB_PORT ?? 443,
    forceTLS: false, // true untuk production dengan SSL
    enabledTransports: ["ws", "wss"],
});

console.log("Echo Config:", {
    key: import.meta.env.VITE_REVERB_APP_KEY,
    host: import.meta.env.VITE_REVERB_HOST,
    port: import.meta.env.VITE_REVERB_PORT,
});
```

### app.js

**Path:** `resources/js/app.js`

```javascript
import "./bootstrap";
import "./echo";
```

### AdminPanelProvider (Load Echo di Filament)

**Path:** `app/Providers/Filament/AdminPanelProvider.php`

```php
// Tambahkan di dalam method panel()
->renderHook(
    'panels::head.end',
    fn () => \Illuminate\Support\Facades\Blade::render('@vite([\'resources/js/app.js\'])')
)
```

### vite.config.js

```javascript
import { defineConfig } from "vite";
import laravel from "laravel-vite-plugin";
import tailwindcss from "@tailwindcss/vite";

export default defineConfig({
    plugins: [
        laravel({
            input: [
                "resources/css/app.css",
                "resources/js/app.js",
                "resources/css/filament/admin/theme.css",
            ],
            refresh: true,
        }),
        tailwindcss(),
    ],
});
```

---

## 🎨 Fitur UI Lengkap

| Fitur                      | Deskripsi                                      |
| -------------------------- | ---------------------------------------------- |
| ✅ Grup Chat               | Buat grup dengan banyak anggota                |
| ✅ Private Chat (1-on-1)   | Chat personal antara 2 user                    |
| ✅ Real-time Messages      | Pesan muncul langsung via WebSocket            |
| ✅ Smart Polling Fallback  | Polling 5 detik jika WebSocket disconnect      |
| ✅ Connection Status       | Indikator 🟢 Live / 🔴 Connecting              |
| ✅ Typing Indicator        | Tampilkan "sedang mengetik..."                 |
| ✅ Read Receipts           | Lihat siapa yang sudah membaca (👁️)            |
| ✅ Unread Message Divider  | Pembatas "Pesan Belum Dibaca"                  |
| ✅ Date Dividers           | Pembatas tanggal (Hari Ini, Kemarin, dll)      |
| ✅ Reply to Message        | Balas pesan tertentu                           |
| ✅ Reply Click-to-Scroll   | Klik reply preview → scroll ke pesan asli      |
| ✅ Forward Message         | Forward pesan ke chat lain dengan indikator 🔀 |
| ✅ 3-Dot Context Menu      | Menu Reply, Forward, Copy, Info per pesan      |
| ✅ File Upload             | Upload gambar dan PDF                          |
| ✅ Drag & Drop Upload      | Seret file ke area input                       |
| ✅ Paste Image (Ctrl+V)    | Paste screenshot langsung                      |
| ✅ Image Lightbox          | Klik gambar untuk preview modal                |
| ✅ Enhanced File Display   | Preview file dengan size, icon, download       |
| ✅ Search Chat             | Cari chat di sidebar kiri                      |
| ✅ Right Sidebar           | Detail chat: members, shared files, stats      |
| ✅ Member Management       | Kelola anggota dengan modal Filament-style     |
| ✅ Scroll to Bottom Button | Tombol floating untuk scroll ke bawah          |
| ✅ Mobile Responsive       | Layout adaptif untuk mobile                    |

---

## 📁 Struktur File Lengkap

```
app/
├── Events/
│   ├── MessageSent.php
│   ├── UserTyping.php
│   └── MessageRead.php
├── Models/
│   ├── ChatGroup.php
│   ├── ChatMessage.php
│   └── MessageRead.php
├── Filament/
│   └── Pages/
│       └── ChatRoom.php
├── Providers/
│   └── Filament/
│       └── AdminPanelProvider.php

resources/
├── js/
│   ├── app.js
│   ├── bootstrap.js
│   └── echo.js
├── css/
│   ├── app.css
│   └── filament/admin/theme.css
├── views/
│   └── filament/
│       └── pages/
│           └── chat-room.blade.php

database/
└── migrations/
    ├── xxxx_create_chat_groups_table.php
    ├── xxxx_create_chat_group_members_table.php
    ├── xxxx_create_chat_messages_table.php
    └── xxxx_create_message_reads_table.php

routes/
├── channels.php
└── web.php

config/
└── broadcasting.php
```

---

## 🚀 Commands untuk Menjalankan

```bash
# Install Laravel Reverb
php artisan install:broadcasting

# Jalankan Development
php artisan serve           # Laravel server
npm run dev                 # Vite dev server
php artisan reverb:start    # WebSocket server
php artisan queue:work      # Queue worker (untuk broadcast)

# Clear Cache (jika ada masalah)
php artisan config:clear
php artisan route:clear
php artisan cache:clear
php artisan optimize:clear

# Regenerate Filament Assets
php artisan filament:assets
```

---

## 💡 Tips & Best Practices

1. **Private Chat = Grup 2 orang**

    - Gunakan `type = 'private'` untuk membedakan
    - Tidak perlu tabel terpisah

2. **Display Name untuk Private Chat**

    - Tampilkan nama lawan chat, bukan "Name1 & Name2"
    - Gunakan helper method `getDisplayName($group)`

3. **Visual Differentiation**

    - Avatar hijau 🟢 untuk private chat
    - Avatar biru 🔵 untuk grup

4. **Smart Polling**

    - Polling hanya aktif jika WebSocket disconnected
    - Interval 5 detik untuk fallback

5. **Read Receipts**

    - Tampilkan ikon 👁️ untuk melihat readers
    - Gunakan modal untuk detail lengkap

6. **File Storage**

    - Simpan di `storage/app/public/chat-attachments`
    - Jalankan `php artisan storage:link`

7. **Production Deployment**
    - Set `forceTLS: true` di echo.js
    - Gunakan `REVERB_SCHEME=https`
    - Setup Supervisor untuk reverb:start

---

## 🔧 Troubleshooting

### WebSocket tidak connect

1. Pastikan `php artisan reverb:start` berjalan
2. Cek `REVERB_SCHEME=http` untuk local
3. Pastikan `app.js` ter-load di Filament (cek AdminPanelProvider)

### Pesan tidak real-time

1. Cek browser console untuk error Echo
2. Pastikan channel authorization benar di `routes/channels.php`
3. Cek `BROADCAST_CONNECTION=reverb` di .env

### File upload gagal

1. Jalankan `php artisan storage:link`
2. Pastikan folder `storage/app/public` writable

---

_Dokumentasi Sistem Chat Real-Time Laravel_  
_Dibuat: 29 Desember 2024_  
_Diperbarui: 30 Desember 2024_  
_Kompatibel: Laravel 11 + Filament v4 + Laravel Reverb_
