# Server पर इंस्टॉल करना

यह पेज Hubzilla को सीधे एक Linux server (VPS या आपकी अपनी मशीन) पर इंस्टॉल करता है और उसमें यह इंटरफ़ेस जोड़ता है। पहले से हब चला रहे हैं? सीधे चरण 6, *Utsukta थीमें जोड़ें*, पर जाएँ।

Hubzilla की अपनी `install/INSTALL.txt` (उसी code में जिसे आप clone करेंगे) पूरा संदर्भ है; यह पेज Debian/Ubuntu के commands के साथ उसी पर चलता है।

<!-- what_you_need -->
## क्या चाहिए

- **एक domain या subdomain** जो server की ओर इशारा करता हो। Hubzilla को उसकी जड़ पर ही रहना होगा (`https://hub.example.org`, न कि `https://example.org/hub`), और पता बाद में बदला नहीं जा सकता।
- उसके लिए **एक TLS certificate** (Let's Encrypt ठीक है)। `http://` पर चलाने से federation टूट जाता है।
- **एक web server**: `mod_rewrite` और `AllowOverride All` के साथ Apache, या nginx।
- **PHP 8.4 या नया**, command line समेत, इन extensions के साथ: curl, gd, mysqli (या pgsql), mbstring, xml, zip, intl, gmp और sodium; `exec()` और `proc_open()` की अनुमति होनी चाहिए।
- **एक database**: MySQL ≥ 8.0.22, MariaDB ≥ 10.6 या PostgreSQL ≥ 12।
- **बाहर जाने वाली mail** जिसे PHP का `mail()` इस्तेमाल कर सके (local MTA या msmtp जैसा SMTP relay)। इसके बिना आप admin अकाउंट पंजीकृत नहीं कर सकते।
- **cron** और **git**।
- वैकल्पिक: [Bun](https://bun.sh), [लाइव सेवा](live-sidecar) के लिए।

<!-- 1_install_the_packages -->
## 1. Packages इंस्टॉल करें

```sh
sudo apt install nginx mariadb-server git \
  php8.4-fpm php8.4-cli php8.4-curl php8.4-gd php8.4-mysql php8.4-mbstring \
  php8.4-xml php8.4-zip php8.4-intl php8.4-gmp
```

(sodium PHP 8.4 में ही शामिल है। अगर आपके distribution में पुराना PHP आता है, तो पहले 8.4 वाली repository जोड़ें, जैसे Debian पर `packages.sury.org`।)

<!-- 2_create_the_database -->
## 2. Database बनाएँ

```sh
sudo mariadb
```
```sql
CREATE DATABASE hubzilla CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'hubzilla'@'localhost' IDENTIFIED BY '<एक लंबा random पासवर्ड>';
GRANT ALL ON hubzilla.* TO 'hubzilla'@'localhost';
```

<!-- 3_get_hubzilla_and_its_addons -->
## 3. Hubzilla और उसके addons लाएँ

```sh
sudo git clone https://framagit.org/hubzilla/core.git /var/www/hubzilla
cd /var/www/hubzilla
sudo mkdir -p "store/[data]/smarty3"
sudo chown -R www-data:www-data /var/www/hubzilla
sudo -u www-data util/add_addon_repo https://framagit.org/hubzilla/addons.git addons-official
```

इसके बाद `/var/www/hubzilla` में हर command `www-data` के रूप में चलाएँ (`sudo -u www-data …`), ताकि फ़ाइलों का मालिक एक ही रहे।

<!-- 4_configure_the_web_server -->
## 4. Web server कॉन्फ़िगर करें

साइट `/var/www/hubzilla` को अपने document root के रूप में परोसती है। **nginx** के लिए Hubzilla की `install/sample-nginx.conf` से शुरू करें: उसे `/etc/nginx/sites-available/hubzilla` पर copy करें, `server_name`, certificate के paths और PHP-FPM socket (`unix:/run/php/php8.4-fpm.sock`) भरें, फिर उसे चालू करें:

```sh
sudo ln -s /etc/nginx/sites-available/hubzilla /etc/nginx/sites-enabled/
sudo nginx -t && sudo systemctl reload nginx
```

**Apache** के लिए `AllowOverride All` के साथ एक `<VirtualHost *:443>` को इस फ़ोल्डर पर लगाएँ (Hubzilla अपनी `.htaccess` साथ लाता है) और modules चालू करें: `sudo a2enmod rewrite ssl`।

डिफ़ॉल्ट 2 MB से बड़े uploads चाहिए तो PHP की upload सीमाएँ बढ़ाएँ: `/etc/php/8.4/fpm/php.ini` में `upload_max_filesize` और `post_max_size`, और nginx में `client_max_body_size`। [Upload limits](site) देखें।

<!-- 5_run_the_setup -->
## 5. Setup चलाएँ

`https://<आपका domain>` खोलें। Hubzilla ज़रूरतें जाँचता है, फिर ये पूछता है:

- **Database**: server `127.0.0.1` (`localhost` नहीं), और चरण 2 वाले user, पासवर्ड और नाम।
- **साइट का URL**: आपका `https://` पता।
- **Administrator का email**: वह पता जिससे आप पंजीकरण करेंगे। उससे पंजीकृत पहला अकाउंट admin बनता है।

फिर उसी पते से अपना अकाउंट पंजीकृत करें और मिली हुई mail से उसकी पुष्टि करें।

अब वह चरण जिसके बिना Hubzilla चल ही नहीं सकता: बैकग्राउंड jobs। `www-data` के crontab (`sudo crontab -u www-data -e`) में यह जोड़ें:

```
*/10 * * * * cd /var/www/hubzilla; /usr/bin/php Zotlabs/Daemon/Master.php Cron > /dev/null 2>&1
```

<!-- 6_add_the_utsukta_themes -->
## 6. Utsukta थीमें जोड़ें

यह इंटरफ़ेस Utsukta थीमों की repository में `solidified` थीम के रूप में आता है। हब के फ़ोल्डर से:

```sh
cd /var/www/hubzilla
sudo -u www-data util/add_theme_repo https://github.com/saiwal/Utsukta-hub-themes.git utsukta-themes
```

यह repository को `extend/theme/utsukta-themes/` में clone करता है और हर थीम को `view/theme/` में link करता है। थीम अपनी PHP dependencies साथ लाती है, इसलिए न कुछ build करना है, न `composer install` चलाना है।

<!-- 7_switch_to_this_interface -->
## 7. इस इंटरफ़ेस पर आएँ

**Admin → [Themes](themes)** में `solidified` को अनुमति दें, फिर **Admin → [Site](site)** में उसे **Default theme** चुनें। users अपनी सेटिंग्स में अब भी अनुमति वाली कोई दूसरी थीम चुन सकते हैं। इसके रूपों (`stardate`, `brutalist`, `terminal`, `gazette`) को भी साथ में अनुमति दी जा सकती है; ये सब एक ही API साझा करते हैं।

चाहें तो तुरंत चैट, संदेश और साथ मिलकर एडिट करने के लिए [लाइव सेवा](live-sidecar) लगाएँ।

<!-- updating -->
## अपडेट करना

```sh
cd /var/www/hubzilla
sudo -u www-data util/udall
```

`udall` Hubzilla, हर addon repository और हर थीम repository को अपडेट करता है, और database के अपडेट चलाता है। सिर्फ़ थीमें अपडेट करने के लिए: `sudo -u www-data util/update_theme_repo utsukta-themes`।

ऐसा अपडेट जो server hooks जोड़े, उसके बाद **Admin → [Themes](themes)** में थीम को एक बार बंद करके फिर चालू करें। लाइव सेवा चलाते हैं तो उसे भी restart करें (`sudo systemctl restart hubzilla-live`)।

<!-- if_something_goes_wrong -->
## अगर कुछ गड़बड़ हो

- **"System is currently unavailable"**: database तक पहुँच नहीं हो रही। `.htconfig.php` में विवरण जाँचें, और `localhost` की जगह `127.0.0.1` इस्तेमाल करें।
- **पुष्टि वाली mail नहीं आई**: command line से PHP की mail जाँचें (`php -r 'var_dump(mail("you@example.org","test","test"));'`) और mail server का log देखें।
- **ख़ाली पेज या 500**: वजह web server के error log और PHP-FPM के log में मिलेगी; हब चलने लगे तो [Logs](logs) Hubzilla का अपना log दिखाता है।
- **पोस्ट federate नहीं होतीं, कुछ आता नहीं**: जाँचें कि cron job चल रहा है (Admin → [Queueworker](queueworker) और [Queue](queue) बकाया काम दिखाते हैं)।
