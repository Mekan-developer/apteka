/**
 * Flags drawn for the size of a text line: emblems are simplified. Flag emoji are not used because
 * Windows shows them as two letters.
 *
 * The codes are those of app/Support/ManufacturerCountry.php.
 */
type FlagShape = { d: string; fill: string };

/** Every flag is drawn on a 30×20 canvas. */
const WIDTH = 30;
const HEIGHT = 20;

const WHITE = '#fff';
const BLACK = '#111';
const YELLOW = '#ffce00';

function rect(
    x: number,
    y: number,
    width: number,
    height: number,
    fill: string,
): FlagShape {
    return { d: `M${x} ${y}h${width}v${height}h${-width}z`, fill };
}

function circle(x: number, y: number, r: number, fill: string): FlagShape {
    return {
        d: `M${x - r} ${y}a${r} ${r} 0 1 0 ${2 * r} 0a${r} ${r} 0 1 0 ${-2 * r} 0z`,
        fill,
    };
}

/** A star with the given number of points, the first one looking up. */
function star(
    x: number,
    y: number,
    r: number,
    fill: string,
    points = 5,
    innerRadius = 0.4,
): FlagShape {
    const corners = Array.from({ length: points * 2 }, (_, index) => {
        const angle = (Math.PI * index) / points - Math.PI / 2;
        const distance = index % 2 === 0 ? r : r * innerRadius;

        return `${(x + distance * Math.cos(angle)).toFixed(2)} ${(y + distance * Math.sin(angle)).toFixed(2)}`;
    });

    return { d: `M${corners.join('L')}z`, fill };
}

/** Horizontal stripes from top to bottom; a colour repeated in a row makes a wider stripe. */
function rows(...colors: string[]): FlagShape[] {
    const height = HEIGHT / colors.length;

    return colors.map((fill, index) =>
        rect(0, index * height, WIDTH, height, fill),
    );
}

/** Vertical stripes from left to right. */
function columns(...colors: string[]): FlagShape[] {
    const width = WIDTH / colors.length;

    return colors.map((fill, index) =>
        rect(index * width, 0, width, HEIGHT, fill),
    );
}

/** The cross of the northern flags, shifted to the pole. */
function nordicCross(fill: string, width: number): FlagShape[] {
    return [
        rect(10.5 - width / 2, 0, width, HEIGHT, fill),
        rect(0, 10 - width / 2, WIDTH, width, fill),
    ];
}

