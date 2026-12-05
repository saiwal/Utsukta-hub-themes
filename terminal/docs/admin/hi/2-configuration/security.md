# Security

Security section पहुँच पर रोक, registration और federation फ़िल्टर, embeds और HTTP security headers नियंत्रित करता है।

![Security सेटिंग्स फ़ॉर्म](../../en/2-configuration/security/security.png)

<!-- access -->
## Access

| सेटिंग | विवरण |
|---------|-------------|
| **Block public access** | सारे निजी पेजों के लिए लॉग इन ज़रूरी। अनाम विज़िटर को सार्वजनिक चैनल सामग्री की जगह login दिखता है। निजी या कंपनी हब के लिए काम का |
| **Provide cloud root directory** | चालू होने पर `/cloud` हर उस चैनल की सूची दिखाता है जिसकी सार्वजनिक फ़ाइलें हैं। वह सूची रोकने के लिए बंद करें |
| **Show total disk space in cloud** | users को क्लाउड में उनका कुल disk उपयोग दिखाएँ |

<!-- email_domains -->
## Email डोमेन

email पते के आधार पर तय करें कि कौन register कर सकता है। दोनों comma से अलग सूचियाँ हैं।

| फ़ील्ड | विवरण |
|-------|-------------|
| **Allowed email domains** | **सिर्फ़** ये डोमेन register कर सकते हैं। ख़ाली = सब |
| **Blocked email domains** | ये डोमेन हमेशा मना |

```
Allowed: mycompany.com
Blocked: mailinator.com, trashmail.com
```

<!-- federation -->
## Federation

| फ़ील्ड | विवरण |
|-------|-------------|
| **Allowed sites (federation whitelist)** | हर पंक्ति में एक URL। ख़ाली न हो तो **सिर्फ़** ये साइटें आपके हब से federate कर सकती हैं |
| **Blocked sites (federation blacklist)** | हर पंक्ति में एक URL। ये साइटें आपके हब से federate नहीं कर सकतीं |
| **Allowed channels** / **Blocked channels** | यही, अलग-अलग चैनलों के लिए |

> whitelist लगाने पर blacklist बेकार है — बाक़ी सब पहले ही blocked है। एक या दूसरा इस्तेमाल करें।

<!-- embeds -->
## Embeds

| सेटिंग | विवरण |
|---------|-------------|
| **Only allow HTTPS embeds** | सिर्फ़ `https://` सामग्री embed हो सकती है। mixed-content चेतावनियों से बचाता है |
| **Allowed embed domains** | हर पंक्ति में एक। इनकी सामग्री बिना फ़िल्टर HTML के साथ embed होती है |
| **Blocked embed domains** | हर पंक्ति में एक। कभी embed नहीं होते |

<!-- http_headers_and_directory -->
## HTTP Headers और Directory

| सेटिंग | विवरण |
|---------|-------------|
| **Send Transport Security header (HSTS)** | ब्राउज़रों से कहता है कि हमेशा HTTPS इस्तेमाल करें। **तभी चालू करें जब आपका हब पूरी तरह HTTPS पर हो** — नहीं तो users बाहर हो जाएँगे |
| **Send Content Security Policy header** | कौन-से scripts और resources लोड हों, यह सीमित करता है, XSS का जोखिम घटाता है। कुछ embeds तोड़ सकता है — चालू हब पर लगाने से पहले जाँचें |
| **Trusted directory servers** | हर पंक्ति में एक URL |

<!-- saving -->
## सहेजना

सारे बदलाव लागू करने के लिए **Save** (पेज के नीचे दाईं ओर; फ़ोन पर बॉटम बार के page actions में) पर क्लिक करें।
