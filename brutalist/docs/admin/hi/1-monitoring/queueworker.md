# Queueworker

Queueworker section Hubzilla की **बैकग्राउंड job queue** दिखाता है — वह काम (deliveries, नोटिफ़िकेशन, imports, सफ़ाई) जो पेज requests के बाहर चलता है — और उसे चलाने वाले workers की सेटिंग्स।

![गिनती, सेटिंग्स और job सूची वाला Queueworker section](../../en/1-monitoring/queueworker/queueworker.png)

<!-- counts -->
## गिनती

| आँकड़ा | अर्थ |
|------|---------|
| **Queue items** | प्रतीक्षा में या चल रहे jobs |
| **Active workers** | अभी चल रही worker प्रक्रियाएँ |

अगर jobs जमा होते जाएँ और **Active workers** शून्य पर रहे, तो workers शुरू नहीं हो रहे — जाँचें कि Hubzilla का cron job चलता है।

<!-- worker_settings -->
## Worker सेटिंग्स

| सेटिंग | विवरण |
|---------|-------------|
| **Max worker threads** | एक साथ कितने workers चल सकते हैं (कम से कम 4) |
| **Assume workers dead after** | कितने सेकंड बाद चुप worker को मृत मानकर उसका job फिर बाँटा जाए (कम से कम 120) |
| **Pause before next task** | jobs के बीच worker कितने microseconds रुके (कम से कम 100) |
| **Auto-adjust pause** | Hubzilla को रुकना ख़ुद तय करने दें; तब ऊपर वाला फ़ील्ड बंद हो जाता है |

लागू करने के लिए **Save settings** पर क्लिक करें।

> छोटे server पर workers की संख्या कम रखें: हर worker एक PHP प्रक्रिया है, और एक साथ बहुत सारे memory या database connections ख़त्म कर सकते हैं।

<!-- job_list -->
## Job सूची

हर job अपना **ID**, **Command**, **Priority** और **Status** दिखाता है। सूची फिर से लोड करने के लिए पेज header का **Refresh** इस्तेमाल करें।
