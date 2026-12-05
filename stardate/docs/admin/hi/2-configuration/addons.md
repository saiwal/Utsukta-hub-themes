# Addons (Plugins)

Addons section server के addon फ़ोल्डर के हर plugin की सूची दिखाता है और आपको उन्हें चालू, बंद और कॉन्फ़िगर करने देता है।

![switches के साथ plugins की सूची वाला Addons section](../../en/2-configuration/addons/addons.png)

<!-- the_addon_list -->
## Addon सूची

ऊपर की गिनती बताती है कि कितने addons मिले। हर addon एक card है जिसमें है:

- उसका **नाम**, और चलते समय **Active** बैज
- छोटा **विवरण**, **version** और **लेखक**
- **Installed** या **Not installed** — Hubzilla ने उसे कभी इंस्टॉल किया है या नहीं
- उसे चालू या बंद करने का **switch**
- **Settings** बटन, उन चालू addons के लिए जिनके साइट-स्तर के विकल्प हैं

<!-- enabling_an_addon -->
## Addon चालू करना

उसका switch चालू करें। ज़रूरत हो तो Hubzilla addon इंस्टॉल करता है और तुरंत चालू कर देता है — उसकी सुविधाएँ सारे users को मिलती हैं। कुछ addons *ऐप* भी हैं जिन्हें फिर हर user को ख़ुद इंस्टॉल करना होता है।

<!-- disabling_an_addon -->
## Addon बंद करना

switch बंद करें। addon चलना बंद कर देता है, पर उसका डेटा और सेटिंग्स बनी रहती हैं; कभी भी फिर चालू करें।

**बंद करें जब:** जाँच रहे हों कि कोई plugin समस्या पैदा करता है या नहीं, या डेटा खोए बिना कोई सुविधा हटानी हो।

> addon का डेटा हटाना addon पर निर्भर है। server से उसका फ़ोल्डर मिटाने से पहले उसका दस्तावेज़ देखें।

<!-- addon_settings -->
## Addon सेटिंग्स

addon के card के अंदर उसका सेटिंग्स फ़ॉर्म खोलने के लिए **Settings** पर क्लिक करें; वहीं सहेजें। एक समय में एक ही addon की सेटिंग्स खुली रहती हैं।

<!-- installing_new_addons -->
## नए addons इंस्टॉल करना

नए addons server पर जोड़े जाते हैं, आमतौर पर Hubzilla की `util/add_addon_repo` और `util/update_addon_repo` scripts से। उसके बाद यह पेज reload करें और नया addon चालू करें।

चालू addons की सूची **Summary** पेज पर भी दिखती है।
