# Hubzilla *Solidified* - एडमिन मार्गदर्शिका

यह मार्गदर्शिका `/admin` पर Admin panel के बारे में है। यह सिर्फ़ administrator अधिकार वाले अकाउंट को दिखता है।

<!-- contents -->
## विषय-सूची

<!-- installation -->
### इंस्टॉलेशन

- [Docker](docker): hubzilla-docker image से इस इंटरफ़ेस वाला हब
- [Server पर](bare-metal): Linux server पर Hubzilla, फिर Utsukta थीमें; मौजूदा हब में यह इंटरफ़ेस जोड़ने के लिए भी
- [लाइव सेवा](live-sidecar): वैकल्पिक realtime सहायक प्रोग्राम, Docker के साथ और उसके बिना

<!-- monitoring -->
### निगरानी

- [Summary](summary): साइट का सारांश: अकाउंट की गिनती, queue, version, plugins
- [Logs](logs): खोज, level और file फ़िल्टर और logging सेटिंग्स वाला लाइव log viewer
- [Queue](queue): न पहुँचे बाहर जाने वाले संदेश (Inspect Queue)
- [Queueworker](queueworker): बैकग्राउंड job queue और worker सेटिंग्स
- [Database updates](db-updates): database ढाँचे के अपडेट का इतिहास

<!-- configuration -->
### कॉन्फ़िगरेशन

- [Site](site): साइट का नाम, registration, access policy, streams, email, delivery
- [Security](security): block lists, allowlists, embeds, HTTP security headers
- [Features](features): वैकल्पिक चैनल सुविधाओं की डिफ़ॉल्ट चालू/बंद स्थिति
- [Themes](themes): users कौन-सी थीम चुन सकते हैं, और थीम सेटिंग्स
- [Addons](addons): plugins चालू, बंद और कॉन्फ़िगर करें
- [Profile fields](profile-fields): कस्टम प्रोफ़ाइल फ़ील्ड की परिभाषाएँ

<!-- people -->
### लोग

- [Accounts](accounts): पंजीकृत अकाउंट और अनुमोदन की प्रतीक्षा में registrations
- [Service classes](service-classes): संसाधन सीमाएँ जो आप अकाउंट को दे सकते हैं
- [Channels](channels): इस हब के सारे चैनल: censor, code की अनुमति, हटाना

<!-- integrations -->
### Integrations

- [Jellyfin](jellyfin): हर user का Jellyfin player: हब तक क्या पहुँचता है, क्या सहेजता है, CSP और SyncPlay नोट्स

<!-- accessing_the_admin_panel -->
## Admin Panel तक पहुँचना

Admin section सिर्फ़ तभी खुलता है जब आपके अकाउंट पर administrator flag लगा हो। `/admin` पर जाएँ या action menu (बाएँ साइडबार के नीचे) में **Admin** लिंक इस्तेमाल करें।

Admin panel का layout Settings जैसा है — बाईं ओर sections की सूची और दाईं ओर सामग्री। फ़ोन पर पहले section सूची आती है; खोलने के लिए कोई section चुनें।

![section सूची के साथ Admin panel](../en/index/admin.png)

<!-- saving -->
## सहेजना

बहुत फ़ील्ड वाले फ़ॉर्म (Site, Security, Features) में एक **Save** बटन होता है जो पेज के नीचे दाईं ओर तैरता है। फ़ोन पर यह बॉटम बार के page actions में है। छोटे फ़ॉर्म (log settings, worker settings, profile field सूचियाँ) में फ़ील्ड के पास अपना बटन होता है।

<!-- quick_health_check -->
## जल्दी स्वास्थ्य जाँच

1. **Summary** खोलें — **Queued messages** देखें। बड़ी और बढ़ती संख्या का मतलब delivery में दिक़्क़त है।
2. **Logs** खोलें — level फ़िल्टर **Error** पर करें। यहाँ लगातार आती errors पर ध्यान चाहिए।
3. **Accounts** खोलें — pending registrations और blocked या expired अकाउंट देखें।
