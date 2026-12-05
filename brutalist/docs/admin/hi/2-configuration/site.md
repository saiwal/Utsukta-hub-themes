# Site कॉन्फ़िगरेशन

Site section में हब-स्तर की सेटिंग्स हैं, cards में समूहित। एक **Save** बटन (पेज के नीचे दाईं ओर; फ़ोन पर बॉटम बार के page actions में) सब सहेजता है। बदलाव तुरंत लागू होते हैं।

![Site सेटिंग्स फ़ॉर्म](../../en/2-configuration/site/site.png)

<!-- basic -->
## Basic

| फ़ील्ड | विवरण |
|-------|-------------|
| **Site name** | आपके हब का नाम, header, ब्राउज़र टैब और metadata में दिखता है |
| **Site location** | क्षेत्र या देश — सार्वजनिक server सूची में दिखता है |
| **Banner / logo** | login पेज पर दिखने वाली सामग्री। बिना फ़िल्टर HTML/CSS/JS चलता है |
| **Site logo** | ब्राउज़र favicon, इंस्टॉल किए ऐप के आइकन और नेविगेशन में लगने वाली तस्वीर अपलोड करें। चौकोर तस्वीर सबसे अच्छी (बाक़ी बीच से काटी जाती हैं); कम से कम 512×512 px सुझाया |
| **Admin info** | एडमिन की संपर्क जानकारी, site info पेज पर। BBCode चलता है |
| **Site info** | आपके हब का सार्वजनिक विवरण। BBCode चलता है |
| **System language** | डिफ़ॉल्ट भाषा कोड, जैसे `en`, `de` |
| **Default theme** | विज़िटर और थीम न चुनने वाले users की थीम। **Configure** [Themes](themes) खोलता है |
| **Default permission role for new accounts** | नए चैनल किस प्राइवेसी role से शुरू हों: Personal, Public, Community forum या Custom |

<!-- registration -->
## Registration

| फ़ील्ड | विवरण |
|-------|-------------|
| **Registration policy** | **Closed – no new registrations**, **Open with approval** (हर एक को एडमिन [Accounts](accounts) में approve करता है), या **Open** |
| **Registration page text** | registration फ़ॉर्म पर प्रमुखता से दिखता है |
| **Max daily registrations** | प्रति दिन सीमा; `0` = असीमित (डिफ़ॉल्ट 50) |
| **Max registrations from same IP** | `0` = असीमित (डिफ़ॉल्ट 3) |
| **Minimum age** | सालों में न्यूनतम उम्र (डिफ़ॉल्ट 13) |
| **Abandon account after (days)** | इतने दिन लॉग इन न होने पर हब उस अकाउंट के लिए बाहरी साइटें poll करना बंद करता है। `0` = कोई सीमा नहीं |
| **Require email address verification** | लॉग इन से पहले नए users को email की पुष्टि करनी होगी |
| **Allow registration without email** | registration फ़ॉर्म पर email वैकल्पिक हो जाता है |
| **Auto-create channel on registration** | user से कहने की जगह पहला चैनल तुरंत बनाएँ |
| **Require invite code to register** / **Allow (but not require) invite code** | निमंत्रण आधारित registration |

> **नए हब के लिए सुझाव:** जब तक spam नियंत्रण पर भरोसा न हो, "Open with approval" से शुरू करें।

<!-- access -->
## Access

**Which best describes the types of account offered by this hub?** — सार्वजनिक server सूची में दिखता है:

| मान | अर्थ |
|-------|---------|
| **Not a public server** | निजी या बंद हब |
| **Paid access only** | सारे users भुगतान करते हैं |
| **Free access only** | सारे users मुफ़्त |
| **Free + optional paid upgrades** | मुफ़्त स्तर के साथ वैकल्पिक भुगतान वाली सुविधाएँ (देखें [Service classes](service-classes)) |

<!-- visibility_streams -->
## Visibility & streams

