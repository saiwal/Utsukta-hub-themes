# Accounts

Accounts section आपके हब के हर पंजीकृत अकाउंट की सूची दिखाता है, और अनुमोदन की प्रतीक्षा में registrations भी। इसे अकाउंट approve, block, edit या हटाने के लिए इस्तेमाल करें।

![ऊपर एक pending registration के साथ अकाउंट सूची](../../en/3-people/accounts/accounts.png)

<!-- pending_registrations -->
## Pending Registrations

जब registration policy **Open with approval** हो (देखें [Site](site)), नए आवेदन ऊपर **Pending registrations** में गिनती के साथ दिखते हैं। हर एक email पता, आवेदक का संदेश (अगर लिखा हो), आवेदन का समय, उनका IP पता और एक status बैज दिखाता है (**Unverified** — email की अभी पुष्टि नहीं; **Expired** — आवेदन की अवधि ख़त्म)।

अकाउंट बनाने के लिए **Approve** या अस्वीकार करने के लिए **Deny** पर क्लिक करें।

<!-- the_account_list -->
## अकाउंट सूची

सूची के ऊपर की पंक्ति आपकी स्थिति दिखाती है, जैसे "Showing 1–20 of 347"। हर अकाउंट दिखाता है:

| फ़ील्ड | विवरण |
|--------|-------------|
| **Email** | अकाउंट का email पता, blocked हो तो लाल **Blocked** बैज के साथ |
| **Channels** | इस अकाउंट के चैनल |
| **Created** | अकाउंट कब पंजीकृत हुआ |
| **Last login** | आख़िरी बार कब लॉग इन हुआ |
| **Service class** | उसकी [service class](service-classes), या कोई न हो तो — |
| **Expires** | उसकी expiry तारीख़, अगर हो |

सूची में आगे-पीछे जाने के लिए नीचे **Previous** और **Next** इस्तेमाल करें।

<!-- actions -->
## Actions

हर अकाउंट का एक **Actions** मेन्यू है:

![किसी अकाउंट का Actions मेन्यू](../../en/3-people/accounts/actions.png)

<!-- block_unblock -->
### Block / Unblock

**Block** अकाउंट को तुरंत निलंबित करता है: user लॉग इन नहीं कर सकता। अकाउंट को लाल **Blocked** बैज मिलता है, और मेन्यू आइटम **Unblock** बन जाता है।

**Block करें जब:** कोई user आपकी शर्तें तोड़े पर आप उसे बहाल करने या बाद में उसकी सामग्री देखने का विकल्प रखना चाहें।

<!-- edit -->
### Edit

**Edit** एक पैनल खोलता है जिसमें है:

| फ़ील्ड | विवरण |
|-------|-------------|
| **Service class** | अकाउंट की संसाधन सीमाएँ, या **Unrestricted (no class)** |
| **Trial expires** | एक तारीख़ जिसके बाद अकाउंट डिफ़ॉल्ट class में लौटता है (एक दैनिक server job यह करता है)। **Clear** इसे हटाता है |
| **Reset password** | पुराने के बिना नया पासवर्ड तय करें। **Generate** एक random पासवर्ड बनाकर दिखाता है; मौजूदा पासवर्ड रखने के लिए ख़ाली छोड़ें |

![Edit account पैनल](../../en/3-people/accounts/edit.png)

<!-- delete -->
### Delete

**Delete** पुष्टि पूछता है:

> **Delete this account? This cannot be undone.**

पुष्टि करने पर अकाउंट, उसके सारे चैनल, उनकी पोस्ट और सारा जुड़ा डेटा आपके हब से हट जाता है। दूसरे servers को हटाने की सूचना भेजी जाती है।

**हटाएँ जब:** spam अकाउंट, साफ़ तौर पर नक़ली अकाउंट, या user के अपने अनुरोध पर।

> ⚠ हटाना वापस नहीं होता। निश्चित न हों तो पहले block करें।
