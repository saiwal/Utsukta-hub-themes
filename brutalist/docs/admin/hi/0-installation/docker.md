# Docker से इंस्टॉल करना

इस इंटरफ़ेस वाला हब चलाने का सबसे तेज़ तरीक़ा [hubzilla-docker](https://github.com/saiwal/hubzilla-docker) image है। इसमें Hubzilla, आधिकारिक addons, Utsukta थीमें (`solidified` और उसके रूप), mail भेजना, बैकग्राउंड jobs और [लाइव सेवा](live-sidecar) शामिल हैं, और container के हर restart पर यह इन सबको अपडेट करता है।

amd64, arm64 और arm/v7 के लिए बने-बनाए images उपलब्ध हैं (arm/v7 लाइव सेवा के बिना चलता है)।

<!-- what_you_need -->
## क्या चाहिए

- Docker और Docker Compose वाला एक server।
- हब के लिए एक domain या subdomain, जो server की ओर इशारा करता हो। Hubzilla को अपने domain की जड़ पर ही रहना होगा (`https://hub.example.org`, न कि `https://example.org/hub`), और पता बाद में बदला नहीं जा सकता।
- सामने एक reverse proxy जो HTTPS दे (nginx-proxy, Traefik, Caddy, Nginx Proxy Manager…)। container ख़ुद port 80 पर सादा HTTP बोलता है।
- बाहर जाने वाली mail के लिए एक SMTP अकाउंट। mail चले बिना आप admin अकाउंट पंजीकृत नहीं कर सकते।

<!-- 1_get_the_files -->
## 1. फ़ाइलें लाएँ

```sh
git clone https://github.com/saiwal/hubzilla-docker.git
cd hubzilla-docker
cp .env.example .env
cp docker-compose.yml.example docker-compose.yml
```

<!-- 2_fill_in_env -->
## 2. `.env` भरें

| सेटिंग | क्या भरें |
|---|---|
| `SSMTP_*`, `REVALIASES_*` | आपका mail server, user और पासवर्ड। two-factor login वाले providers के लिए app password इस्तेमाल करें। |
| `ROOT_PASSWORD`, `DB_USER`, `DB_PASS`, `DB_NAME` | database के पासवर्ड और नाम: अपने चुनें, लंबे और random। |
| `HUBZILLA_VERSION` | `master` (डिफ़ॉल्ट) stable branch के साथ चलता है; कोई release tag उसी version पर टिका देता है (tags framagit.org/hubzilla/core पर देखें)। |
| `THEME_REPOS` | जैसा है वैसा रहने दें: यही Utsukta थीमें लाता है, `solidified` समेत। |

<!-- 3_connect_your_reverse_proxy -->
## 3. अपना reverse proxy जोड़ें

`docker-compose.yml` हब को `nginx_default` नाम के एक external Docker network पर रखता है, जहाँ आपके reverse proxy के होने की उम्मीद है। या तो अपने proxy के लिए यही network नाम इस्तेमाल करें, या फ़ाइल में इसे अपने proxy के network से बदल दें।

अपने हब के domain के लिए proxy को HTTPS के साथ `app` container (`hubzilla_app`), port 80 पर भेजें। लाइव सेवा के लिए proxy को `/live` पर **WebSockets** भी आगे भेजने होंगे; [लाइव सेवा](live-sidecar) देखें।

<!-- 4_start_it -->
## 4. शुरू करें

```sh
docker compose up -d
docker compose logs -f app
```

पहली बार शुरू होने पर Hubzilla, addons और थीमें एक Docker volume में clone होती हैं, जिसमें कुछ मिनट लगते हैं। log में Apache शुरू होता दिखे तो हब तैयार है।

<!-- 5_run_the_setup -->
## 5. Setup चलाएँ

`https://<आपका domain>` खोलें (`https://` के साथ: यहाँ `http://` पता देने से federation टूट जाता है)। Hubzilla का setup ये पूछता है:

- **Database**: server `db`, और आपकी `.env` वाले user, पासवर्ड और नाम। Type MySQL।
- **साइट का URL**: आपका `https://` पता।
- **Administrator का email**: वह पता जिससे आप पंजीकरण करेंगे। इस पते से पंजीकृत पहला अकाउंट admin बनता है।

फिर उसी email पते से अपना अकाउंट पंजीकृत करें और मिली हुई mail से उसकी पुष्टि करें।

<!-- 6_switch_to_this_interface -->
## 6. इस इंटरफ़ेस पर आएँ

**Admin → Themes** में `solidified` को अनुमति दें, फिर **Admin → [Site](site)** में उसे **Default theme** चुनें। users अपनी सेटिंग्स में अब भी अनुमति वाली कोई दूसरी थीम चुन सकते हैं। इसके रूपों (`stardate`, `brutalist`, `terminal`, `gazette`) को भी साथ में अनुमति दी जा सकती है; ये सब एक ही API साझा करते हैं।

<!-- updating -->
## अपडेट करना

```sh
docker compose restart
```

हर restart सबसे नया Hubzilla, addons और थीमें लाता है (अगर version टिकाया न हो) और database के अपडेट चलाता है। ऐसा अपडेट जो server hooks जोड़े, उसके बाद **Admin → [Themes](themes)** में थीम को एक बार बंद करके फिर चालू करें।

<!-- where_things_are -->
## क्या कहाँ है

- हब की फ़ाइलें: `hubzilla_data` volume, जो `/var/www/html` पर mount है। इसे bind mount से न बदलें: पहली बार के clone को ख़ाली volume चाहिए।
- Database: `docker-compose.yml` के पास `./db_data`।
- Hubzilla की `.htconfig.php`: `docker exec -it hubzilla_app bash`, फिर `/var/www/html/.htconfig.php` एडिट करें।
- command-line tools web user के रूप में चलते हैं: `docker exec -u www-data -w /var/www/html hubzilla_app util/config …`
- Upload का आकार: 20 MB, जो image की `custom-php.ini` में तय है; [Upload limits](site) भी देखें।

version टिकाना, अपनी repositories और database को छोटा रखना [hubzilla-docker README](https://github.com/saiwal/hubzilla-docker#readme) (अंग्रेज़ी) में बताया गया है।
