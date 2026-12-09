<?php

namespace Tests\Feature;

use App\Events\MessageSent;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\User;
use App\Notifications\NewMessageNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ChatAppTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get('/conversations')->assertRedirect('/login');
    }

    public function test_non_member_cannot_view_or_post_to_conversation(): void
    {
        $alice = User::factory()->create();
        $bob = User::factory()->create();
        $outsider = User::factory()->create();

        $conversation = Conversation::create(['is_group' => false]);
        $conversation->users()->attach([$alice->id, $bob->id]);

        $this->actingAs($outsider)
            ->get(route('conversations.show', $conversation))
            ->assertForbidden();

        $this->actingAs($outsider)
            ->postJson(route('messages.store', $conversation), ['body' => 'Hello'])
            ->assertForbidden();
    }

    public function test_member_can_send_message_and_event_is_dispatched(): void
    {
        Event::fake([MessageSent::class]);

        $alice = User::factory()->create();
        $bob = User::factory()->create();

        $conversation = Conversation::create(['is_group' => false]);
        $conversation->users()->attach([$alice->id, $bob->id]);

        $response = $this->actingAs($alice)
            ->postJson(route('messages.store', $conversation), [
                'body' => 'Hello Bob!',
            ]);

        $response->assertCreated()
            ->assertJsonPath('message.body', 'Hello Bob!')
            ->assertJsonPath('message.user_id', $alice->id);

        $this->assertDatabaseHas('messages', [
            'conversation_id' => $conversation->id,
            'user_id' => $alice->id,
            'body' => 'Hello Bob!',
        ]);

        Event::assertDispatched(MessageSent::class);
    }

    public function test_message_validation_rejects_empty_or_too_long_body(): void
    {
        $alice = User::factory()->create();
        $conversation = Conversation::create(['is_group' => false]);
        $conversation->users()->attach([$alice->id]);

        $this->actingAs($alice)
            ->postJson(route('messages.store', $conversation), ['body' => ''])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['body']);

        $this->actingAs($alice)
            ->postJson(route('messages.store', $conversation), ['body' => str_repeat('a', 2001)])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['body']);
    }

    public function test_only_author_can_update_or_delete_message(): void
    {
        $alice = User::factory()->create();
        $bob = User::factory()->create();

        $conversation = Conversation::create(['is_group' => false]);
        $conversation->users()->attach([$alice->id, $bob->id]);

        $message = Message::create([
            'conversation_id' => $conversation->id,
            'user_id' => $alice->id,
            'body' => 'Original text',
        ]);

        $this->actingAs($bob)
            ->patchJson(route('messages.update', $message), ['body' => 'Hacked'])
            ->assertForbidden();

        $this->actingAs($bob)
            ->deleteJson(route('messages.destroy', $message))
            ->assertForbidden();

        $this->actingAs($alice)
            ->patchJson(route('messages.update', $message), ['body' => 'Edited text'])
            ->assertOk()
            ->assertJsonPath('message.body', 'Edited text');

        $this->actingAs($alice)
            ->deleteJson(route('messages.destroy', $message))
            ->assertOk();

        $this->assertDatabaseMissing('messages', ['id' => $message->id]);
    }

    public function test_login_page_has_no_exposed_credentials_and_registration_enforces_strong_password(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertDontSeeText('Demo Accounts')
            ->assertDontSeeText('ali@example.com');

        $this->post('/register', [
            'name' => 'Zain',
            'email' => 'zain@example.com',
            'password' => '123456',
            'password_confirmation' => '123456',
        ])->assertSessionHasErrors('password');

        $this->post('/register', [
            'name' => 'Zain',
            'email' => 'zain@example.com',
            'password' => 'SecurePass99',
            'password_confirmation' => 'SecurePass99',
        ])->assertRedirect();

        $this->assertAuthenticated();
    }

    public function test_member_can_reply_to_message_and_trigger_typing_indicator(): void
    {
        $alice = User::factory()->create(['name' => 'Alice']);
        $bob = User::factory()->create(['name' => 'Bob']);

        $conversation = Conversation::create(['is_group' => false]);
        $conversation->users()->attach([$alice->id, $bob->id]);

        $original = Message::create([
            'conversation_id' => $conversation->id,
            'user_id' => $alice->id,
            'body' => 'Are you free?',
        ]);

        $replyResponse = $this->actingAs($bob)
            ->postJson(route('messages.store', $conversation), [
                'body' => 'Yes, let us talk!',
                'reply_to_id' => $original->id,
            ]);

        $replyResponse->assertCreated()
            ->assertJsonPath('message.reply_to.id', $original->id)
            ->assertJsonPath('message.reply_to.user_name', 'Alice')
            ->assertJsonPath('message.reply_to.body', 'Are you free?');

        $this->actingAs($bob)
            ->post(route('conversations.typing', $conversation))
            ->assertNoContent();

        $this->actingAs($alice)
            ->getJson(route('messages.index', $conversation))
            ->assertOk()
            ->assertJsonPath('typing_users.0', 'Bob');
    }

    public function test_file_upload_reactions_search_group_management_and_moderation(): void
    {
        Storage::fake('public');
        Notification::fake();

        $alice = User::factory()->create(['name' => 'Alice']);
        $bob = User::factory()->create(['name' => 'Bob']);
        $carol = User::factory()->create(['name' => 'Carol']);

        $group = Conversation::create(['name' => 'Core Team', 'is_group' => true]);
        $group->users()->attach([$alice->id, $bob->id]);

        $this->actingAs($alice)
            ->post(route('conversations.members.add', $group), ['user_id' => $carol->id])
            ->assertRedirect();
        $this->assertTrue($group->users()->where('users.id', $carol->id)->exists());

        $this->actingAs($alice)
            ->delete(route('conversations.members.remove', [$group, $carol]))
            ->assertRedirect();
        $this->assertFalse($group->users()->where('users.id', $carol->id)->exists());

        $file = UploadedFile::fake()->create('diagram.png', 100, 'image/png');
        $uploadRes = $this->actingAs($alice)
            ->postJson(route('messages.store', $group), [
                'body' => 'Check this diagram',
                'attachment' => $file,
            ]);

        $uploadRes->assertCreated()
            ->assertJsonPath('message.attachment_name', 'diagram.png')
            ->assertJsonPath('message.is_image', true);

        $messageId = $uploadRes->json('message.id');
        Notification::assertSentTo($bob, NewMessageNotification::class);

        $this->actingAs($bob)
            ->postJson(route('messages.reactions', $messageId), ['emoji' => '🔥'])
            ->assertOk()
            ->assertJsonPath('reactions.0.emoji', '🔥')
            ->assertJsonPath('reactions.0.count', 1);

        $this->actingAs($bob)
            ->postJson(route('messages.reactions', $messageId), ['emoji' => '🔥'])
            ->assertOk()
            ->assertJsonCount(0, 'reactions');

        $this->actingAs($bob)
            ->getJson(route('messages.search', ['q' => 'diagram']))
            ->assertOk()
            ->assertJsonPath('results.0.id', $messageId);

        $dm = Conversation::create(['is_group' => false]);
        $dm->users()->attach([$alice->id, $bob->id]);

        $this->actingAs($alice)
            ->postJson(route('users.block', $bob))
            ->assertOk()
            ->assertJsonPath('blocked', true);

        $this->actingAs($bob)
            ->postJson(route('messages.store', $dm), ['body' => 'Can you see this?'])
            ->assertForbidden();

        $this->actingAs($alice)
            ->postJson(route('reports.store'), [
                'reported_user_id' => $bob->id,
                'reason' => 'Spam',
            ])
            ->assertCreated();

        $this->assertDatabaseHas('reports', [
            'reporter_id' => $alice->id,
            'reported_user_id' => $bob->id,
            'reason' => 'Spam',
        ]);
    }

    public function test_forwarding_pinning_starring_chat_preferences_and_profile_update(): void
    {
        Storage::fake('public');
        Notification::fake();

        $alice = User::factory()->create(['name' => 'Alice']);
        $bob = User::factory()->create(['name' => 'Bob']);

        $chat1 = Conversation::create(['is_group' => false]);
        $chat1->users()->attach([$alice->id, $bob->id]);

        $chat2 = Conversation::create(['name' => 'Announcements', 'is_group' => true]);
        $chat2->users()->attach([$alice->id, $bob->id]);

        $msg = Message::create([
            'conversation_id' => $chat1->id,
            'user_id' => $alice->id,
            'body' => 'Important update',
        ]);

        // Forward message
        $this->actingAs($alice)
            ->postJson(route('messages.forward', $msg), ['conversation_id' => $chat2->id])
            ->assertCreated()
            ->assertJsonPath('message.is_forwarded', true)
            ->assertJsonPath('message.body', 'Important update');

        // Pin & Star message
        $this->actingAs($alice)
            ->postJson(route('messages.pin', $msg))
            ->assertOk()
            ->assertJsonPath('is_pinned', true);

        $this->actingAs($bob)
            ->postJson(route('messages.star', $msg))
            ->assertOk()
            ->assertJsonPath('is_starred', true);

        // Mute chat2 for Bob, then @mention Bob so he still gets notified
        $this->actingAs($bob)->post(route('conversations.mute', $chat2))->assertRedirect();
        $this->actingAs($bob)->post(route('conversations.pin', $chat1))->assertRedirect();

        $this->actingAs($alice)
            ->postJson(route('messages.store', $chat2), ['body' => 'Hey @Bob please check'])
            ->assertCreated();

        Notification::assertSentTo($bob, NewMessageNotification::class);

        // Profile update
        $this->actingAs($alice)
            ->patch(route('profile.update'), [
                'name' => 'Alice Khan',
                'status_text' => 'In a meeting',
                'bio' => 'Product Lead',
                'avatar' => UploadedFile::fake()->create('avatar.png', 50, 'image/png'),
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('users', [
            'id' => $alice->id,
            'name' => 'Alice Khan',
            'status_text' => 'In a meeting',
            'bio' => 'Product Lead',
        ]);
    }

    public function test_last_seen_delivery_status_and_strict_mime_validation(): void
    {
        $alice = User::factory()->create(['name' => 'Alice']);
        $bob = User::factory()->create(['name' => 'Bob']);

        $dm = Conversation::create(['is_group' => false]);
        $dm->users()->attach([$alice->id, $bob->id]);

        // Alice sends a message (initially undelivered)
        $msgRes = $this->actingAs($alice)
            ->postJson(route('messages.store', $dm), ['body' => 'Ping'])
            ->assertCreated();

        $msgId = $msgRes->json('message.id');
        $this->assertNull(Message::find($msgId)->delivered_at);
        $this->assertNotNull($alice->fresh()->last_seen_at);

        // Bob polls messages -> marks message as delivered and updates Bob's last_seen_at
        $this->actingAs($bob)
            ->getJson(route('messages.index', $dm))
            ->assertOk();

        $this->assertNotNull(Message::find($msgId)->delivered_at);

        // Alice polls -> sees delivered_ids and Bob as Online
        $this->actingAs($alice)
            ->getJson(route('messages.index', $dm))
            ->assertOk()
            ->assertJsonPath('delivered_ids.0', $msgId)
            ->assertJsonPath('peer_last_seen', 'Online');

        // Disallowed MIME type is rejected on server
        $badFile = UploadedFile::fake()->create('script.php', 10, 'application/x-php');
        $this->actingAs($alice)
            ->postJson(route('messages.store', $dm), ['attachment' => $badFile])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['attachment']);
    }

    public function test_polls_disappearing_scheduled_invite_export_and_two_factor(): void
    {
        $alice = User::factory()->create(['name' => 'Alice', 'password' => 'SecretPass1']);
        $bob = User::factory()->create(['name' => 'Bob']);
        $carol = User::factory()->create(['name' => 'Carol']);

        $group = Conversation::create(['name' => 'Ops Team', 'is_group' => true]);
        $group->users()->attach([$alice->id, $bob->id]);

        // Polls
        $this->actingAs($alice)
            ->post(route('polls.store', $group), [
                'question' => 'Deploy time?',
                'options' => ['Morning', 'Evening'],
            ])
            ->assertRedirect();

        $poll = $group->polls()->first();
        $option = $poll->options()->first();

        $this->actingAs($bob)
            ->post(route('polls.vote', $poll), ['poll_option_id' => $option->id])
            ->assertRedirect();

        $this->assertEquals(1, $option->votes()->count());

        // Invite link
        $this->actingAs($alice)->post(route('conversations.invite', $group))->assertRedirect();
        $group->refresh();
        $this->assertNotNull($group->invite_token);

        $this->actingAs($carol)
            ->get(route('conversations.join', $group->invite_token))
            ->assertRedirect(route('conversations.show', $group));
        $this->assertTrue($group->users()->where('users.id', $carol->id)->exists());

        // Disappearing timer
        $this->actingAs($alice)
            ->post(route('conversations.disappearing', $group), ['disappearing_after_seconds' => 3600])
            ->assertRedirect();

        $expRes = $this->actingAs($alice)
            ->postJson(route('messages.store', $group), ['body' => 'Self-destructing note'])
            ->assertCreated();
        $this->assertNotNull(Message::find($expRes->json('message.id'))->expires_at);

        // Scheduled message
        $schedRes = $this->actingAs($alice)
            ->postJson(route('messages.store', $group), [
                'body' => 'Future reminder',
                'scheduled_at' => now()->addHour()->toIso8601String(),
            ]);
        $schedRes->assertStatus(202)->assertJsonPath('scheduled', true);

        // Export chat
        $this->actingAs($alice)
            ->get(route('conversations.export', $group))
            ->assertOk()
            ->assertSee('Self-destructing note');

        // Two-factor authentication (hashed code sent via TwoFactorCodeNotification)
        Notification::fake();
        $this->actingAs($alice)->post(route('profile.two-factor'))->assertRedirect();
        $this->assertTrue($alice->fresh()->two_factor_enabled);

        $this->post('/logout');
        $this->post('/login', [
            'email' => $alice->email,
            'password' => 'SecretPass1',
        ])->assertRedirect(route('two-factor.show'));

        $this->assertGuest();

        $hashedCode = $alice->fresh()->two_factor_code;
        $this->assertNotEquals(6, strlen($hashedCode)); // Stored hashed, not plaintext

        $capturedCode = null;
        Notification::assertSentTo($alice, \App\Notifications\TwoFactorCodeNotification::class, function ($notification) use ($alice, &$capturedCode) {
            $mail = $notification->toMail($alice);
            if (preg_match('/(\d{6})/', implode(' ', $mail->introLines), $m)) {
                $capturedCode = $m[1];
            }

            return true;
        });

        $this->post(route('two-factor.verify'), ['code' => $capturedCode])
            ->assertRedirect();

        $this->assertAuthenticatedAs($alice);
    }

    public function test_broadcast_channels_stories_contacts_and_webrtc_signaling(): void
    {
        Storage::fake('public');

        $alice = User::factory()->create(['name' => 'Alice']);
        $bob = User::factory()->create(['name' => 'Bob', 'email' => 'bob@example.com']);

        // Broadcast channel: only creator can post
        $this->actingAs($alice)
            ->post(route('conversations.group'), [
                'name' => 'News Channel',
                'user_ids' => [$bob->id],
                'is_broadcast' => true,
            ])
            ->assertRedirect();

        $channel = Conversation::where('name', 'News Channel')->firstOrFail();
        $this->assertTrue($channel->is_broadcast);

        $this->actingAs($alice)
            ->postJson(route('messages.store', $channel), ['body' => 'Official announcement'])
            ->assertCreated();

        $this->actingAs($bob)
            ->postJson(route('messages.store', $channel), ['body' => 'Subscriber reply'])
            ->assertForbidden();

        // Stories (24h)
        $this->actingAs($alice)
            ->post(route('stories.store'), [
                'caption' => 'Working on PulseChat!',
                'media' => UploadedFile::fake()->create('story.jpg', 100, 'image/jpeg'),
            ])
            ->assertRedirect();

        $story = $alice->stories()->first();
        $this->assertNotNull($story);

        $this->actingAs($bob)->delete(route('stories.destroy', $story))->assertForbidden();
        $this->actingAs($alice)->delete(route('stories.destroy', $story))->assertRedirect();

        // Contacts
        $this->actingAs($alice)
            ->post(route('contacts.store'), ['email' => 'bob@example.com'])
            ->assertRedirect();
        $this->assertTrue($alice->contacts()->where('users.id', $bob->id)->exists());

        $this->actingAs($alice)
            ->delete(route('contacts.destroy', $bob))
            ->assertRedirect();
        $this->assertFalse($alice->contacts()->where('users.id', $bob->id)->exists());

        // WebRTC signaling
        $dm = Conversation::create(['is_group' => false]);
        $dm->users()->attach([$alice->id, $bob->id]);

        $this->actingAs($alice)
            ->postJson(route('calls.signal', $dm), [
                'type' => 'offer',
                'is_video' => true,
                'payload' => ['sdp' => 'fake-sdp'],
            ])
            ->assertOk();

        $this->actingAs($bob)
            ->getJson(route('calls.poll', $dm))
            ->assertOk()
            ->assertJsonPath('signals.0.type', 'offer')
            ->assertJsonPath('signals.0.from_name', 'Alice');
    }

    public function test_all_pages_render_without_errors_and_optional_poll_option_works(): void
    {
        $alice = User::factory()->create(['name' => 'Alice']);
        $bob = User::factory()->create(['name' => 'Bob', 'email' => 'bob2@example.com']);

        $dm = Conversation::create(['is_group' => false]);
        $dm->users()->attach([$alice->id, $bob->id]);

        $msg1 = Message::create([
            'conversation_id' => $dm->id,
            'user_id' => $alice->id,
            'body' => 'First message',
            'is_pinned' => true,
        ]);

        Message::create([
            'conversation_id' => $dm->id,
            'user_id' => $bob->id,
            'reply_to_id' => $msg1->id,
            'body' => 'Second message',
        ]);

        // Optional blank 3rd option in poll should succeed
        $this->actingAs($alice)
            ->post(route('polls.store', $dm), [
                'question' => 'Lunch?',
                'options' => ['Pizza', 'Biryani', null],
            ])
            ->assertRedirect();

        $this->assertEquals(2, $dm->polls()->first()->options()->count());

        // Pagination (before_id)
        $this->actingAs($alice)
            ->getJson(route('messages.index', ['conversation' => $dm->id, 'before_id' => $msg1->id + 1]))
            ->assertOk()
            ->assertJsonPath('messages.0.id', $msg1->id);

        // Render all Blade pages cleanly (including when peer has read messages)
        $this->actingAs($bob)->get(route('conversations.show', $dm))->assertOk();
        $stranger = User::factory()->create(['name' => 'StrangerUser', 'email' => 'stranger@example.com']);
        $this->actingAs($alice)->get('/conversations')
            ->assertOk()
            ->assertSee('PulseChat')
            ->assertInertia(fn ($page) => $page->component('Chat/Index')
                ->where('directContacts', fn ($c) => collect($c)->contains('id', $bob->id) && ! collect($c)->contains('id', $stranger->id)));
        $this->actingAs($alice)->get(route('conversations.show', $dm))->assertOk()->assertSee('First message')->assertSee('Lunch?');

        $channel = Conversation::create([
            'name' => 'Updates',
            'is_group' => true,
            'is_broadcast' => true,
            'created_by' => $alice->id,
        ]);
        $channel->users()->attach([$alice->id, $bob->id]);

        $this->actingAs($bob)
            ->get(route('conversations.show', $channel))
            ->assertOk()
            ->assertInertia(fn ($page) => $page->where('activeConversation.can_post_broadcast', false));

        $this->post('/logout');
        $this->get('/login')->assertOk();
        $this->get('/register')->assertOk();
        $this->get('/forgot-password')->assertOk();
        $this->get('/reset-password/sample-token')->assertOk();
    }

    public function test_change_password_multi_account_switcher_and_global_incoming_call(): void
    {
        $alice = User::factory()->create(['name' => 'Alice', 'password' => 'OldPass123']);
        $bob = User::factory()->create(['name' => 'Bob', 'password' => 'BobPass123']);

        // Change password from settings
        $this->actingAs($alice)
            ->put(route('profile.password'), [
                'current_password' => 'WrongPass1',
                'password' => 'NewPass123',
                'password_confirmation' => 'NewPass123',
            ])
            ->assertSessionHasErrors('current_password');

        $this->actingAs($alice)
            ->put(route('profile.password'), [
                'current_password' => 'OldPass123',
                'password' => 'NewPass123',
                'password_confirmation' => 'NewPass123',
            ])
            ->assertRedirect();

        // Multi-account login & switcher in same browser session
        $this->actingAs($alice)
            ->get(route('accounts.add'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page->component('Auth/Login')->where('addingAccount', true));

        $this->post(route('accounts.add.store'), [
            'email' => $bob->email,
            'password' => 'BobPass123',
        ])->assertRedirect(route('conversations.index', ['as' => $bob->id]));

        $this->assertAuthenticatedAs($bob);

        // Switch back to Alice in 1 click
        $this->post(route('accounts.switch', $alice))
            ->assertRedirect(route('conversations.index', ['as' => $alice->id]));

        $this->assertAuthenticatedAs($alice);

        // Logout Alice -> automatically falls back to Bob who is still signed in
        $this->post(route('logout'))
            ->assertRedirect(route('conversations.index'));

        $this->assertAuthenticatedAs($bob);

        // Global incoming call detection
        $dm = Conversation::create(['is_group' => false]);
        $dm->users()->attach([$alice->id, $bob->id]);

        $this->actingAs($alice)
            ->postJson(route('calls.signal', $dm), [
                'type' => 'offer',
                'is_video' => false,
                'payload' => ['sdp' => 'offer-sdp'],
            ])
            ->assertOk();

        $this->actingAs($bob)
            ->getJson(route('calls.incoming'))
            ->assertOk()
            ->assertJsonPath('call.from_name', 'Alice')
            ->assertJsonPath('call.conversation_id', $dm->id);

        $this->assertDatabaseHas('call_logs', [
            'conversation_id' => $dm->id,
            'caller_id' => $alice->id,
            'callee_id' => $bob->id,
            'status' => 'ringing',
        ]);
    }

    public function test_three_users_can_operate_simultaneously_in_separate_tabs_of_same_browser(): void
    {
        $alice = User::factory()->create(['name' => 'Alice Tab', 'password' => 'Pass1234']);
        $bob = User::factory()->create(['name' => 'Bob Tab', 'password' => 'Pass1234']);
        $carol = User::factory()->create(['name' => 'Carol Tab', 'password' => 'Pass1234']);
        $stranger = User::factory()->create(['name' => 'Stranger Tab']);

        $group = Conversation::create(['name' => '3-Tab Room', 'is_group' => true]);
        $group->users()->attach([$alice->id, $bob->id, $carol->id]);

        // Sign in all 3 accounts into the same browser session
        $this->post('/login', ['email' => $alice->email, 'password' => 'Pass1234'])
            ->assertRedirect(route('conversations.index', ['as' => $alice->id]));

        $this->post('/accounts/add', ['email' => $bob->email, 'password' => 'Pass1234'])
            ->assertRedirect(route('conversations.index', ['as' => $bob->id]));

        $this->post('/accounts/add', ['email' => $carol->email, 'password' => 'Pass1234'])
            ->assertRedirect(route('conversations.index', ['as' => $carol->id]));

        // Each tab acts as its own user simultaneously
        $this->get(route('conversations.show', ['conversation' => $group->id, 'as' => $alice->id]))
            ->assertOk()
            ->assertSee('Alice Tab');

        $this->get(route('conversations.show', ['conversation' => $group->id, 'as' => $bob->id]))
            ->assertOk()
            ->assertSee('Bob Tab');

        $this->get(route('conversations.show', ['conversation' => $group->id, 'as' => $carol->id]))
            ->assertOk()
            ->assertSee('Carol Tab');

        // Tab 2 (Bob) and Tab 1 (Alice) send messages concurrently via header / query
        $this->withHeader('X-Tab-User', (string) $bob->id)
            ->postJson(route('messages.store', $group), ['body' => 'From Bob Tab'])
            ->assertCreated()
            ->assertJsonPath('message.user_id', $bob->id);

        $this->postJson(route('messages.store', ['conversation' => $group->id, 'as' => $alice->id]), ['body' => 'From Alice Tab'])
            ->assertCreated()
            ->assertJsonPath('message.user_id', $alice->id);

        // Spoofing an account not signed into this browser is ignored
        $spoofRes = $this->postJson(route('messages.store', ['conversation' => $group->id, 'as' => $stranger->id]), ['body' => 'Spoof check'])
            ->assertCreated();
        $this->assertNotEquals($stranger->id, $spoofRes->json('message.user_id'));
    }

    public function test_story_tracks_who_viewed_it(): void
    {
        $alice = User::factory()->create(['name' => 'Alice Story']);
        $bob = User::factory()->create(['name' => 'Bob Viewer']);

        $this->actingAs($alice)->post(route('stories.store'), [
            'caption' => 'My 24h update',
        ])->assertRedirect();

        $story = \App\Models\Story::firstOrFail();

        // Bob views Alice's story
        $this->actingAs($bob)
            ->postJson(route('stories.view', $story))
            ->assertOk()
            ->assertJsonPath('views_count', 1);

        // Alice sees Bob in her story's viewers list
        $this->actingAs($alice)
            ->get('/conversations')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('stories.0.views_count', 1)
                ->where('stories.0.viewers.0.name', 'Bob Viewer')
            );
    }
}
