# Message Queue

**Inspect Queue** section **न पहुँचे बाहर जाने वाले संदेश** दिखाता है — federation गतिविधि जो आपके हब ने भेजने की कोशिश की पर अभी remote servers तक नहीं पहुँची।

![कुल गिनती और संदेश तालिका वाला Queue section](../../en/1-monitoring/queue/queue.png)

<!-- what_the_queue_is -->
## Queue क्या है

जब आपका हब सामग्री पोस्ट करता है या किसी remote चैनल को follow/unfollow करता है, Hubzilla remote servers को federation संदेश भेजता है। अगर कोई remote server अस्थायी रूप से बंद या पहुँच से बाहर हो, तो संदेश queue में रखा जाता है और बाद में फिर भेजा जाता है।

**स्वस्थ queue** छोटी और घटती हुई होती है। संदेश जल्दी आते-जाते हैं।
**अस्वस्थ queue** लगातार बढ़ती है या कभी ख़ाली नहीं होती।

<!-- queue_table -->
## Queue तालिका

तालिका के ऊपर की पंक्ति न पहुँचे संदेशों की कुल संख्या दिखाती है (और सब न दिखें तो कितने दिख रहे हैं)।

| कॉलम | विवरण |
|--------|-------------|
| **Destination** | remote server का URL जिसके लिए संदेश है (पूरे URL के लिए hover करें) |
| **Updated** | आख़िरी बार भेजने की कोशिश कब हुई |
| **Priority** | संदेश की प्राथमिकता |

<!-- interpreting_the_queue -->
## Queue को समझना

**ख़ाली queue** → "Queue is empty."। सारे संदेश पहुँच गए। federation स्वस्थ है।

**छोटी queue (< ~20)** → सामान्य। कुछ संदेश हमेशा रास्ते में होते हैं।

**बड़ी या बढ़ती queue** → समस्या। आम कारण:
- कोई ख़ास remote server बंद है — देखें कि ज़्यादातर प्रविष्टियों का destination एक ही है या नहीं
- बैकग्राउंड workers नहीं चल रहे — देखें [Queueworker](queueworker)
- network / firewall की दिक़्क़त जो आपके server से बाहर के connections रोकती है

<!-- expert_mode -->
## Expert Mode

हर पंक्ति में तीन बटन जोड़ने के लिए **Expert mode** पर tick लगाएँ, जो उस destination के सारे संदेशों पर काम करते हैं:

| बटन | क्रिया |
|--------|--------|
| ↻ | **Retry delivery to this hub** — अभी फिर भेजें |
| 🗑 | **Empty queue for this hub** — उसके queue किए संदेश हटाएँ |
| ✕ | **Mark hub permanently offline** — हब को स्थायी रूप से offline मानें और उसके संदेश हटाएँ (पुष्टि पूछता है) |

आख़िरी दो सिर्फ़ उन servers के लिए इस्तेमाल करें जिनके बारे में आप निश्चित हैं कि वे बंद हो चुके; हटाए संदेश फिर नहीं भेजे जाते।

<!-- refresh -->
## Refresh

पेज खोलने पर सूची लोड होती है। फिर से लोड करने के लिए पेज header का **Refresh** इस्तेमाल करें।

<!-- queue_worker_health -->
## Queue Worker का स्वास्थ्य

queue को Hubzilla के बैकग्राउंड workers चलाते हैं, जो उसके cron job से शुरू होते हैं। अगर cron नहीं चल रहा, तो संदेश अनिश्चित काल तक जमा होते रहते हैं।

**जाँचने के लिए:**
- अपने server के cron कॉन्फ़िगरेशन (`crontab -l` या `/etc/cron.d/`) में Hubzilla की प्रविष्टि देखें (आमतौर पर हर कुछ मिनट)
- [Queueworker](queueworker) section खोलें और **Active workers** देखें
