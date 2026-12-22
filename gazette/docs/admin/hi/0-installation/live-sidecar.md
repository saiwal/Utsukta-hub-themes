# लाइव सेवा (Live sidecar)

*लाइव सेवा* (अंग्रेज़ी में *live sidecar*) एक वैकल्पिक सहायक प्रोग्राम है जो हब के साथ-साथ चलता है। इससे चैट, सीधे संदेश और सूचनाएँ तुरंत आती हैं, और लोग wiki पेज, notes, kanban boards और drawings साथ मिलकर एडिट कर सकते हैं। इसके बिना हब पहले की तरह ही, थोड़ी-थोड़ी देर में जाँचकर, चलता है। इसे कभी भी जोड़ा, रोका या हटाया जा सकता है।

यह एक छोटा [Bun](https://bun.sh) प्रोग्राम है जो थीम के साथ `<थीम फ़ोल्डर>/spa-live/server.js` पर आता है। यह database कभी नहीं पढ़ता और कोई सामग्री नहीं रखता: कौन किसमें शामिल हो सकता है यह हब तय करता है, और सेवा सिर्फ़ "कुछ बदला है" के संकेत आगे पहुँचाती है।

```
browser ──wss://<hub>/live──► web server ──► sidecar (127.0.0.1:7789)
                                                │  ▲
               hub PHP ── publish (signed) ─────┘  │
               hub PHP ◄── heartbeat every 30s ────┘
```

तीन चीज़ों का मेल बैठना चाहिए:

1. **लाइव सेवा की प्रक्रिया** चल रही हो और हब का गुप्त कोड जानती हो।
2. **Web server** `/live` को WebSocket के रूप में उस तक पहुँचाए।
3. **Admin → Live → लाइव सेवा इस्तेमाल करें** चालू हो।

सेवा शुरू होने के 30 सेकंड के अंदर **Admin → Live** का status card उसे **चल रही है** दिखाता है, switch चालू होने से पहले भी, इसलिए पहला चरण अलग से जाँचा जा सकता है।

<!-- docker -->
## Docker

<!-- the_hubzilla-docker_image -->
### hubzilla-docker image

इस image में लाइव सेवा पहले से शामिल है (amd64 और arm64; Bun का arm/v7 build नहीं है, इसलिए वहाँ हब इसके बिना चलता है)। container इसे शुरू करता है, बंद हो जाए तो फिर चलाता है, पहली बार में गुप्त कोड बनाता है, और उसका Apache `/live` को पहले से आगे भेजता है। दो काम आपके लिए बचते हैं:

1. आपके **सामने वाले reverse proxy** को `/live` पर WebSocket upgrades आगे भेजने होंगे।
   - nginx: `proxy_http_version 1.1;` और साथ में `proxy_set_header Upgrade $http_upgrade;` व `proxy_set_header Connection "upgrade";` (नीचे बिना Docker वाला nginx नियम देखें)।
   - nginx-proxy / Traefik / Caddy: डिफ़ॉल्ट रूप से चालू।
   - Nginx Proxy Manager: host के लिए **Websockets support** चालू करें।
2. इसे **Admin → Live** में चालू करें।

अगर यह चलती नहीं दिखती:

```sh
docker compose logs app | grep hz-live                      # launcher को क्या मिला
docker exec hubzilla_app curl -s http://127.0.0.1:7789/health  # जवाब {"v":1,…} होना चाहिए
```

"No theme ships spa-live/server.js yet" का मतलब है कि इंस्टॉल की हुई थीम लाइव सेवा से पुरानी है; थीम अपडेट करें, container 5 मिनट के अंदर इसे ढूँढ लेगा, restart की ज़रूरत नहीं।

<!-- another_docker_setup -->
### कोई दूसरा Docker setup

अगर आपका हब ऐसे image में चलता है जिसमें लाइव सेवा नहीं है, तो इसे आधिकारिक Bun image से अलग container के रूप में चलाएँ, थीम फ़ोल्डर को read-only mount करके:

```yaml
services:
  live:
    image: oven/bun:1
    restart: unless-stopped
    command: ["bun", "/theme/spa-live/server.js"]
    volumes:
      # हब का थीम फ़ोल्डर, जैसे …/extend/theme/utsukta-themes/solidified
      - ./hubzilla/extend/theme/utsukta-themes/solidified:/theme:ro
    environment:
      LIVE_SECRET: "<Admin → Live वाला गुप्त कोड>"
      HUB_URL: "http://app"   # हब का container, जैसे लाइव सेवा उस तक पहुँचती है
      LIVE_HOST: "0.0.0.0"    # सिर्फ़ loopback नहीं, container network पर सुने
      LIVE_PORT: "7789"
    # `ports:` नहीं — सिर्फ़ हब और proxy को इस तक पहुँचना चाहिए
```

फिर:

- **Admin → Live** में **लाइव सेवा का आंतरिक URL** को `http://live:7789` करें (हब का PHP इसे यहीं पाता है), और सहेजें।
- नीचे के नियमों में web server के `/live` को `127.0.0.1:7789` की जगह `live:7789` पर भेजें।
- अगर हब सिर्फ़ HTTPS पर जवाब देता है या सादे HTTP को redirect करता है, तो `HUB_URL` में उसका सार्वजनिक `https://` पता दें।

<!-- bare_metal -->
## बिना Docker

<!-- 1_install_bun -->
### 1. Bun इंस्टॉल करें

```sh
curl -fsSL https://bun.sh/install | sudo BUN_INSTALL=/usr/local bash
bun --version
```

इससे `bun` `/usr/local/bin/bun` पर आता है, जहाँ नीचे वाली सेवा उसे ढूँढती है। Bun 1.x का कोई भी version चलेगा।

<!-- 2_run_it_as_a_service -->
### 2. इसे systemd सेवा के रूप में चलाएँ

**Admin → Live → सेवा चलाना** एक systemd unit दिखाता है जिसमें इस हब के paths, URL और गुप्त कोड पहले से भरे हैं। उसे `/etc/systemd/system/hubzilla-live.service` नाम से सहेजें। वह ऐसी दिखती है:

```ini
[Unit]
Description=Hubzilla live sidecar (spa-live)
After=network.target

[Service]
ExecStart=/usr/local/bin/bun /var/www/hubzilla/extend/theme/utsukta-themes/solidified/spa-live/server.js
Environment=LIVE_SECRET=…
Environment=HUB_URL=https://hub.example.org
Environment=LIVE_PORT=7789
User=www-data
Restart=always

[Install]
WantedBy=multi-user.target
```

unit में हब का गुप्त कोड है, इसलिए उसे सिर्फ़ root के पढ़ने लायक़ बनाएँ (`chmod 600`), या `Environment=` वाली पंक्तियाँ सिर्फ़ root के पढ़ने लायक़ फ़ाइल में ले जाकर उनकी जगह `EnvironmentFile=/etc/hubzilla-live.env` इस्तेमाल करें। फिर:

```sh
sudo systemctl daemon-reload
sudo systemctl enable --now hubzilla-live
journalctl -u hubzilla-live -f        # "spa-live v1 listening on 127.0.0.1:7789"
curl -s http://127.0.0.1:7789/health  # {"v":1,…}
```

`User=` वही user होना चाहिए जिससे आपका web server PHP चलाता है (Debian/Ubuntu पर `www-data`, बाक़ी जगह `nginx` या `apache`); उसे सिर्फ़ थीम फ़ोल्डर पढ़ना होता है।

<!-- 3_pass_live_through_the_web_server -->
### 3. `/live` को web server से गुज़ारें

**Admin → Live** वाला नियम हब की HTTPS साइट में जोड़ें, फिर web server reload करें।

**nginx**, हब के `server { … }` block के अंदर:

```nginx
location = /live {
    proxy_pass http://127.0.0.1:7789;
    proxy_http_version 1.1;
    proxy_set_header Upgrade $http_upgrade;
    proxy_set_header Connection "upgrade";
    proxy_read_timeout 1h;
}
```

**Apache**, हब के `<VirtualHost *:443>` के अंदर:

```apache
ProxyPass /live ws://127.0.0.1:7789/live
```

Apache को अपने proxy modules चाहिए: `sudo a2enmod proxy proxy_wstunnel && sudo systemctl reload apache2`।

अगर सामने कोई और proxy (CDN, load balancer) है, तो उसे भी WebSockets आगे भेजने होंगे।

<!-- 4_switch_it_on -->
### 4. चालू करें

**Admin → Live**: **चल रही है** दिखने तक रुकें, फिर **लाइव सेवा इस्तेमाल करें** चालू करके सहेजें।

<!-- settings -->
## सेटिंग्स

| सेटिंग | क्या करती है |
|---|---|
| **लाइव सेवा इस्तेमाल करें** | क्लाइंट लाइव सेवा तभी इस्तेमाल करते हैं जब यह चालू हो *और* सेवा ने पिछले 90 सेकंड में हाज़िरी दी हो; वरना वे थोड़ी-थोड़ी देर में जाँचते रहते हैं। |
| **लाइव सुविधाएँ** | कौन-से हिस्से इसे इस्तेमाल करें: चैट, सीधे संदेश, सूचनाएँ, साथ मिलकर एडिट करना… |
| **सार्वजनिक WebSocket URL** | browsers और apps कहाँ जुड़ते हैं। ख़ाली = `wss://<hub>/live`, जिसे ऊपर के नियम परोसते हैं। इसे तभी बदलें जब लाइव सेवा किसी दूसरे host या path पर हो। |
| **लाइव सेवा का आंतरिक URL** | हब का PHP events कहाँ भेजता है। ख़ाली = `http://127.0.0.1:7789`। यह वही होना चाहिए जहाँ लाइव सेवा सुनती है। |
| **नया गुप्त कोड** | साझा गुप्त कोड बदल देता है। इसके बाद चल रही सेवा को मना कर दिया जाता है: `LIVE_SECRET` अपडेट करें और उसे restart करें (`systemctl restart hubzilla-live`; hubzilla-docker पर container restart करें)। |

लाइव सेवा ख़ुद ये environment variables पढ़ती है:

| Variable | डिफ़ॉल्ट | अर्थ |
|---|---|---|
| `LIVE_SECRET` | — (ज़रूरी) | हब का गुप्त कोड, जैसा Admin → Live में दिखता है। |
| `HUB_URL` | — | हब का पता, जैसे लाइव सेवा उस तक पहुँचती है; उसकी हाज़िरी (heartbeat) और साथ मिलकर एडिट होने वाले documents लोड करने के लिए। इसके बिना हब को सेवा कभी चलती नहीं दिखती। |
| `LIVE_HOST` | `127.0.0.1` | किस पते पर सुने। loopback ही रखें, जब तक सेवा किसी दूसरी मशीन या container पर न हो। |
| `LIVE_PORT` | `7789` | किस port पर सुने। |

internet से सिर्फ़ `/live` तक पहुँच होनी चाहिए। अगर लाइव सेवा loopback के बाहर भी सुनती है, तो उसका port firewall के पीछे रखें: उसके बाक़ी endpoints signature जाँचते हैं, पर उन्हें खुला रखने की कोई वजह नहीं।

<!-- troubleshooting -->
## समस्या सुलझाना

- **Admin → Live कभी "चल रही है" नहीं दिखाता।** heartbeat हब तक नहीं पहुँच रहा। लाइव सेवा का log देखें, जाँचें कि `HUB_URL` सही है और सेवा वहाँ तक पहुँच सकती है, और `LIVE_SECRET` Admin → Live में दिखने वाले गुप्त कोड से मेल खाता है (**नया गुप्त कोड** के बाद मेल नहीं खाता)।
- **सेवा चल रही है, पर कुछ तुरंत नहीं आता।** browsers WebSocket नहीं खोल पा रहे। browser के developer tools में `/live` की request का जवाब `101 Switching Protocols` होना चाहिए। `502` का मतलब है कि web server लाइव सेवा तक नहीं पहुँच रहा (ग़लत port या host); `404` या HTML पेज का मतलब है कि `/live` नियम नहीं है या हब के catch-all नियम के बाद रखा है; तुरंत बंद हो जाने वाला connection अक्सर बताता है कि सामने का कोई proxy upgrade को गिरा देता है।
- **सिर्फ़ कुछ events तुरंत आते हैं।** **लाइव सुविधाएँ** जाँचें, और यह भी कि **लाइव सेवा का आंतरिक URL** वहीं इशारा करता है जहाँ लाइव सेवा सुनती है: हब के events वहीं जाते हैं।
- **Content Security Policy.** हब की CSP चालू हो तो `connect-src` में WebSocket URL (`wss://<hub>`) की अनुमति होनी चाहिए।
- **अपडेट करना।** थीम का अपडेट नई `server.js` लाता है; उसे चलाने के लिए लाइव सेवा restart करें (`systemctl restart hubzilla-live`; hubzilla-docker पर container restart करें)।
- **बंद करना।** **लाइव सेवा इस्तेमाल करें** बंद करके सहेजें; क्लाइंट फिर से थोड़ी-थोड़ी देर में जाँचने लगते हैं। फिर चाहें तो सेवा भी रोक दें।
