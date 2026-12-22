import { addDays, monthName, toDate } from '@/lib/date';

export type PosterFormat = 'story' | 'feed';

export type PosterContent = {
    year: number;
    title: string;
    name: string;
    number: number;
    unit: string;
    lead: string;
    detail: string;
    /** Tanggal yang menyala. */
    lit: Set<string>;
    today: string;
};

const NAVY = '#1b1b8a';
const SPARK = '#ffd012';
const MUTED = '#c6cbf6';
const LEFT = 90;
const RIGHT = 990;

// Story menyisakan ruang atas dan bawah untuk tombol Instagram.
const layouts = {
    story: {
        height: 1920,
        title: 290,
        number: 730,
        size: 380,
        mascot: 290,
        grid: 990,
        row: 50,
        thick: 24,
        footer: 1680,
    },
    feed: {
        height: 1350,
        title: 135,
        number: 460,
        size: 270,
        mascot: 230,
        grid: 670,
        row: 44,
        thick: 21,
        footer: 1270,
    },
};

export const daysInYear = (year: number): number =>
    (toDate(`${year + 1}-01-01`).getTime() -
        toDate(`${year}-01-01`).getTime()) /
    86_400_000;

/** Banyaknya minggu yang utuh berada di dalam satu tahun: 51 atau 52. */
export function wholeWeeks(year: number, weekStartsOn: number): number {
    const first = toDate(`${year}-01-01`).getUTCDay();
    const skipped = (weekStartsOn - first + 7) % 7;

    return Math.floor((daysInYear(year) - skipped) / 7);
}

export function longestRun(dates: Iterable<string>): number {
    const all = new Set(dates);
    let longest = 0;

    for (const date of all) {
        if (all.has(addDays(date, -1))) {
            continue;
        }

        let run = 1;

        while (all.has(addDays(date, run))) {
            run++;
        }

        longest = Math.max(longest, run);
    }

    return longest;
}

function svgImage(svg: SVGElement, size: number): Promise<HTMLImageElement> {
    const copy = svg.cloneNode(true) as SVGElement;
    copy.setAttribute('width', String(size));
    copy.setAttribute('height', String(size * 1.08));

    const image = new Image();
    image.src = `data:image/svg+xml;charset=utf-8,${encodeURIComponent(
        new XMLSerializer().serializeToString(copy),
    )}`;

    return image.decode().then(() => image);
}

export async function drawPoster(
    content: PosterContent,
    format: PosterFormat,
    mascot: SVGElement,
): Promise<Blob> {
    const layout = layouts[format];
    const canvas = document.createElement('canvas');
    canvas.width = 1080;
    canvas.height = layout.height;
    const ctx = canvas.getContext('2d')!;

    const font = (weight: number, size: number) =>
        `${weight} ${size}px Nunito, system-ui, sans-serif`;

    const [flame] = await Promise.all([
        svgImage(mascot, layout.mascot),
        // Tanpa internet font bisa gagal; poster tetap dibuat.
        Promise.allSettled(
            [700, 800, 900].map((weight) =>
                document.fonts.load(font(weight, 40)),
            ),
        ),
    ]);

    /** Huruf mengecil sampai muat, lalu dipotong. */
    const text = (
        value: string,
        x: number,
        y: number,
        weight: number,
        size: number,
        color: string,
        width = RIGHT - LEFT,
    ) => {
        ctx.font = font(weight, size);

        while (ctx.measureText(value).width > width && size > 34) {
            ctx.font = font(weight, --size);
        }

        while (ctx.measureText(value).width > width) {
            value = `${value.replace(/…$/, '').slice(0, -1)}…`;
        }

        ctx.fillStyle = color;
        ctx.fillText(value, x, y);
    };

    ctx.fillStyle = NAVY;
    ctx.fillRect(0, 0, canvas.width, canvas.height);

    text(content.title, LEFT, layout.title, 900, 58, '#fff', 700);
    text(content.name, LEFT, layout.title + 54, 700, 38, MUTED, 700);
    ctx.textAlign = 'right';
    text(String(content.year), RIGHT, layout.title, 900, 58, SPARK);
    ctx.textAlign = 'left';

    text(
        String(content.number),
        LEFT - 12,
        layout.number,
        900,
        layout.size,
        '#fff',
        RIGHT - LEFT - layout.mascot - 30,
    );
    ctx.drawImage(
        flame,
        RIGHT - layout.mascot,
        layout.number - layout.mascot * 1.05,
    );
    text(content.unit, LEFT, layout.number + 86, 800, 54, '#fff');
    text(content.lead, LEFT, layout.number + 148, 800, 44, SPARK);

    const start = LEFT + 100;
    const step = (RIGHT - start) / 31;
    const total = daysInYear(content.year);

    for (let index = 0; index < total; index++) {
        const date = addDays(`${content.year}-01-01`, index);
        const month = Number(date.slice(5, 7));
        const day = Number(date.slice(8));
        const x = start + (day - 1) * step;
        const y = layout.grid + (month - 1) * layout.row;

        if (day === 1) {
            ctx.font = font(700, 30);
            ctx.fillStyle = MUTED;
            ctx.fillText(monthName(month, 'short'), LEFT, y + 11);
        }

        if (!content.lit.has(date)) {
            ctx.fillStyle =
                date > content.today
                    ? 'rgb(255 255 255 / 0.16)'
                    : 'rgb(255 255 255 / 0.4)';
            ctx.beginPath();
            ctx.arc(x + step / 2, y, 4, 0, Math.PI * 2);
            ctx.fill();

            continue;
        }

        const inMonth = (other: string) =>
            content.lit.has(other) && other.slice(0, 7) === date.slice(0, 7);
        const before = inMonth(addDays(date, -1));
        const after = inMonth(addDays(date, 1));
        const radius = layout.thick / 2;
        const from = before ? x - 0.5 : x + (step - layout.thick) / 2;
        const to = after ? x + step + 0.5 : x + (step + layout.thick) / 2;

        ctx.fillStyle = SPARK;
        ctx.beginPath();
        ctx.roundRect(from, y - radius, to - from, layout.thick, [
            before ? 0 : radius,
            after ? 0 : radius,
            after ? 0 : radius,
            before ? 0 : radius,
        ]);
        ctx.fill();
    }

    text(content.detail, LEFT, layout.footer, 700, 36, MUTED, 540);
    ctx.textAlign = 'right';
    text('Pelita by Nusarerea', RIGHT, layout.footer, 800, 36, '#fff', 340);

    return new Promise((resolve, reject) =>
        canvas.toBlob(
            (blob) =>
                blob ? resolve(blob) : reject(new Error('Poster gagal')),
            'image/png',
        ),
    );
}
