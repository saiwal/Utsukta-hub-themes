# Chat apps (Matrix, Delta Chat)

Contacts can be reached on Matrix or Delta Chat in one click. The SPA resolves
a contact's addresses and links out to the app they already use, or, for
Matrix, opens the built-in client in Messenger (below):

| App        | Accepted values                                              | Link                          |
|------------|--------------------------------------------------------------|-------------------------------|
| Matrix     | `@user:server[:port]`, `matrix:u/user:server`, a matrix.to link | `https://matrix.to/#/@user:server` |
| Delta Chat | an `https://i.delta.chat/#…` invite link, or an email address | the invite link, or `mailto:` |

Prefer the Delta Chat invite link: it carries the key, so the first message is
encrypted. A plain email address opens whatever handles `mailto:`, which is
Delta Chat only if the user has set it as the mail handler.

Every link is `https:` or `mailto:`, so none of the bbcode/paste scheme
filters needed widening.

## Where addresses come from

`Api/ChatAddresses.php::forXchan()` merges four sources, in this order (the
first one to name a type+value wins, which is the `source` the UI sees):

| source        | Stored in                                                   | Who sees it |
|---------------|-------------------------------------------------------------|-------------|
| `private`     | your per-connection vCard, `abconfig(uid, xchan, system, vcard)` IMPP. This is core's Connedit vCard, so classic `/connedit` shows the same entries | you |
| `addressbook` | IMPP of a CardDAV card in *your* address books whose EMAIL/IMPP equals the contact's `xchan_addr`, or whose URL equals its `xchan_url` | you |
| `profile`     | a local channel's own list, pconfig `spa/chat_ids`          | whoever has `view_profile` |
| `actor`       | `PropertyValue` fields of a remote ActivityPub actor whose name looks like Matrix/Delta Chat/chat/Element, or whose value is a Matrix ID / matrix.to / i.delta.chat link. Cached 1h in `Zotlabs\Lib\Cache` (`spa:chatids:<hash>`), misses included | everyone |

`private` and `addressbook` entries show a lock in the menu.

Writing private entries replaces only the vCard's Matrix/Delta Chat IMPP. They
are stored with `TYPE=matrix` / `TYPE=deltachat`, and every other IMPP (XMPP,
…) and property core keeps there survives.

Every value is untrusted: actor fields are federated, vCards are imported, and
users type the rest. `normalize()` validates each one and drops whatever doesn't
pass. `packages/spa-core/src/lib/chat-links.ts` mirrors it for the editors and
the address book; keep the two in step.

## Publishing your own

Your addresses (Profile editor → "Chat addresses") also go out as
ActivityPub actor fields through the `encode_person` hook (`hooks/chatids.php`,
registered by `SpaTheme::HOOKS`), but only while your profile is public
(`view_profile` for an anonymous observer). Mastodon shows them as profile
fields. Another spa-core hub picks them up as the `actor` source.

The hook registers on theme enable, or on the first SPA request after an
update ([Hooks](hooks)).

## API

```
GET  /spa/chatids?xchan=<hash>                      → [{type, value, href, source}]
GET  /spa/chatids?self=1                            → your published list
POST /spa/chatids { self: [{type, value}] }         → set your published list
POST /spa/chatids { xchan, items: [{type, value}] } → set your private entries (connections only)
```

Visitors get the `profile` and `actor` sources only.

## UI

`src/shared/views/ChatApps.tsx`:
- `ChatAppsButton`: one link when there is a single address, a menu when there are several, nothing when there are none. Used in the author popover, the profile header and `/chanview`.
- `ChatMenuItems`: entries for an existing ⋯ menu, used in the connections list. Menu items mount only when the menu opens, so the list fetches nothing up front.
- `ChatAddressFields`: the editor, in the profile editor (own) and the connection editor (private).

The address book list links IMPP entries directly.

## Checks

