# Connections, डायरेक्टरी और प्राइवेसी समूह

Connections क्षेत्र (`/directory`, या nav में **Directory**) वह जगह है जहाँ आप
संभालते हैं कि आप किससे जुड़े हैं, नए लोग ढूँढते हैं, और अपने connections को
समूहों में बाँटते हैं। इसके सेक्शन बाईं ओर सूचीबद्ध हैं। कुछ तभी दिखते हैं जब उनका
ऐप इंस्टॉल हो (देखें **Settings → Integrations**)।

![सेक्शन टैब वाला Connections क्षेत्र](../../en/2-social/connections/connections.png)

<!-- connections -->
## आपके Connections

हर वह व्यक्ति जिससे आप जुड़े हैं।

- **Search connections…** नाम या पते से किसी को ढूँढता है। **Filters** सूची को **Status** (pending, forum, unreachable…) से छोटा करता है, और **Sort by** उसका क्रम बदलता है।
- **Add connection** (ऊपर का मुख्य बटन; मोबाइल पर फ़्लोटिंग बटन) connection request भेजता है: कोई पता टाइप करके **Connect** पर क्लिक करें। **Import from CSV** एक साथ कई जोड़ता है।
- **Pending** बैज का मतलब कोई request आपका इंतज़ार कर रही है। स्वीकार करने के लिए **Approve** पर क्लिक करें।
- **Unreachable** का मतलब है कि वह contact जिन भी हब पर रहता है, सबने deliveries लेना बंद कर दिया है।
- हर पंक्ति पर **Direct message** निजी बातचीत शुरू करता है। **More actions** में **Edit** (role, निकटता और अनुमतियाँ), **Details**, **Start chatroom** और **Remove** हैं।
- **Details** दिखाता है कि आप कब जुड़े, आपकी **Closeness**, contact का **Role**, **Network** और **Address**, और वे आपसे क्या **Accept** करते हैं।

![अवतार, नाम और एक्शन बटनों वाली Connections सूची](../../en/2-social/connections/connections.png)

<!-- contact-roles -->
## Contact Roles

Role अनुमतियों का एक नाम वाला सेट है, जैसे "Friend" या "Colleague"। हर
connection का एक role होता है, और उसकी अनुमतियाँ तय करती हैं कि वह connection
क्या कर सकता है।

- **New role** एक नया बनाता है। **Edit permissions** तय करता है कि यह क्या अनुमति देता है।
- **Automatically assign to new contacts** किसी role को हर नए connection का **Default** बनाता है।
- **View members** दिखाता है कि यह role किसके पास है। किसी को दूसरे role में ले जाने के लिए उनके बगल में दूसरा role चुनें।
- **Assign to group…** किसी प्राइवेसी समूह में सबको यह role देता है।
- **Rename** और **Delete role** ख़ुद role को संभालते हैं।

![Contact roles व्यू](../../en/2-social/connections/roles.png)

<!-- privacy-groups -->
## प्राइवेसी समूह

प्राइवेसी समूह आपके connections की नाम वाली सूचियाँ हैं। जब आप किसी समूह को
पोस्ट भेजते हैं, तो सिर्फ़ उसके सदस्य उसे देख सकते हैं।

1. **New group** पर क्लिक करें और उसे नाम दें।
2. समूह खोलें और उसमें connections जोड़ें।

**Members visible** सदस्यों को देखने देता है कि समूह में और कौन है। हर समूह के
मेन्यू में **Set as default ACL** है, जो उसे वह audience बनाता है जिससे नई पोस्ट
शुरू होती हैं, साथ में **Edit** और **Delete group**।

किसी समूह को पोस्ट करने के लिए कम्पोज़र का प्राइवेसी पिकर खोलें, **Custom** चुनें, और
एक या ज़्यादा समूह चुनें।

![प्राइवेसी समूहों की सूची](../../en/2-social/connections/groups.png)

![सदस्य सूची वाला प्राइवेसी समूह का विवरण](../../en/2-social/connections/group-detail.png)

<!-- guest-access -->
## मेहमान access

मेहमान (guests) से आप उन लोगों के साथ चीज़ें साझा कर सकते हैं जिनका Hubzilla अकाउंट नहीं है।

1. **New guest** पर क्लिक करें। हर मेहमान को एक **Login name**, **Login password** और **Role** मिलता है (वह क्या कर सकता है, connection के role की तरह)। आप यह भी तय कर सकते हैं कि यह कब **Expires** हो।
2. मेहमान को किसी पोस्ट के audience में जोड़ें, किसी भी दूसरे contact की तरह।
3. उन्हें उस पोस्ट के Share या ताले वाले मेन्यू से मेहमान लिंक भेजें, या login name और पासवर्ड दें।

