# साइट प्रशासन

एडमिन क्षेत्र (`/admin`) सिर्फ़ हब एडमिनिस्ट्रेटर को दिखता है। इसके सेक्शन
बाईं ओर सूचीबद्ध हैं। ज़्यादातर फ़ॉर्म में **Save** बटन होता है। बदलाव हब के
हर व्यक्ति पर असर डालते हैं, इसलिए किसी सेटिंग को बदलने से पहले उसका संकेत
(hint) पढ़ लेना अच्छा है।

![Summary पर खुला एडमिन क्षेत्र](../../../admin/en/index/admin.png)

<!-- summary -->
## Summary

हब का सारांश: अकाउंट की कुल संख्या (**Total**, **Blocked**, **Expired**,
**Expiring soon**), **Channels**, **Pending registrations**, भेजे जाने का
इंतज़ार करते **Queued messages**, Hubzilla का **Version**, और **Active
plugins**। बढ़ती queue या pending registrations का ढेर आमतौर पर ध्यान माँगता है।

<!-- site -->
## Site

पूरे हब की सेटिंग्स, समूहों में:

- **पहचान**: **Site name**, जगह, banner/logo, साइट जानकारी पेज पर दिखने वाला **Admin info** और **Site info** टेक्स्ट, सिस्टम की भाषा और **Default theme**।
- **रजिस्ट्रेशन**: **Registration policy** (खुला, मंज़ूरी से, बंद), रोज़ाना और प्रति-IP सीमाएँ, न्यूनतम आयु, ईमेल सत्यापन, invite codes, और क्या चैनल अपने-आप बने। **Default permission role for new accounts** तय करता है कि नए लोग किस तरह के चैनल से शुरू करें।
- **विज़िटर और होमपेज**: लॉग आउट विज़िटर क्या देखते हैं। इसमें लॉगिन बॉक्स, विज़िटर होमपेज, सार्वजनिक स्ट्रीम (**firehose**) और क्या विज़िटर उसे बिना लॉग इन के खोल सकते हैं, और community/discover पेज आते हैं।
- **डायरेक्टरी**: **Force-publish all profiles to site directory** और इस्तेमाल होने वाला **Directory server**।
- **ईमेल**: सिस्टम ईमेल के भेजने वाले का नाम और पते।
- **Performance और delivery**: network timeout, delivery interval, प्रति process deliveries, poll interval और **Maximum load average** (इससे ऊपर बैकग्राउंड काम रुकते हैं), साथ में इमेज साइज़ की सीमाएँ और import की गई सामग्री कितने समय रखी जाए।
- **नेटवर्क**: SSL सत्यापन, बाहर जाने वाला proxy, और friend-domain या पोस्ट फ़िल्टर।

<!-- accounts -->
## Accounts

हर रजिस्टर्ड अकाउंट, उसके ईमेल, चैनल, बनने की तारीख़, service class और
समाप्ति के साथ।

- **Approve** किसी pending registration को स्वीकार करता है। **Unverified** वाली पंक्तियों ने अभी ईमेल की पुष्टि नहीं की।
- **Block** / **Unblock** उस अकाउंट का लॉगिन रोकता या लौटाता है।
- **Edit** अकाउंट की **Service class** बदलता है, **Trial expires** तारीख़ तय करता है (उस तारीख़ के बाद अकाउंट डिफ़ॉल्ट class पर आ जाता है), या उसका पासवर्ड रीसेट करता है। **Generate** एक मज़बूत पासवर्ड बनाता है।
- **Delete** अकाउंट और उसके सारे चैनल हटा देता है।

<!-- service-classes -->
## Service Classes

Service classes संसाधन सीमाओं के तैयार सेट हैं, जैसे एक अकाउंट के कितने चैनल,
कितना स्टोरेज और कितने connections हो सकते हैं। 0 का मतलब असीमित।

- **Create Service Class**, फिर उसकी सीमाएँ भरें। नाम में अक्षर, अंक, `_` और `-` हो सकते हैं।
- **Set as default** वह class नए अकाउंट को देता है।
- किसी अकाउंट को class **Accounts → Edit** से दें।

<!-- channels -->
## Channels

हब का हर चैनल। **Filter by name or address…** किसी एक को ढूँढता है।

- **Censor** / **Uncensor** इस हब पर किसी चैनल की सामग्री छिपाता या लौटाता है।
- **Allow code** / **Disallow code** किसी चैनल को चलने वाली सामग्री पोस्ट करने देता है, जैसे webpages में PHP या JavaScript। यह सिर्फ़ उन्हें दें जिन पर आपको पूरा भरोसा हो।
- **Delete** चैनल हटा देता है।

<!-- security -->
## Security

- **Block public access**: कुछ भी देखने के लिए विज़िटर को लॉग इन करना होगा।
- **Allowed sites** / **Blocked sites**: फ़ेडरेशन के लिए whitelist या blacklist। अगर allowed सूची में प्रविष्टियाँ हैं, तो सिर्फ़ वही हब जुड़ सकते हैं।
- **Allowed** / **Blocked channels** और **email domains**: कौन जुड़ सकता है, और कौन रजिस्टर कर सकता है।
- **Allowed** / **Blocked embed domains**, **Only allow HTTPS embeds**: किन साइटों का मीडिया पोस्ट में embed हो सकता है।
- **Trusted directory servers**: वे डायरेक्टरी सर्वर जिन पर यह हब भरोसा करता है।
- **Send Content Security Policy header** और **Send Transport Security header (HSTS)**: ब्राउज़र के सुरक्षा headers।
- **Provide cloud root directory** और **Show total disk space in cloud**: साझा `/cloud` root क्या दिखाए।

<!-- features -->
## Features