- `node --experimental-strip-types packages/spa-core/src/lib/chat-links.test.ts`
- `npm run test:php -- ChatAddresses`
- `node --experimental-strip-types src/modules/messenger/matrix/{text,media-crypto}.test.ts` (one at a time)
- Live: `../matrix-ddev/` is a small Matrix server for ddev (`https://matrix.ddev.site`); start, logins and reset are in its README.

## Built-in Matrix client (Messenger → Matrix tab)

Your own Messenger (`/messenger/<you>`) has a **Matrix** tab next to DMs and
Chatrooms, once the **Matrix** app is switched on in Settings → Integrations.
That app is `modules/matrix/index.ts`: a route-less module that declares only
`frontendFeature` (`defaultEnabled: false`, like Jellyfin). The tab and the in-app
links from chat buttons both check `matrixEnabled()` in `matrix-session.ts`, which
never imports the SDK. Switching it off hides the tab, the unread badge and the alerts. A client already running
keeps syncing until reload, and the stored login is kept so switching back on is
instant. The contact chat buttons (matrix.to links) don't depend on the app. It runs entirely in the browser using `matrix-js-sdk` (pinned
exactly) and its Rust crypto (wasm). The hub never sees the password, the
access token or any messages.

| File | Role |
|------|------|
| `messenger/matrix-session.ts` | stored login (`localStorage` `hz-matrix:<uid>`, per hub channel), with no SDK import, so `ChatAppsButton` can check `hasMatrixSession()` from any page; the unread number for the menu (`matrixUnread()`) |
| `messenger/matrix/client.ts` | runs the SDK: one browser tab at a time (`claim()`), unread counts, login (password via `.well-known` discovery, or SSO), `resume()`, `logout()`, `recover()`, `openDirect()`. A `tick` signal bumps on every room/timeline/decryption event |
| `messenger/matrix/MatrixParts.tsx` | the list column (login, invites/DMs/rooms, recovery) and the pane router, lazy-loaded by `MessengerView` |
| `messenger/matrix/Timeline.tsx` | one room: messages, older pages, composer, read receipts, invite accept/decline |
| `messenger/matrix/MatrixMedia.tsx` + `media.ts` | attachments and avatars: mxc → object URL |
| `messenger/matrix/hub-files.ts` | hub cloud ⇄ Matrix: read a hub file to send a copy, save an attachment to Files |
| `messenger/matrix/alerts.ts` | new-message alerts, and muting a room |
| `messenger/matrix/text.ts` | what counts as a message, a message in one line, links in plain text, file names that are safe to save (pure; `text.test.ts`) |
| `messenger/matrix/MatrixShare.tsx` | "Send in Matrix" in the Share dialog, lazy-loaded by `ShareModal` |
| `messenger/matrix/media-crypto.ts` | attachment decryption + the blob-type allowlist (pure; `media-crypto.test.ts`) |
| `messenger/matrix/Verification.tsx` | emoji self-verification |