export const flags = {
    AE: [...rows('#00732f', WHITE, BLACK), rect(0, 0, 8, 20, '#e0001b')],
    AM: rows('#d90012', '#0033a0', '#f2a800'),
    AT: rows('#c8102e', WHITE, '#c8102e'),
    BA: [
        rect(0, 0, 30, 20, '#002395'),
        { d: 'M9 0H27V20z', fill: '#fecb00' },
        star(8, 3, 1.8, WHITE),
        star(12.5, 8, 1.8, WHITE),
        star(17, 13, 1.8, WHITE),
        star(21.5, 18, 1.8, WHITE),
    ],
    BE: columns(BLACK, '#fdda24', '#ef3340'),
    BG: rows(WHITE, '#00966e', '#d62612'),
    BY: [
        ...rows('#ce1720', '#ce1720', '#007c30'),
        rect(0, 0, 4, 20, WHITE),
        ...[2.5, 7.5, 12.5, 17.5].map((y) => star(2, y, 2.2, '#ce1720', 4)),
    ],
    CH: [
        rect(0, 0, 30, 20, '#da291c'),
        rect(13, 4, 4, 12, WHITE),
        rect(9, 8, 12, 4, WHITE),
    ],
    CN: [
        rect(0, 0, 30, 20, '#ee1c25'),
        star(6, 6, 3.8, '#ffff00'),
        star(12, 2.5, 1.4, '#ffff00'),
        star(14, 5, 1.4, '#ffff00'),
        star(14, 8.5, 1.4, '#ffff00'),
        star(12, 11, 1.4, '#ffff00'),
    ],
    CZ: [...rows(WHITE, '#d7141a'), { d: 'M0 0L15 10L0 20z', fill: '#11457e' }],
    DE: rows(BLACK, '#dd0000', YELLOW),
    DK: [rect(0, 0, 30, 20, '#c8102e'), ...nordicCross(WHITE, 3)],
    EG: [...rows('#ce1126', WHITE, BLACK), star(15, 10, 2.8, '#c09300', 4)],
    ES: rows('#aa151b', '#f1bf00', '#f1bf00', '#aa151b'),
    FI: [rect(0, 0, 30, 20, WHITE), ...nordicCross('#002f6c', 5)],
    FR: columns('#0055a4', WHITE, '#ef4135'),
    GB: [
        rect(0, 0, 30, 20, '#012169'),
        { d: 'M0 0H3.6L30 17.6V20H26.4L0 2.4z', fill: WHITE },
        { d: 'M30 0V2.4L3.6 20H0V17.6L26.4 0z', fill: WHITE },
        { d: 'M0 0H1.4L30 19V20H28.6L0 1z', fill: '#c8102e' },
        { d: 'M30 0V1L1.4 20H0V19L28.6 0z', fill: '#c8102e' },
        rect(11.5, 0, 7, 20, WHITE),
        rect(0, 6.5, 30, 7, WHITE),
        rect(13, 0, 4, 20, '#c8102e'),
        rect(0, 8, 30, 4, '#c8102e'),
    ],
    GE: [
        rect(0, 0, 30, 20, WHITE),
        rect(13, 0, 4, 20, '#e8112d'),
        rect(0, 8, 30, 4, '#e8112d'),
        ...[
            [6.5, 4],
            [23.5, 4],
            [6.5, 16],
            [23.5, 16],
        ].flatMap(([x, y]) => [
            rect(x - 0.7, y - 2, 1.4, 4, '#e8112d'),
            rect(x - 2, y - 0.7, 4, 1.4, '#e8112d'),
        ]),
    ],
    GR: [
        ...rows(
            ...Array.from({ length: 9 }, (_, index) =>
                index % 2 === 0 ? '#0d5eaf' : WHITE,
            ),
        ),
        rect(0, 0, 11, 11.11, '#0d5eaf'),
        rect(4.4, 0, 2.2, 11.11, WHITE),
        rect(0, 4.45, 11, 2.2, WHITE),
    ],
    HR: [
        ...rows('#e0001b', WHITE, '#171796'),
        rect(11.5, 5, 7, 9, WHITE),
        rect(11.5, 5, 2.33, 3, '#e0001b'),
        rect(16.17, 5, 2.33, 3, '#e0001b'),
        rect(13.83, 8, 2.34, 3, '#e0001b'),
        rect(11.5, 11, 2.33, 3, '#e0001b'),
        rect(16.17, 11, 2.33, 3, '#e0001b'),
    ],
    HU: rows('#ce2939', WHITE, '#477050'),
    IE: columns('#169b62', WHITE, '#ff883e'),
    IN: [
        ...rows('#ff9933', WHITE, '#138808'),
        circle(15, 10, 2.8, '#000080'),
        circle(15, 10, 1.9, WHITE),
        circle(15, 10, 0.8, '#000080'),
    ],
    IT: columns('#009246', WHITE, '#ce2b37'),
    JP: [rect(0, 0, 30, 20, WHITE), circle(15, 10, 6, '#bc002d')],
    KR: [
        rect(0, 0, 30, 20, WHITE),
        circle(15, 10, 5, '#0047a0'),
        {
            d: 'M10 10a5 5 0 0 1 10 0a2.5 2.5 0 0 1 -5 0a2.5 2.5 0 0 0 -5 0z',
            fill: '#cd2e3a',
        },
        { d: 'M4.5 6.5L8 2.5L9.8 4.1L6.3 8.1z', fill: BLACK },
        { d: 'M25.5 6.5L22 2.5L20.2 4.1L23.7 8.1z', fill: BLACK },
        { d: 'M4.5 13.5L8 17.5L9.8 15.9L6.3 11.9z', fill: BLACK },
        { d: 'M25.5 13.5L22 17.5L20.2 15.9L23.7 11.9z', fill: BLACK },
    ],
    KZ: [
        rect(0, 0, 30, 20, '#00afca'),
        star(15.5, 9, 5.5, '#fec50c', 16, 0.75),
        { d: 'M8 12.5Q15.5 20 23 12.5Q15.5 16 8 12.5z', fill: '#fec50c' },
    ],
    LT: rows('#fdb913', '#006a44', '#c1272d'),
    LV: rows('#9e3039', '#9e3039', WHITE, '#9e3039', '#9e3039'),
    MK: [
        rect(0, 0, 30, 20, '#d20000'),
        {
            d: 'M0 0H5L15 10zM30 0H25L15 10zM0 20H5L15 10zM30 20H25L15 10zM13 0H17L15 10zM13 20H17L15 10zM0 8V12L15 10zM30 8V12L15 10z',
            fill: '#ffe600',
        },
        circle(15, 10, 4, '#d20000'),
        circle(15, 10, 3.2, '#ffe600'),
    ],
    MY: [
        ...rows(
            ...Array.from({ length: 14 }, (_, index) =>
                index % 2 === 0 ? '#cc0001' : WHITE,
            ),
        ),
        rect(0, 0, 15, 11.43, '#010066'),
        circle(6, 5.7, 3.8, '#ffcc00'),
        circle(7.3, 5.7, 3.3, '#010066'),
        star(10, 5.7, 2.8, '#ffcc00', 14, 0.5),
    ],
    NL: rows('#ae1c28', WHITE, '#21468b'),
    NO: [
        rect(0, 0, 30, 20, '#ba0c2f'),
        ...nordicCross(WHITE, 5),
        ...nordicCross('#00205b', 2.5),
    ],
    PK: [
        rect(0, 0, 30, 20, '#01411c'),
        rect(0, 0, 7.5, 20, WHITE),
        circle(18.5, 10, 5.5, WHITE),
        circle(20, 8.8, 5, '#01411c'),
        star(21.8, 6.8, 2.1, WHITE),
    ],
    PL: rows(WHITE, '#dc143c'),
    PT: [
        rect(0, 0, 30, 20, '#da291c'),
        rect(0, 0, 12, 20, '#046a38'),
        circle(12, 10, 4.5, '#ffe900'),
        circle(12, 10, 2.6, '#da291c'),
        circle(12, 10, 1.4, WHITE),
    ],
    RO: columns('#002b7f', '#fcd116', '#ce1126'),
    RS: [
        ...rows('#c6363c', '#0c4076', WHITE),
        {
            d: 'M7.5 5H14.5V10.5Q14.5 14 11 15.5Q7.5 14 7.5 10.5z',
            fill: '#c6363c',
        },
        rect(10.3, 6.5, 1.4, 7, WHITE),
        rect(8.5, 9, 5, 1.4, WHITE),
    ],
    RU: rows(WHITE, '#0039a6', '#d52b1e'),
    SE: [rect(0, 0, 30, 20, '#006aa7'), ...nordicCross('#fecc00', 4)],
    SI: [
        ...rows(WHITE, '#005da4', '#ed1c24'),
        { d: 'M5 3H12V8.5Q12 11.5 8.5 13Q5 11.5 5 8.5z', fill: '#ed1c24' },
        {
            d: 'M5.6 3H11.4V8.5Q11.4 11 8.5 12.2Q5.6 11 5.6 8.5z',
            fill: '#005da4',
        },
        { d: 'M5.8 9.8L8.5 5.2L11.2 9.8L8.5 12z', fill: WHITE },
    ],
    SK: [
        ...rows(WHITE, '#0b4ea2', '#ee1c25'),
        { d: 'M5 4H14V11Q14 15 9.5 17Q5 15 5 11z', fill: WHITE },
        {
            d: 'M5.7 4.7H13.3V11Q13.3 14.4 9.5 16.2Q5.7 14.4 5.7 11z',
            fill: '#ee1c25',
        },
        rect(8.9, 5.8, 1.2, 8, WHITE),
        rect(7.6, 7, 3.8, 1.1, WHITE),
        rect(7, 9.4, 5, 1.1, WHITE),
    ],
    TH: rows('#a51931', WHITE, '#2d2a4a', '#2d2a4a', WHITE, '#a51931'),
    TM: [
        rect(0, 0, 30, 20, '#00843d'),
        rect(4, 0, 6, 20, '#d22630'),
        ...[2.5, 7.5, 12.5, 17.5].map((y) => star(7, y, 2.2, WHITE, 8, 0.6)),
        circle(16.5, 6, 3.6, WHITE),
        circle(15.6, 5.2, 3.3, '#00843d'),
        star(13.8, 3, 1.1, WHITE),
        star(16, 2.6, 1.1, WHITE),
        star(14.2, 5.6, 1.1, WHITE),
    ],
    TR: [
        rect(0, 0, 30, 20, '#e30a17'),
        circle(11, 10, 5, WHITE),
        circle(12.4, 10, 4, '#e30a17'),
        star(18, 10, 2.6, WHITE),
    ],
    UA: rows('#0057b7', '#ffd700'),
    US: [
        ...rows(
            ...Array.from({ length: 13 }, (_, index) =>
                index % 2 === 0 ? '#b22234' : WHITE,
            ),
        ),
        rect(0, 0, 13, 10.77, '#3c3b6e'),
        ...[2.2, 5.4, 8.6].flatMap((y) =>
            [2.5, 6.5, 10.5].map((x) => star(x, y, 1.2, WHITE)),
        ),
    ],
    UZ: [
        ...rows('#0099b5', WHITE, '#1eb53a'),
        rect(0, 6.3, 30, 0.8, '#ce1126'),
        rect(0, 12.9, 30, 0.8, '#ce1126'),
        circle(5, 3.2, 2.4, WHITE),
        circle(5.9, 3.2, 2.2, '#0099b5'),
        ...[9.5, 12, 14.5].map((x) => star(x, 3.2, 1, WHITE)),
    ],
    VN: [rect(0, 0, 30, 20, '#da251d'), star(15, 10, 6, '#ffff00')],
} satisfies Record<string, FlagShape[]>;

export type CountryCode = keyof typeof flags;