वैकल्पिक सुविधाएँ जिन्हें चैनल **Settings → Features** में चालू कर सकते हैं।
हर एक का डिफ़ॉल्ट आप बदल सकते हैं, या उसे लॉक (**Locked by admin**) कर सकते
हैं ताकि हर चैनल को एक ही सेटिंग मिले।

<!-- addons -->
## Addons

हब की addon डायरेक्टरी के plugins। बैज दिखाते हैं कि हर एक **Installed** और
**Active** है या नहीं। किसी addon को इंस्टॉल करने या हटाने, और उसकी
**Settings** (अगर हों) खोलने के लिए उस पर क्लिक करें।

<!-- themes -->
## Themes

हब की theme डायरेक्टरी की थीम। बैज **Default**, **Mobile** के लिए बनी,
**Experimental** वाली, और इस Hubzilla वर्ज़न के साथ **Incompatible** थीम को
चिह्नित करते हैं। कुछ थीम की अपनी **Settings** होती हैं।

<!-- inspect-queue -->
## Inspect Queue

बाहर जाने वाले वे संदेश जो अभी पहुँचाए नहीं गए, गंतव्य हब के हिसाब से समूहों
में। कुछ होना सामान्य है। किसी एक हब का बड़ा या बढ़ता ढेर बताता है कि वह बंद है
या deliveries ठुकरा रहा है।

हर हब के लिए आप **Retry delivery to this hub**, **Empty queue for this
hub** (उसके संदेश फेंक दें), या कोशिश बंद करने के लिए **Mark hub permanently
offline** कर सकते हैं। **Expert mode** हर संदेश दिखाता है। **Refresh** सूची
फिर लोड करता है।

<!-- queueworker -->
## Queueworker

बैकग्राउंड workers जो पोस्ट पहुँचाते हैं और तय काम चलाते हैं।

- **Queue items**: क्या इंतज़ार में है, command के हिसाब से बँटा हुआ।
- **Max worker threads**: एक साथ कितने workers चल सकते हैं। ज़्यादा मतलब तेज़ delivery, पर ज़्यादा व्यस्त सर्वर।
- **Pause before next task**: कामों के बीच का अंतराल। **Auto-adjust pause** इसे अपने-आप ठीक करता है।
- **Assume workers dead after**: कितनी देर बाद अटके worker का काम किसी दूसरे को सौंपा जाए।

<!-- profile-fields -->
## Profile Fields

प्रोफ़ाइल एडिट फ़ॉर्म पर कौन से फ़ील्ड दिखें। फ़ील्ड को **All available
fields** से **Basic Profile Fields** (हमेशा दिखते हैं) या **Advanced Profile
Fields** (पूरे फ़ॉर्म पर दिखते हैं) में ले जाएँ।

**Custom Fields** आपका अपना फ़ील्ड जोड़ता है, एक **Field nickname** (छोटे
अक्षरों में, जैसे `my_custom_field`), दिखने वाले **Field Name**, **Help text**
और **Input type** के साथ। विकल्पों वाले फ़ील्ड को उसके **Choices** भी चाहिए।

<!-- dbsync -->
## DB Updates

डेटाबेस ढाँचे के updates का इतिहास, हर एक के नतीजे के साथ। Hubzilla upgrade
करने के बाद यहाँ जाँचें कि हर update सफल रहा।

<!-- logs -->
## Logs

हब के log का लाइव दृश्य, सबसे नया पहले।

- **Pause** / **Resume** लाइव दृश्य रोकता है ताकि आप पढ़ सकें। एक काउंटर दिखाता है कि इस बीच कितनी प्रविष्टियाँ आईं।
- **Search messages…**, level और file फ़िल्टर, या किसी request या function के नाम पर क्लिक करें ताकि सिर्फ़ उसकी प्रविष्टियाँ दिखें। **Clear filters** उन्हें रीसेट करता है।
- किसी प्रविष्टि को **Copy** करें, या पूरा log **Download** करें।
- **Settings**: **Debugging** चालू या बंद करें, और **Log level** व **Log file** चुनें। debugging बंद हो तो कुछ log नहीं होता। ऊँचे log level फ़ाइल को तेज़ी से बढ़ाते हैं, इसलिए काम पूरा होने पर उन्हें कम कर दें।

<!-- live -->
## Live

एक वैकल्पिक सहायक प्रोग्राम, *लाइव सेवा*, जिससे चैट, सीधे संदेश और सूचनाएँ
हर कुछ सेकंड की जगह तुरंत आती हैं, और wiki पेज व notes साथ मिलकर लाइव एडिट किए जा सकते हैं। इसके बिना हब पहले की तरह ही चलता है।

- ऊपर का कार्ड बताता है कि सेवा **चल रही** है या नहीं, और कितने लोग जुड़े हैं।
- **लाइव सेवा इस्तेमाल करें** इसे सबके लिए चालू करता है। क्लाइंट इसे तभी इस्तेमाल करते हैं जब यह चल रही हो, वरना पहले की तरह जाँचते रहते हैं।
- **लाइव सुविधाएँ** चुनती हैं कि यह किन चीज़ों के लिए इस्तेमाल हो।
- **सेवा चलाना** आपके सर्वर के लिए तैयार सेटअप देता है: एक systemd सेवा और nginx या Apache का नियम। इसके लिए [Bun](https://bun.sh) इंस्टॉल होना चाहिए। सेवा में हब का गुप्त कोड है, इसे निजी रखें; **नया गुप्त कोड** इसे बदल देता है, जिसके बाद सेवा को नए कोड के साथ फिर से चलाना होगा।

Docker इंस्टॉल (solidified-plus) पर यह सेवा पहले से तैयार आती है। इंस्टॉल करना: admin मार्गदर्शिका में [लाइव सेवा](/help/admin/live-sidecar) देखें।
