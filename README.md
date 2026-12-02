# PulseChat

A real-time, responsive messaging web application built with PHP 8.3, Laravel 13, MySQL, Tailwind CSS, and WebRTC.

## Features

- **Authentication & Security**
  - Registration, sign-in, sign-out, password reset, and in-settings password change
  - Strong password enforcement (`Password::min(8)->letters()->numbers()`) and rate-limited auth routes
  - Optional Two-Factor Authentication (6-digit verification challenge)
  - Multi-tab & multi-account support in a single browser (`?as=<user_id>`, `X-Tab-User`, account switcher)
- **Chats, Groups, Broadcast Channels & Contacts**
  - One-to-one direct chats, group chats, and one-way broadcast channels
  - Group member management (add/remove/leave) and shareable invite links (`/join/{token}`)
  - Pin, mute, and archive conversations per user
  - Contacts directory (add/remove by email) and WhatsApp-style New Chat picker
  - Export conversation history as `.txt`
- **Messaging & Media**
  - Reply/quote, forward, pin, star, edit, and policy-protected delete
  - Emoji picker and toggleable emoji reactions
  - `@mentions` with notifications (even in muted chats)
  - Polls with live vote percentages
  - Disappearing messages timer (`1h`, `24h`, `7d`) and scheduled messages
  - Voice note recording (`MediaRecorder`), image/video/audio inline playback, drag-and-drop & clipboard paste uploads (20 MB limit, server-side MIME validation)
  - 24-hour Stories strip and viewer
- **Real-Time, Calls & Experience**
  - Broadcasting (`MessageSent` event, private & `chat.online` presence channels) + live polling sync
  - Live typing indicator, last-seen / online status, and 3-state delivery receipts (`Sent ✓`, `Delivered ✓✓`, `Read ✓✓`)
  - WebRTC peer-to-peer voice & video calls with global incoming call alerts and call history tab
  - Queued database notifications + browser desktop notifications
  - User blocking and user/message reporting
  - Responsive mobile/desktop UI with Dark Mode toggle

## Requirements

- PHP 8.3+
- Composer
- MySQL / MariaDB

## Setup

1. Clone the repository and install dependencies:
   ```bash
   composer install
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

4. Start the development server (and queue worker for background notifications):
   ```bash
   php artisan serve
   php artisan queue:work
   ```

## Running Tests

```bash
php artisan test
```