| सेटिंग | विवरण |
|---------|-------------|
| **Show login box on homepage** | सार्वजनिक homepage पर login फ़ॉर्म दिखाएँ |
| **Disable discover tab** | network discovery टैब छिपाएँ |
| **Site-only public stream (firehose)** | सार्वजनिक स्ट्रीम सिर्फ़ इस हब की पोस्ट दिखाती है |
| **Allow unauthenticated access to public stream** | बिना लॉग इन वाले विज़िटर सार्वजनिक स्ट्रीम पढ़ सकते हैं |
| **Force-publish all profiles to site directory** | हर चैनल directory में दिखता है, उसकी अपनी सेटिंग जो भी हो |
| **Hide community page** | community पेज छिपाएँ |
| **Visitor homepage** | लॉग आउट विज़िटर क्या देखते हैं, जैसे `pubstream` या `page/sys/home`। ख़ाली = login box |
| **Present homepage in frame** | उस पेज पर redirect करने की जगह उसे यहीं दिखाएँ |
| **Landing page for new registrants** | registration से पहले लोगों को भेजने का पेज। डिफ़ॉल्ट `/register` |
| **Page shown after channel creation** | डिफ़ॉल्ट `profiles` |
| **Allowed friend domains** | comma से अलग, wildcards चलते हैं। ख़ाली = सब को अनुमति |

<!-- public_stream_filters -->
## Public stream filters

**Include only posts matching** और **Exclude posts matching** तय करते हैं कि सार्वजनिक स्ट्रीम में क्या आए। हर पंक्ति में एक नियम: कोई शब्द, `#tag`, `/pattern/`, या `lang=xx`। सब कुछ लेने के लिए दोनों ख़ाली छोड़ें।

<!-- directory -->
## Directory

यह हब कौन-सा directory server इस्तेमाल करता है। अगर हब अपनी directory चलाता है, तो यह card वही बताता है।

<!-- email -->
## Email

हब के भेजे email (registrations, नोटिफ़िकेशन) का **From** पता, भेजने वाले का नाम और **Reply-to** पता।

<!-- behavior -->
## Behavior

| सेटिंग | विवरण |
|---------|-------------|
| **Enable context help** | Hubzilla की built-in context help चालू करें |
| **Enable SSE notifications** | polling की जगह ब्राउज़र को नोटिफ़िकेशन push करें |
| **Allow feeds as connections** | users RSS/Atom feeds से जुड़ सकते हैं |

<!-- upload_limits -->
## Upload limits

**Maximum image size (bytes)** — `0` = कोई सीमा नहीं। हर अकाउंट की storage सीमा [Service classes](service-classes) से तय होती है।

<!-- advanced -->
## Advanced

network और delivery की बारीक़ सेटिंग; ज़्यादातर हब के लिए डिफ़ॉल्ट ठीक हैं:

| सेटिंग | विवरण |
|---------|-------------|
| **Verify SSL certificates** | जब तक वजह न पता हो, चालू रखें |
| **Proxy URL** / **Proxy username** | बाहर जाने वाला HTTP proxy, अगर आपके server को चाहिए |
| **Network timeout (seconds)** | `0` = असीमित (सुझाया नहीं) |
| **Delivery interval (seconds)** | बैकग्राउंड delivery प्रक्रियाओं के बीच का अंतर: shared hosts के लिए 4–5, VPS के लिए 2–3 |
| **Deliveries per process** | डिफ़ॉल्ट 1 |
| **Poll interval (seconds)** | `0` = delivery interval इस्तेमाल करें |
| **Maximum load average** | server load इससे ऊपर हो तो delivery टालें (डिफ़ॉल्ट 50) |
| **Imported content expiry (days)** | दूसरे हब से आई पोस्ट इतने दिन बाद हटाएँ। `0` = कभी नहीं |
| **Preserve active posts (days)** | जिन पोस्ट पर इससे नए कमेंट हैं, उन्हें न हटाएँ |
| **ImageMagick convert path** | जैसे `/usr/bin/convert`, बहुत बड़ी इमेज के thumbnail बनाने के लिए |
