# Jellyfin

SPA का Jellyfin player हर user की अपनी सुविधा है: हर user इसे **Settings → Integrations** में चालू करता है और अपने Jellyfin server में साइन इन करता है। हब-स्तर की कोई सेटिंग नहीं, और थीम के अलावा हब पर कुछ इंस्टॉल नहीं करना।

<!-- how_it_reaches_the_media_server -->
## Media server तक कैसे पहुँचता है

users के ब्राउज़र Jellyfin से **सीधे** बात करते हैं। हब कभी Jellyfin server से proxy या fetch नहीं करता — इसलिए हब से बाहर कोई traffic नहीं, server-side request forgery का कोई रास्ता नहीं, और media कभी PHP से नहीं गुज़रता। Jellyfin tokens user के ब्राउज़र (localStorage) में रहते हैं।

users की मदद करते समय जानने लायक़ नतीजे:

- user का डिवाइस उनके Jellyfin server तक पहुँच पाना चाहिए। सिर्फ़ घर वाला server सिर्फ़ उसी नेटवर्क या VPN पर चलता है।
- server **HTTPS** पर, ब्राउज़र के भरोसे वाले certificate के साथ होना चाहिए — हब HTTPS पर है, और ब्राउज़र उससे `http://` requests रोकते हैं।
- Jellyfin डिफ़ॉल्ट रूप से खुले CORS headers भेजता है; browsing और playback के लिए Jellyfin में कोई कॉन्फ़िगरेशन नहीं चाहिए।
- **Local Network Access.** जब Jellyfin का पता किसी निजी IP पर जाता है (घर का server, या *split DNS* जो LAN clients को अंदरूनी पता देता है), ब्राउज़र सार्वजनिक हब से उस तक पहुँचने को local-network request मानते हैं। Chrome एक बार "devices on your local network" की अनुमति पूछता है; इसे अनुमति देनी होगी। Firefox (`network.lna.*`, डिफ़ॉल्ट रूप से चालू) सादी image/stream requests जाने देता है पर **CORS preflights रद्द कर देता है** — साइन इन और devices सूची "CORS request did not succeed. Status code: (null)" के साथ विफल होते हैं, जबकि server ख़ुद ठीक जवाब देता है। `Access-Control-Allow-Private-Network` header Firefox में मदद नहीं करता। उपाय: LAN clients को भी सार्वजनिक पता दें (उस host के लिए split-DNS override हटाएँ), सार्वजनिक रूप से resolve होने वाले नाम के साथ VPN से server तक पहुँचें, या user `network.lna.blocking` को `false` करे।

<!-- content_security_policy -->
## Content Security Policy

अगर साइट कॉन्फ़िगरेशन में **content_security_policy** चालू है, तो हब की भेजी policy को users के Jellyfin hosts को `connect-src`, `media-src` और `img-src` के लिए (और लाइव अपडेट के लिए `wss:`) अनुमति देनी होगी। Hubzilla यह header `content_security_policy` hook से बनाता है; डिफ़ॉल्ट (CSP बंद) में कुछ नहीं चाहिए।

<!-- what_the_hub_stores -->
## हब क्या सहेजता है

| डेटा | कहाँ | क्यों |
|---|---|---|
| प्रोफ़ाइल "Listening now" के दर्शक | pconfig `spa` / `jf_np_audience` (`off`, `self`, `connections`, `public`) | डिफ़ॉल्ट रूप से बंद। user player की सेटिंग्स में तय करता है। |
| उस card के लिए मौजूदा track | pconfig `spa` / `jf_np_state` (शीर्षक, कलाकार, एल्बम, data URL के रूप में छोटा कवर thumbnail, timestamp) | चलाते समय user का ब्राउज़र भेजता है; 20 मिनट बाद पुराना माना जाता है; दर्शक off करने पर मिटता है। |
| साझा कवर और screenshots | user के फ़ोटो एल्बम (Wall Photos) | user के साझा करने पर `wall_attach` से अपलोड। |
| "Remember on my hub" साइन इन (opt-in) | pconfig `spa_vault` / `jellyfin` और `_vault` | user के ब्राउज़र में सिर्फ़ user के जाने passphrase से **end-to-end encrypted** (PBKDF2 + AES-GCM), फिर चैनल की key pair से भी sealed। एडमिन और हब इसे नहीं पढ़ सकते; भूला passphrase वापस नहीं मिलता। दूसरे pconfig की तरह clones में sync होता है। |
| साझा clips | user की क्लाउड फ़ाइलें | user के clip साझा करने पर `wall_attach` से अपलोड (MP4, अधिकतम एक मिनट)। |

endpoint `GET/POST /spa/jellyfin-nowplaying` है (handler `JellyfinNowPlaying`)। विज़िटर के reads मालिक के चुने दर्शकों से जाँचे जाते हैं; writes के लिए मालिक का session और CSRF token चाहिए।

<!-- watch_listen_parties -->
## देखने / सुनने की party

parties Jellyfin की built-in **SyncPlay** इस्तेमाल करती हैं। Jellyfin की तरफ़:

- हर प्रतिभागी का उसी Jellyfin server पर अकाउंट होना चाहिए। Hubzilla Jellyfin अकाउंट नहीं बनाता।
- अकाउंट की SyncPlay अनुमति में समूह बनाना और जुड़ना शामिल हो (नए users के लिए Jellyfin का डिफ़ॉल्ट)।

निमंत्रण सामान्य निजी संदेश हैं; party chat उसी संदेश thread में होती है।

<!-- browser_assets -->
## ब्राउज़र assets

video player `hls.js` (light build, ~115 KB gzipped) सिर्फ़ तब लोड करता है जब किसी वीडियो को बदलना हो, और clipping थीम का bundled ffmpeg WebAssembly लोड करती है (लगभग 30 MB, हर ब्राउज़र में एक बार, थीम के `assets/ffmpeg/` से)। दोनों में से कोई offline precache में नहीं।

<!-- turning_it_off -->
## बंद करना

users इसे **Settings → Integrations** में बंद करते हैं: player, उसके लाइव अपडेट और हब को भेजे pushes रुक जाते हैं। दिख रहा "Listening now" card तब हटता है जब उसका सहेजा track पुराना हो जाए (लगभग 20 मिनट); दर्शक off करने पर तुरंत हटता है।
