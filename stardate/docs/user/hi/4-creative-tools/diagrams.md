# डायग्राम

आप flowchart, sequence diagram, चार्ट और बहुत कुछ टेक्स्ट के रूप में लिखकर बना सकते हैं। पेज दिखाते समय Solidified उस टेक्स्ट को तस्वीर में बदलने के लिए [Mermaid](https://mermaid.js.org/) इस्तेमाल करता है।

![एक note में बना flowchart](../../en/4-creative-tools/diagrams/rendered.png)

<!-- where_diagrams_work -->
## डायग्राम कहाँ काम करते हैं

- **Wiki** पेज (Markdown और BBCode wikis)
- **Articles**
- **Cards**
- **Webpages**
- **Notepad**

पोस्ट में code block के रूप में टाइप किया डायग्राम Network स्ट्रीम या चैनल की पोस्ट में **नहीं** बनता — वहाँ वह code के रूप में दिखता है। इसकी जगह डायग्राम बटन इस्तेमाल करें (नीचे)।

<!-- the_diagram_button -->
## डायग्राम बटन

इसे **Settings → Features** में, **Editor → Diagrams** के नीचे चालू करें (यह डिफ़ॉल्ट रूप से बंद है; **LaTeX equations** इसके बगल में है)। फिर एडिटर टूलबार में एक डायग्राम बटन आता है जो एक विंडो खोलता है जहाँ आप डायग्राम टाइप करते हैं और लाइव पूर्वावलोकन देखते हैं।

![लाइव पूर्वावलोकन वाली Insert diagram विंडो](../../en/4-creative-tools/diagrams/dialog.png)

- **पोस्ट, कमेंट और direct messages:** डायग्राम तस्वीर में बदलकर अपलोड होता है, LaTeX equation की तरह। हर कोई तस्वीर देखता है, दूसरे हब और Mastodon पर भी। डायग्राम का टेक्स्ट नीचे एक सिमटे **Diagram source** हिस्से में जाता है, ताकि आप या कोई और उसे कॉपी करके, बदलकर फिर डाल सके।
- **Wiki, articles, cards, webpages और notepad:** बटन डायग्राम को टेक्स्ट के रूप में डालता है, जो हर बार पेज दिखने पर बनता है। आप बाद में उसे सीधे एडिट कर सकते हैं।

सेटिंग सिर्फ़ बटन को नियंत्रित करती है। दूसरे लोगों के लिखे डायग्राम हमेशा दिखते हैं, चाहे यह चालू हो या नहीं।

<!-- writing_a_diagram -->
## डायग्राम लिखना

डायग्राम को `mermaid` से चिह्नित code block के अंदर रखें।

**Markdown:**

````
```mermaid
flowchart LR
    A[Start] --> B{OK?}
    B -->|yes| C[Done]
    B -->|no| A
```
````

**BBCode:**

```
[code=mermaid]
flowchart LR
    A[Start] --> B{OK?}
    B -->|yes| C[Done]
    B -->|no| A
[/code]
```

ब्लॉक की पहली पंक्ति बताती है कि डायग्राम किस प्रकार का है।

<!-- diagram_types -->
## डायग्राम के प्रकार

| प्रकार | पहली पंक्ति | किसके लिए अच्छा |
|---|---|---|
| Flowchart | `flowchart LR` (या `graph TD`) | प्रक्रियाएँ, फ़ैसले |
| Sequence diagram | `sequenceDiagram` | कौन किसे क्या भेजता है, क्रम से |
| Class diagram | `classDiagram` | डेटा ढाँचे और उनके आपसी संबंध |
| State diagram | `stateDiagram-v2` | चीज़ें जो एक स्थिति से दूसरी में जाती हैं |
| Gantt chart | `gantt` | प्रोजेक्ट की समय-सारणी |
| Pie chart | `pie` | किसी पूरे के हिस्से |
| User journey | `journey` | किसी व्यक्ति के क़दम, अंकों के साथ |
| Git graph | `gitGraph` | Branches और merges |

<!-- sequence_diagram -->
### Sequence diagram

````
```mermaid
sequenceDiagram
    Alice->>Bob: Hello
    Bob-->>Alice: Hi!
```
````

<!-- class_diagram -->
### Class diagram

````
```mermaid
classDiagram
    Animal <|-- Dog
    Animal : +String name
    Dog : +bark()
```
````

<!-- state_diagram -->
### State diagram

````
```mermaid
stateDiagram-v2
    [*] --> Draft
    Draft --> Published
    Published --> [*]
```
````

<!-- gantt_chart -->
### Gantt chart

````
```mermaid
gantt
    title Release
    dateFormat YYYY-MM-DD
    section Dev
    Build :a1, 2026-10-01, 10d
    Test  :after a1, 5d
```
````

<!-- pie_chart -->
### Pie chart

````
```mermaid
pie title Pets
    "Dogs" : 386
    "Cats" : 85
```
````

<!-- user_journey -->
### User journey

````
```mermaid
journey
    title Posting
    section Write
      Draft post: 5: Me
      Publish: 3: Me
```
````

<!-- git_graph -->
### Git graph

````
```mermaid
gitGraph
    commit
    branch feature
    commit
    checkout main
    merge feature
```
````

हर प्रकार का पूरा syntax [Mermaid के दस्तावेज़](https://mermaid.js.org/intro/syntax-reference.html) में है।

<!-- good_to_know -->
## जानने लायक़

- **ग़लती सिर्फ़ उसी डायग्राम को तोड़ती है।** टेक्स्ट में syntax की ग़लती हो, तो वह ब्लॉक Mermaid की error तस्वीर दिखाता है; बाक़ी पेज पर असर नहीं पड़ता। पेज एडिट करके टेक्स्ट ठीक करें।
- **दूसरे हब और ऐप्स टेक्स्ट देखते हैं।** जो आपका पेज क्लासिक Hubzilla में या दूसरे सर्वर पर पढ़ता है, उसे तस्वीर नहीं, डायग्राम का स्रोत code block के रूप में दिखता है।
- **रंग पेज लोड होते समय आपकी थीम के हिसाब से होते हैं।** लाइट और डार्क थीम के बीच बदलें, तो स्क्रीन पर पहले से मौजूद डायग्राम का रंग बदलने के लिए पेज reload करें।
- **पहला डायग्राम थोड़ा समय लेता है।** बनाने वाला code तभी डाउनलोड होता है जब आप पहली बार डायग्राम वाला पेज खोलते हैं, ताकि बिना डायग्राम वाले पेज तेज़ रहें।

टेक्स्ट की जगह हाथ से बने स्केच के लिए [Excalidraw](excalidraw) देखें।
