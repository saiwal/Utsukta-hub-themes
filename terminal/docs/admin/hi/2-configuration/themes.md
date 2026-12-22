# Themes

Themes section server के `view/theme` फ़ोल्डर में इंस्टॉल हर थीम की सूची दिखाता है, और तय करता है कि **users उनमें से कौन-सी चुन सकते हैं**।

![इंस्टॉल थीमों की सूची वाला Themes section](../../en/2-configuration/themes/themes.png)

<!-- the_theme_list -->
## थीम सूची

हर थीम एक card है जिसमें उसका नाम, विवरण, version और बैज हैं:

| बैज | अर्थ |
|-------|---------|
| **Default** | साइट की डिफ़ॉल्ट थीम |
| **Mobile** | छोटी स्क्रीन के लिए बनी थीम |
| **Experimental** | उसका लेखक उसे स्थिर नहीं मानता |
| **Incompatible** | इस Hubzilla version के साथ नहीं चलती — चुनी नहीं जा सकती |

दाईं ओर का switch तय करता है कि users यह थीम चुन सकते हैं या नहीं। uninstall किए बिना किसी थीम को users की पसंद से छिपाने के लिए इसे बंद करें।

<!-- theme_settings -->
## थीम सेटिंग्स

जिन थीमों के साइट-स्तर के विकल्प हैं, उन पर **Settings** बटन दिखता है। यह उसके card के अंदर थीम का सेटिंग्स फ़ॉर्म खोलता है; वहीं सहेजें।

<!-- setting_the_default_theme -->
## डिफ़ॉल्ट थीम तय करना

डिफ़ॉल्ट थीम — विज़िटर और थीम न चुनने वाले users के लिए — [Site](site) → **Default theme** में तय होती है।

<!-- installing_new_themes -->
## नई थीम इंस्टॉल करना

थीम का फ़ोल्डर server पर `view/theme/` (या `extend/theme/`) में रखें, फिर यह पेज reload करें। थीम repository के लिए `util/add_theme_repo` इस्तेमाल करें; Utsukta थीमों के लिए [Server पर इंस्टॉल करना](bare-metal) देखें।

<!-- after_upgrading_this_interface -->
## इस इंटरफ़ेस के अपग्रेड के बाद

कुछ सुविधाएँ Hubzilla के server से hooks के ज़रिए जुड़ती हैं, और hooks सिर्फ़ थीम चालू होने पर दर्ज होते हैं। ऐसा अपग्रेड जो नया hook जोड़े, उसके बाद यहाँ **थीम को एक बार बंद करके फिर चालू करें**। मौजूदा hooks: web push नोटिफ़िकेशन, हबों के बीच chat सूचनाएँ (दूसरे हब पर bookmark किए रूम के unread बिंदु), दुकान की subscription समाप्ति, और users के chat पते प्रकाशित करना।

<!-- user_theme_choice -->
## User की थीम पसंद

users अपनी थीम **Settings → Display** में, यहाँ अनुमति दी गई थीमों में से चुनते हैं।