**Generate a new password** पुराने को बंद कर देता है। किसी मेहमान को हटाने से उसे
इस्तेमाल करने वाला हर लिंक बंद हो जाता है।

<!-- sources -->
## चैनल स्रोत (Sources)

एक स्रोत किसी दूसरे चैनल की पोस्ट इस चैनल में कॉपी करता है और आपके चैनल की
सेटिंग्स के हिसाब से उन्हें साझा करता है। यह उस फ़ोरम के लिए काम का है जो कई
चैनलों की पोस्ट इकट्ठा करता है।

- **New Source**: कोई connection चुनें, या **All connections**।
- **Only import content with these words**: हर पंक्ति में एक शब्द। सब कुछ import करने के लिए खाली छोड़ें।
- **Add the following categories…**: हर import की गई पोस्ट पर tag लगाता है।
- **Resend posts with this channel as author**: कॉपी को आपके नाम से पोस्ट करता है। कॉपीराइट लागू हो सकता है।

connection को आपको **republish** अनुमति देनी होगी, नहीं तो कुछ import नहीं होता।
**Review connection** उनकी सेटिंग्स खोलता है ताकि आप जाँच सकें।

<!-- people -->
## लोग और समूह

डायरेक्टरी। इस हब (**🏠 Local**) या पूरे नेटवर्क (**🌐 Global**) के चैनल खोजें
और देखें।

- **Forums only** सिर्फ़ समूह और फ़ोरम चैनल दिखाता है।
- **Safe mode** वयस्क सामग्री वाले चैनल छिपाता है।
- **Sort by** नए, पुराने या नाम से। **Keywords** रुचि से छाँटते हैं।
- **Map** और **Grid** व्यू बदलते हैं।
- **Connect** बटन वाली छोटी प्रोफ़ाइल देखने के लिए किसी card पर क्लिक करें।

![प्रोफ़ाइल cards वाला डायरेक्टरी ग्रिड](../../en/2-social/connections/directory.png)

![Connect बटन वाली डायरेक्टरी प्रविष्टि की विंडो](../../en/2-social/connections/directory-entry.png)

<!-- suggest -->
## सुझाव

वे चैनल जिनसे आप जुड़ना चाह सकते हैं, आपके मौजूदा connections के आधार पर चुने
गए। प्रोफ़ाइल देखने और जुड़ने के लिए किसी card पर क्लिक करें।

<!-- invite -->
## निमंत्रण

जो इस हब से जुड़ना चाहता है, उसे ईमेल से निमंत्रण कोड भेजें।

1. **Recipients** में ईमेल पते डालें, हर पंक्ति में एक। **Check addresses** पहले उन्हें जाँचता है।
2. कोई **Invite template** चुनें, **Subject** और **Your message** एडिट करें, और **Preview** देखें।
3. चुनें कि निमंत्रण कब ख़त्म हो, फिर **Send invitations** पर क्लिक करें।

काउंटर दिखाते हैं कि आपने, और पूरे हब ने, कितने निमंत्रण इस्तेमाल किए।

<!-- hubs -->
## सार्वजनिक हब

हब (सर्वर) जो Hubzilla चलाते हैं। वे सब आपस में जुड़े हैं, इसलिए किसी एक से
जुड़कर आप पूरे नेटवर्क का हिस्सा बन जाते हैं।

नाम या जगह से खोजें, और access (**Free**, **Tiered**, **Paid**) और रजिस्ट्रेशन
(**Open**, **Approval**, **Closed**) से छाँटें। **Map** और **Grid** व्यू बदलते
हैं। विवरण के लिए किसी हब पर क्लिक करें।

![सर्वर पतों वाली हब सूची](../../en/2-social/connections/hubs.png)

<!-- sending_a_connection_request -->
## connection request भेजना

किसी के चैनल पेज पर जाकर **Connect** पर क्लिक करें, या Connections पेज पर
**Connect** इस्तेमाल करें। उनके स्वीकार करने के बाद आप अपनी स्ट्रीम में एक-दूसरे
की पोस्ट देखेंगे।

<!-- managing_affinity -->
## निकटता (Affinity) संभालना

हर connection का 0 से 100 तक का **closeness** (affinity) स्कोर होता है। ज़्यादा
मतलब ज़्यादा नज़दीक। Network स्ट्रीम का affinity फ़िल्टर सिर्फ़ आपके सबसे क़रीबी
connections की पोस्ट दिखा सकता है। इसे connection पर **Edit** से बदलें।
