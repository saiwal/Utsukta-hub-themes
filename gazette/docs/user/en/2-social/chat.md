# Chat

The Chat app (`/chat/<nick>`) provides real-time chatrooms attached to a channel. A channel can host multiple chatrooms, each with its own topic and access settings.

![Chat rooms list page](chat/rooms.png)

## Chatroom List

The main Chat page shows all chatrooms available on this channel:
- Room name
- Description (if set)
- Number of current participants (if visible)

Click a room name to enter it.

![Chatroom list with room names and descriptions](chat/rooms.png)

## Inside a Chatroom

Once inside a room, you see:
- **Message history** — the most recent messages; scroll up (or click **Load older messages** at the top) for earlier ones
- **Message input** — at the bottom, type and send
- **Participant list** — the people button in the title bar shows who's in the room

Hover a sender's picture or name, or anyone in the participant list (tap on a phone), to see their card: profile link, connect, message and the other actions you know from posts. Direct messages in Messenger work the same way.

![Chatroom view with message history, input field, and participant list](chat/room.png)

## Sending a Message

Type in the message input at the bottom and press **Enter** (or click the send button) to post your message. Messages appear immediately for everyone in the room.

## New-Message Alerts

Each chat window has a bell button in its title bar that cycles through three modes for that room:
- **Sound** — a short chime when someone else posts
- **Push** — a browser notification (your browser asks for permission the first time)
- **Silent** — no alert (the default)

Alerts only fire while you aren't looking at the room — the tab is in the background, the browser isn't focused, or the window is minimised — and only while the chat window is open. Your choice is remembered per room, in this browser.

## Unread Rooms

A room with messages you haven't seen yet gets a small coloured dot next to its name — in the Chat page's room list, the Chatrooms widget and the Bookmarked Rooms widget. Opening the room clears it. Your own messages never count as unread.

The **Chat** item in the navigation also shows how many of *your own* rooms have unread messages. It checks about once a minute while the tab is visible, so a new message can take up to a minute to show.

Unread state is kept in your browser: reading a room on your phone won't clear the dot on your laptop. Rooms you had never opened before this feature arrived start out as read.

## Leaving a Room

Navigate away from the chatroom page to leave. You can return at any time and read recent history.

## Visiting Someone Else's Chat

Navigate to `/chat/<their-nick>` to see the public chatrooms on another channel. You can join and participate if you have permission.

> **Note:** The Chat app must be installed on the channel. The room owner can restrict access to specific connections or groups.

## Invitations and Rooms on Other Hubs

When the owner creates a room restricted to specific people, they can tick **Notify invited members** — each invitee gets a private post with a link to the room. The link logs you in on the owner's hub when you follow it, so the room recognises you even if your channel lives elsewhere.

To keep the room for later, click the bookmark icon next to the room link (**Bookmark this link**): it is saved straight into your **Bookmarked Rooms**. (On an older invite the saved bookmark is titled "Join here" — rename it from the Bookmarks page.) You can also open the room and click its bookmark button. When you're visiting a room on someone else's hub, that button opens **your own hub** in a new tab with a "Bookmark this chatroom" card: check the title, click **Save**, then **Back to the room**.

A chat window here can only join rooms on your own hub. A bookmarked room on another hub opens on that hub in a new tab, logged in as you — straight into the room, full-page, if that hub also runs this interface.

Bookmarked rooms on another hub get an unread dot too, and count toward the Chat badge, **if that hub also runs this interface**: bookmarking the room asks the owner's hub to tell yours when someone posts. It does so at most once every 5 minutes per room, and not while you're in the room. Clicking the bookmark clears the dot. Rooms on a hub running classic Hubzilla only never get a dot.

For such a room you can also get a **push notification**: click the bell on its row in the Bookmarked Rooms widget. The first time, your browser asks for notification permission. Push is off by default, set per room, and follows the same 5-minute limit. Tapping the notification opens the room on its hub, logged in as you.

## Matrix in Messenger

Messenger can also hold your [Matrix](https://matrix.org) conversations. Turn on **Matrix** in **Settings → Integrations**, open the **Matrix** tab in Messenger and sign in with your Matrix account. The account stays in this browser: the hub never sees your password or your messages.

- **Emoji** — the smiley button opens the same picker as in posts, with the same recently used ones, and `:` plus a few letters suggests some while you type. The hub's own emoji are left out, because other Matrix apps couldn't show them.
- **Reactions** — hover a message (on a phone the buttons are always there) and choose one of the quick reactions, or **More emoji** for all of them.
- **Sending files** — from your device, from Files and Photos, or straight from the camera; you can also paste or drop them. The other side gets a **copy**: your own file stays as private as it was, but deleting it later doesn't take the copy back.
- **Save to Files** — the **⋯** next to a received attachment saves it into a folder called `matrix` in your Files, which only you can open. If you share that folder, saving there stops until it's private again. An encrypted attachment is stored *unencrypted*, so whoever runs this hub could read it; **Download** keeps it off the hub.
- **Send in Matrix** — while you're signed in, **Share** on a post, photo or file has this entry. A post goes as a link, a photo or file as a copy — or as a link too, if you picked a guest link first.
- **Unread** — the number on Messenger in the menu counts the conversations with something new, chatrooms and Matrix together. An unanswered invitation counts too.
- **Alerts** — the bell above the list works like a chatroom's (sound, push or silent, which is the default), for all of Matrix. The bell inside a conversation mutes just that one, in all your Matrix apps; what you muted in Element is quiet here as well. Browsers play the sound only once you've clicked somewhere on the page.
- **Staying connected** — Matrix connects when you open it, and stays connected until you close or reload the page. To have it connect by itself, choose **Connect when the hub opens** in the **⋯** menu. Alerts need an open hub tab.
- **One tab at a time** — open Matrix in a second tab and it moves there. **Use it here** brings it back.
- **Signing out** — logging out of the hub signs this browser out of Matrix too and deletes its encryption keys. To read older encrypted messages after signing in again, you need the recovery key you saved in another Matrix app, or another session that is still signed in.

## Bookmarked Rooms Widget

Lists chatrooms you've bookmarked, with a quick link to jump back into any of them. Rooms show an unread dot (on another hub, only if it also runs this interface); rooms on other hubs open there in a new tab. Only visible to you, not visitors.

## Room Card Widget

An opt-in showcase card that highlights one specific chatroom you choose — its name and who's currently inside, with a join link. Add it from the widget picker, then use its gear icon to pick the room; add several copies to feature more than one room.

## Pinned Rooms Widget

A small, always-on widget that follows you to every page, not just Chat. Pin a room to keep it here as a collapsible mini-chat panel — expand it to read recent messages and send new ones without leaving the page you're on. It's pinned, so it has no toolbar and can't be removed or reordered from the widget picker.
