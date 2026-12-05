# Summary

Summary section आपके Hubzilla इंस्टॉलेशन के स्वास्थ्य और आकार की झलक देता है। `/admin` इसी पेज पर खुलता है।

![stat grids और version जानकारी वाला Summary section](../../en/1-monitoring/summary/summary.png)

<!-- accounts -->
## Accounts

| आँकड़ा | अर्थ |
|------|---------|
| **Total** | सारे पंजीकृत अकाउंट |
| **Blocked** | block किए गए अकाउंट |
| **Expired** | जिन अकाउंट की expiry तारीख़ बीत चुकी है |
| **Expiring soon** | जिन अकाउंट की expiry तारीख़ अभी आगे है |

expiry तारीख़ हर अकाउंट पर अलग तय होती है (देखें [Accounts](accounts) → **Edit** → **Trial expires**)। जिस अकाउंट की कोई तारीख़ नहीं, वह कभी expired या expiring नहीं गिना जाता।

**क़दम:** अगर blocked या expired संख्या अनपेक्षित रूप से ज़्यादा है, तो **Accounts** section देखें।

<!-- key_counts -->
## मुख्य गिनतियाँ

| आँकड़ा | अर्थ |
|------|---------|
| **Channels** | इस हब के कुल चैनल |
| **Pending registrations** | अनुमोदन की प्रतीक्षा में registrations (इन्हें **Accounts** में approve या deny करें) |
| **Queued messages** | पहुँचाए जाने की प्रतीक्षा में बाहर जाने वाले संदेश — शून्य न हो तो उभारा जाता है |

> ज़्यादा गतिविधि के दौरान **Queued messages** का शून्य न होना सामान्य है। लगातार बड़ी queue (सैकड़ों या हज़ारों, घटती नहीं) का मतलब है federation delivery टूटी है। delivery errors के लिए **Logs** देखें, और workers चल रहे हैं या नहीं यह **Queueworker** section में देखें।

<!-- version -->
## Version

इंस्टॉल किया Hubzilla version। आपका इंस्टॉलेशन नया है या नहीं, यह जानने के लिए इसे आधिकारिक release notes से मिलाएँ।

<!-- active_plugins -->
## Active Plugins

हर चालू plugin एक छोटे बैज के रूप में, heading में गिनती के साथ। यह जल्दी की सूची है — plugins को **Addons** में चालू, बंद और कॉन्फ़िगर करें।
