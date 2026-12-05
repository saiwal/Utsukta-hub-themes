# Games (खेल)

Games section (`/games`) Simon Tatham का Portable Puzzle Collection है — 41 logic puzzles जो WebAssembly में compile होकर सीधे browser में चलते हैं। खेलने के लिए account या internet की जरूरत नहीं (page load के बाद)।

<!-- overview -->
## Overview

बाईं तरफ game list से कोई भी title चुनें। **New game** पर क्लिक करने से हर बार नया random puzzle मिलता है। Game state sessions के बीच save नहीं होती।

![Games: बाईं ओर puzzle सूची, Net खेला जा रहा है](../../en/5-extras/games/games.png)

**टिप:** Navigation bar में ? आइकन से help mode चालू करें, फिर game area पर क्लिक करें — उस puzzle का विवरण मिलेगा।

<!-- controls -->
## Controls

सभी games में एक जैसा interface है:

- **Game menu** — ऊपर की bar: New, Restart, Undo, Redo, Solve, Type, और game-specific menus
- **Resize handle** — puzzle के bottom-right कोने पर triangle को drag करके आकार बदलें
- **Undo / Redo** — moves आगे-पीछे करें
- **Solve** — solution दिखाता है (अधिकतर games में)
- **Enter game ID / Random seed** — specific puzzle दोबारा खेलें
- **Save / Load** — puzzle file download/upload करें
- **Preferences** — game-specific settings
- **Permalink** — puzzle bookmark/share करने के लिए link

अधिकतर games में keyboard shortcuts काम करते हैं (arrow keys, Enter, Escape)।

<!-- blackbox -->
## Blackbox

एक black box में छिपी balls को rays shoot करके ढूंढें। Rays या तो बाहर निकलती हैं, absorb होती हैं, या reflect हो जाती हैं। Entry/exit points से balls की position का अनुमान लगाएं।

<!-- bridges -->
## Bridges

Islands को bridges से जोड़ें। हर island पर उतनी ही bridges होनी चाहिए जितना उसका number है। Bridges cross नहीं हो सकतीं, और सभी islands एक connected group बनाएं।

<!-- cube -->
## Cube

Net-covered cube को grid पर roll करें। Rolling से grid squares paint होते हैं — हर square को सही colour से paint करें।

<!-- dominosa -->
## Dominosa

Number-filled grid पर dominoes रखें — हर possible domino exactly एक बार आना चाहिए।

<!-- fifteen -->
## Fifteen

Classic sliding-tile puzzle। Tiles 1–15 को order में arrange करें, blank नीचे-दाईं तरफ।

<!-- filling -->
## Filling

हर cell में positive integer भरें। Same number की हर connected region का area उसी number के बराबर होना चाहिए।

<!-- flip -->
## Flip

Two-sided tiles की grid में सभी tiles को face-up करें। एक tile click करने से वह और उसके neighbours flip होते हैं।

<!-- flood -->
## Flood

Top-left corner से शुरू करके, move limit में पूरी grid को एक colour से भरें।

<!-- galaxies -->
## Galaxies

Grid को regions में बांटें — हर galaxy dot के लिए एक region। हर region अपने dot के around 180° rotationally symmetric होना चाहिए।

<!-- group -->
## Group

Grid में mathematical group बनाएं — हर row और column में हर symbol exactly एक बार आए, और group axioms पूरे हों।

<!-- guess -->
## Guess

Mastermind-style puzzle। Hidden colour sequence guess करें। हर guess पर बताया जाता है कितने सही जगह हैं और कितने गलत जगह।

<!-- inertia -->
## Inertia

Ball को slide करके सभी gems collect करें। Ball दीवार से टकराने तक straight line में चलती है। Mines से बचें।

<!-- keen -->
## Keen

Grid में digits 1 से N भरें (Sudoku की तरह)। Cages में दिए operator (+, −, ×, ÷) और target number को satisfy करें।