URLs live under `/messenger/<nick>/matrix`: `/<roomId>`, `/dm/<mxid>` (open
an existing DM or create an encrypted one, then replace the URL with the room's),
`/new`, and `/login` (the SSO return leg). When this browser is signed in, a
contact's Matrix chat button links to `/dm/<mxid>` instead of matrix.to. The
new-DM picker suggests connections from `GET /spa/chatids?type=matrix`, which
uses only the cheap sources: private vCards and local channels' published lists.

Notes on the implementation:
- **Lazy.** The SDK chunk and the 7.8 MB `matrix_sdk_crypto_wasm_bg.wasm` load only when Matrix is opened, or 3 s after any page for a user who chose "Connect when the hub opens" (⋯ menu; `auto` in the stored login, so per browser; `messenger/index.ts`). `HEAVY_TOOLS` in `build-sw.mjs` keeps `messenger/matrix/`, `matrix-js-sdk` and the shared `rust-crypto` chunk out of the precache; that shared chunk's manifest key has no package path, hence its own term.
- **Keeps running.** Once started, sync continues across SPA navigation until reload or sign-out, so returning to the tab is instant.
- **One tab at a time.** Two clients on one key store corrupt it (the SDK warns about this), so the client runs in the browser tab that holds the Web Lock `hz-matrix-<uid>`. Opening Matrix in a tab steals the lock: the other tab stops its client and shows a "Use it here" button (`elsewhere`) in place of the conversation; unsent text is kept until a reload. Connecting in the background (`connectQuietly()`) never steals. It waits in line, so when the tab running Matrix closes, a waiting one carries on.
- **Unread.** `unreadIn(room)` is the SDK's count of *messages*, which follows the account's push rules (a muted room counts nothing); an invitation is 1. Rows and minimised windows show it. The menu counts *conversations*, added to the chatrooms' badge in `messenger/index.ts`. The running tab broadcasts that number (`tellUnread()`, BroadcastChannel `hz-matrix`), so it is the same in every tab.
- **Alerts.** *Whether* a message alerts is up to the account's push rules (`getPushActionsForEvent()`), so mentions-only and muted rooms behave as in Element. *How* is this browser's choice: the bell above the list, one for all of Matrix, kept with the chatrooms' (`chatNotifyMode("matrix", "*")`, silent at first). No alert for a room you're looking at, or for the backlog after a load or a lost connection (only while the sync state is `Syncing`). An encrypted message waits for its decryption. Android can't show a notification from a page, so `alertNewMessage()` hands it to the service worker.
- **Muting.** The bell in a room's header writes a push rule the way Element does, so it holds in all the user's Matrix apps. `isMuted()` asks the rules about a made-up message rather than look for one particular rule, since apps write them differently.
- **Encryption.** Crypto and sync stores are IndexedDB databases prefixed `hz-matrix-<uid>-<mxid>`. New DMs are created encrypted. The "Unlock encrypted history" dialog takes a recovery key or passphrase: it cross-signs this device and restores the key backup. A banner prompts for it while the device isn't cross-signed.
- **Session verification.** `Verification.tsx` does emoji (SAS) self-verification. It is started from the tab (⋯ menu, or the unverified banner) with `requestOwnUserVerification()`, or arrives as `CryptoEvent.VerificationRequestReceived` from another of your sessions. QR is never advertised, so Element falls back to emoji. Once verified, the other device sends the backup key (`KeyBackupDecryptionKeyCached`) and the backup is restored with no recovery key needed. Incoming requests only show while the Matrix tab is mounted.
- **Media.** Downloads are authenticated (Matrix 1.11, bearer token) when the server advertises v1.11, and fall back to legacy unauthenticated URLs otherwise. Encrypted rooms send `file` instead of `url`; it is checked against `hashes.sha256` and then AES-CTR decrypted with WebCrypto, because the SDK doesn't do it. Object URLs are `blob:`, which runs in the hub's origin, so `safeType()` keeps a declared type only for raster images, audio and common video types: SVG, HTML and everything else become `application/octet-stream`. Images show a preview (a server thumbnail when unencrypted, else the sender's `thumbnail_file`, else the file itself) and open in the hub's image viewer: `Timeline` is a `useLightbox` container, and `fullImage` maps each preview `<img>` to the function that fetches the original. `data-no-zoom` keeps an image out of it. Videos load only on click. Audio loads inline. Files are always downloaded, never opened. Object URLs are never revoked (see the `ponytail:` note).
- **Sending attachments.** Use the paperclip, the Files/Photos picker (`FilePickerModal`), the camera, paste, or drop onto the timeline. Files go one at a time (`enqueue()`) with a progress bar, after checking the server's `m.upload.size`; the queue lives in `media.ts`, so it goes on when you leave the room. A hub file is always sent as a **copy**: Matrix contacts can't open the hub's private files. In an encrypted room the file is encrypted in the browser first (`encryptAttachment()`: AES-256-CTR, random IV high half, SHA-256 of the ciphertext, all unpadded base64). The ciphertext is uploaded as `application/octet-stream` with no filename, and the message carries `file` instead of `url`. Images send their `w`/`h` so viewers can reserve space.
- **Replies and reactions.** Each message has React and Reply actions: on hover/focus at desktop width, always visible on touch widths.
  - Replies send `m.relates_to.m.in_reply_to` with no legacy fallback. Incoming replies show a quote of the target, which scrolls to it on click when it's loaded. The old `> <@user> …` plain-text fallback is stripped, and `<mx-reply>` is already dropped from HTML.
  - Reactions come from the SDK's relation aggregation (`room.relations…getSortedAnnotationsByKey()`). They show as chips with counts, your own highlighted, and clicking a chip toggles it: send `m.reaction` or redact yours.
  - Twelve quick ones, then the hub's own `EmojiPanel` with `unicode`: it leaves out the hub's image-only emoji and hands over the character, because a shortcode is not a valid reaction key and other apps couldn't show the image. The composer's picker and `:` suggestions (`useEmoji({ unicode: true })`) do the same.
  - The same emoji with and without U+FE0F is one chip (`sameKey()`), and joining it uses the spelling already there. `mxc://` keys (custom reactions of other apps) show their image, or their shortcode until it's loaded.
- **Save to Files.** `saveToFiles()` puts an attachment into a `matrix` folder in the cloud root. A new file takes its folder's audience, so the folder is made private before the first file goes in, and one that is shared by now is refused. The upload sends `If-None-Match: *`, so it can't overwrite, and the listing is read back, because `/cloud` answers failures with status 200. An encrypted attachment is stored *decrypted* on the hub.
- **Send in Matrix.** `ShareModal` shows the row when the app is on and this browser is signed in. It sends the target's link as text; with `ShareTarget.file` set (a photo or a file, never a folder) and no guest link picked, it sends a copy instead.
- **Read receipts** go out only while the message can be seen: not for a minimised window, nor while the browser tab is hidden.
- **Spaces.** A rail like Element's: Home (every room), then each joined space. A space shows its rooms through subspaces, following `m.space.child` events that have a `via`. The choice is remembered per browser (`localStorage` `hz-matrix-space`). DMs with space members are *not* pulled into a space the way Element does. All/Unreads/People/Rooms chips filter the list.
- **Docked window.** The pop-out button in a room's header calls `openMatrix(roomId)` (`shared/views/modal-host.ts`, kind `matrix`), and `ModalHost` mounts `MatrixWindow` (in `MatrixParts.tsx`, so it is still the lazy chunk) inside `ComposerModal`. That gives it the same dock/modal/page/minimize modes as a chatroom window, and it survives navigation. Windows are in-memory only, so they close on reload. A window closes itself if Matrix is signed out.
- **Untrusted HTML.** `formatted_body` is sanitised to the Matrix spec's HTML subset into a DOM fragment, and links are forced to open in a new tab. An `<img>` survives only with an `mxc://` source, loaded through your homeserver; any other becomes its alt text, so a message can't make your browser call a foreign server. Bare addresses become links, except in code.
- **CSP.** Core's opt-in CSP sets no `connect-src`, and its `script-src` has `'unsafe-eval'`, which permits WebAssembly, so no hook change was needed.
- **Hub logout.** Logging out of the hub signs this browser out of Matrix too, for every channel, and deletes the encryption keys (`forgetMatrix()`, called by `LogoutView`; not when a delegate hands a channel back). A homeserver that doesn't answer is given five seconds. The session is keyed by channel id, so another channel never sees it.

Not built yet:
- thumbnails for sent images/videos (viewers fall back to the full file)
- sending the hub's custom emoji, @-mentions, formatting your own messages, keeping a half-written message across a reload
- threads, editing/deleting your own messages, and edit history (edits show their newest text)
- verifying *other people* (only your own sessions so far)
- setting up key backup from here
- alerts while no tab of the hub is open (Matrix push needs a push gateway)

## Not done

Delta Chat can't run in a browser, because it needs IMAP/SMTP connections, so it
stays links-only. XMPP/Signal would be one more type in `normalize()` and
`normalizeChat()`.
