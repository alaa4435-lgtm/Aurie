<?php

use App\Models\ContactMessage;
use App\Models\User;

beforeEach(function () {
    $this->withoutVite();
    $this->admin = User::factory()->admin()->create();
});

it('lists messages with the unread ones first', function () {
    ContactMessage::factory()->read()->create(['first_name' => 'Read', 'created_at' => now()]);
    ContactMessage::factory()->create(['first_name' => 'Waiting', 'created_at' => now()->subDay()]);

    $this->actingAs($this->admin)->get(route('admin.messages.index'))
        ->assertOk()
        ->assertSeeInOrder(['Waiting', 'Read']);
});

it('shows an empty state without messages', function () {
    $this->actingAs($this->admin)->get(route('admin.messages.index'))
        ->assertSee(__('admin.messages.empty'));
});

it('shows one message, escaped, with a reply link and a delete dialog', function () {
    $message = ContactMessage::factory()->create(['message' => '<script>alert(1)</script> Hello', 'email' => 'sender@example.com']);

    $this->actingAs($this->admin)->get(route('admin.messages.show', $message))
        ->assertOk()
        ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt; Hello', false)
        ->assertDontSee('<script>alert(1)</script>', false)
        ->assertSee('mailto:sender@example.com', false)
        ->assertSee('<dialog id="delete-message"', false);
});

it('marks a message as read', function () {
    $message = ContactMessage::factory()->create();

    $this->actingAs($this->admin)
        ->from(route('admin.messages.show', $message))
        ->patch(route('admin.messages.read', $message))
        ->assertRedirect(route('admin.messages.show', $message))
        ->assertSessionHas('status', __('admin.messages.marked_read'));

    expect($message->fresh()->read_at)->not->toBeNull();
});

it('deletes a message', function () {
    $message = ContactMessage::factory()->create();

    $this->actingAs($this->admin)->delete(route('admin.messages.destroy', $message))
        ->assertRedirect(route('admin.messages.index'));

    $this->assertModelMissing($message);
});
