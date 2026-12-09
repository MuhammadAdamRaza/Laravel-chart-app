# PulseChat

A real-time, responsive messaging web application built with PHP 8.3, Laravel 13, Inertia.js, Vue 3, Tailwind CSS v4, MySQL, and WebRTC.

## Features

- **Authentication & Security**
  - Registration, sign-in, sign-out, password reset, and in-settings password change
  - Strong password enforcement (`Password::min(8)->letters()->numbers()`) and rate-limited auth/messaging routes
  - Optional Two-Factor Authentication with hashed 6-digit codes sent via email notification
  - Multi-tab & multi-account support in a single browser (`?as=<user_id>`, `X-Tab-User`, `sessionStorage` tab lock, account switcher)
- **Chats, Groups, Broadcast Channels & Contacts**
  - One-to-one direct chats, group chats, and one-way broadcast channels
  - Group admin authorization for managing members, invite links (`/join/{token}`), disappearing timers, and pinning
  - Pin, mute, and archive conversations per user
  - Contacts directory (add/remove by email) and WhatsApp-style New Chat picker
  - Export conversation history as `.txt`
- **Messaging & Media**
  - Reply/quote, forward, pin, star, edit, and policy-protected delete (with orphan attachment cleanup)
  - Emoji picker, toggleable emoji reactions, and mobile-friendly tap-to-reveal bubble actions
  - `@mentions` with notifications (even in muted chats)
  - Polls with live vote percentages and visual progress bars
  - Disappearing messages timer (`1h`, `24h`, `7d`) and scheduled messages (published & pruned via Laravel Scheduler)
  - Voice note recording (`MediaRecorder`), image lightbox preview, video/audio inline playback, drag-and-drop & clipboard paste uploads (20 MB limit, server-side MIME validation)
  - 24-hour Stories strip and viewer with WhatsApp-style view tracking ("Viewed by" list)
- **Real-Time, Calls & Experience**
  - Broadcasting (`MessageSent` event, private & `chat.online` presence channels) + consolidated live polling sync
  - Live typing indicator (animated 3-dot bubble + header status), last-seen / online status, and 3-state delivery receipts (`Sent ✓`, `Delivered ✓✓`, `Read ✓✓`)
  - WebRTC peer-to-peer voice & video calls with global incoming call alerts and call history tab
  - Queued database notifications + browser desktop notifications
  - User blocking and user/message reporting
  - Polished glassmorphic Inertia + Vue 3 responsive UI (mobile & desktop) with smooth Vue transitions, Dark Mode toggle, crisp SVG icons, and ambient auth screens

## Requirements

- PHP 8.3+
- Composer
- Node.js 20+ & npm
- MySQL / MariaDB

## Setup

1. Clone the repository and install dependencies:
   ```bash
   composer install
   npm install
   npm run build
   ```

2. Configure environment variables in `.env` (copy from `.env.example` if needed):
   ```env
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=chat-app
   DB_USERNAME=root
   DB_PASSWORD=
   ```

3. Generate application key, link storage, and run migrations:
   ```bash
   php artisan key:generate
   php artisan storage:link
   php artisan migrate
   ```

4. Start the development server, queue worker, and scheduler:
   ```bash
   php artisan serve
   php artisan queue:work
   php artisan schedule:work
   ```

## Running Tests

```bash
php artisan test
```