<!-- lightup -->
## Lightup

Empty cells में light bulbs रखें। हर blank cell illuminate हो। कोई भी दो bulbs एक-दूसरे को illuminate न करें।

<!-- loopy -->
## Loopy

Grid dots से होते हुए single closed loop बनाएं। Numbered squares बताते हैं उनकी कितनी sides loop का हिस्सा हैं।

<!-- magnets -->
## Magnets

Magnetic dominoes grid में fit करें। Positive/negative poles की row और column counts match करें। Same polarity adjacent न हो।

<!-- map -->
## Map

Map को colour करें — adjacent regions का colour अलग-अलग हो (maximum 4 colours)।

<!-- mines -->
## Mines

Classic Minesweeper। Numbers से mines का अनुमान लगाएं, सभी safe squares uncover करें।

<!-- mosaic -->
## Mosaic

Minesweeper variant — हर numbered cell अपने 3×3 neighbourhood में filled cells की count बताता है।

<!-- net -->
## Net

Tiles rotate करके सभी terminals को central hub से connect करें।

<!-- netslide -->
## Netslide

Net की तरह, लेकिन tiles rotate की जगह rows/columns slide होती हैं।

<!-- palisade -->
## Palisade

Grid को equal-size connected regions में बांटें। Numbered cells बताते हैं उनकी कितनी edges fences हैं।

<!-- pattern -->
## Pattern

Nonogram/Picross। Row और column clues से cells fill करके picture बनाएं।

<!-- pearl -->
## Pearl

Single closed loop बनाएं। Black circles पर loop मुड़े, white circles पर सीधा जाए।

<!-- pegs -->
## Pegs

Peg solitaire। एक peg दूसरे के ऊपर कूदकर उसे हटाए। Goal: एक peg बचे।

<!-- range -->
## Range

Cells में black squares रखें। हर white cell उतने white cells "देख" सके जितना उसका number है।

<!-- rect -->
## Rect

Grid को rectangles में बांटें। हर rectangle का area उसमें दिए number के बराबर हो।

<!-- samegame -->
## Samegame

Same colour के touching balls के groups click करके हटाएं। ज्यादा balls एक साथ = ज्यादा points।

<!-- signpost -->
## Signpost

Grid में 1 से N तक numbers भरें। हर cell का arrow बताता है next number किस direction में है।

<!-- singles -->
## Singles

कुछ cells black करें। White cells में कोई digit row/column में दो बार न आए। Black cells adjacent न हों।

<!-- sixteen -->
## Sixteen

4×4 grid में पूरी rows/columns slide होती हैं (wrap-around)। Tiles को order में लाएं।

<!-- slant -->
## Slant

हर cell में diagonal line (/ या \\) बनाएं। कोई loop न बने, और intersections पर count सही हो।

<!-- solo -->
## Solo

Classic Sudoku। हर row, column, और box में हर digit exactly एक बार।

<!-- tents -->
## Tents

Trees के पास tents रखें। हर tree का exactly एक adjacent tent हो। Tents आपस में adjacent न हों।

<!-- towers -->
## Towers

Grid में building heights भरें। Edges से दिखने वाली buildings की count match करें।

<!-- tracks -->
## Tracks

Entry से exit तक train track बनाएं। Row और column segments की count match करें।

<!-- twiddle -->
## Twiddle

2×2 groups को rotate करके सभी tiles को order में लाएं।

<!-- undead -->
## Undead

Grid में ghosts, vampires, zombies रखें। Mirrors में visibility rules और row/column counts match करें।

<!-- unequal -->
## Unequal

Sudoku + inequality signs। Adjacent cells के बीच < > signs satisfy करें।

<!-- unruly -->
## Unruly

Binary grid (0s और 1s) भरें। हर row/column में equal count। कोई तीन consecutive same value न हों।

<!-- untangle -->
## Untangle

Graph के nodes drag करें ताकि कोई edges cross न करें।
