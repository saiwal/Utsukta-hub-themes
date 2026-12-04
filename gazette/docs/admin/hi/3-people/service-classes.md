# Service Classes

Service class **संसाधन सीमाओं** का एक नामित सेट है — storage, चैनलों की संख्या, पोस्ट, connections वग़ैरह — जो आप अकाउंट को देते हैं। इनसे स्तर बनाएँ (मुफ़्त स्तर और भुगतान वाले अपग्रेड), या बस व्यस्त हब को उसकी क्षमता में रखें।

![class सूची वाला Service Classes section](../../en/3-people/service-classes/service-classes.png)

<!-- the_class_list -->
## Class सूची

पहली पंक्ति **Unrestricted (no class)** वाले अकाउंट गिनती है — कोई सीमा नहीं। उसके नीचे हर class अपना नाम, डिफ़ॉल्ट हो तो **Default** बैज, कितने अकाउंट उसे इस्तेमाल करते हैं, और उसकी सीमाओं का छोटा सारांश दिखाती है।

<!-- creating_or_editing_a_class -->
## Class बनाना या बदलना

पेज header में **Create Service Class** पर, या किसी class पर **Edit** पर क्लिक करें। उसे **Class name** दें (अक्षर, अंक, underscore और hyphen; 32 अक्षर तक) और जो सीमाएँ चाहें तय करें। `0` का मतलब असीमित।

| सीमा | विवरण |
|-------|-------------|
| **Photo upload limit** / **Attachment upload limit** | फ़ोटो और फ़ाइलों की storage |
| **Total top-level posts** | पोस्ट (कमेंट नहीं) |
| **Total pages** | Webpages |
| **Total channels per account** | अकाउंट कितने चैनल बना सकता है |
| **Total connections** | हर चैनल के connections |
| **Total RSS feeds** | feed connections |
| **Minimum feed-check interval (minutes)** | feeds कितनी बार poll हो सकती हैं |
| **Chatrooms** / **Chatters per room** | chat की सीमाएँ |
| **Guest access tokens** | चैनल कितने guest access लिंक बना सकता है |
| **Price (per month)** | जानकारी के लिए; class चुनते समय class नाम के बगल में दिखता है |

<!-- the_default_class -->
## डिफ़ॉल्ट Class

**Set as default** किसी class को वह बनाता है जो नए अकाउंट को मिलती है, और जिसमें अकाउंट trial ख़त्म होने पर लौटता है (देखें [Accounts](accounts) → **Edit** → **Trial expires**)।

<!-- assigning_a_class -->
## Class देना

[Accounts](accounts) खोलें, किसी अकाउंट पर **Actions → Edit** चुनें और उसकी **Service class** चुनें।

<!-- deleting_a_class -->
## Class हटाना

**Delete** पहले पुष्टि पूछता है। अगर हब मना करे (जैसे अकाउंट अभी भी वह class इस्तेमाल करते हैं), तो कारण class के नीचे दिखता है।
