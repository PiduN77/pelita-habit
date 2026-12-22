/** Awal kata ke ikon, yang khusus lebih dulu. `$` berarti kata utuh. */
const rules: [icon: string, words: string][] = [
    ['smartphone', 'sosmed medsos instagram ig$ tiktok scroll hp$ gadget'],
    ['cigarette-off', 'rokok merokok vape'],
    [
        'moon-star',
        'salat solat shalat sholat tahajud dhuha duha puasa doa zikir dzikir ibadah subuh',
    ],
    [
        'book-open',
        'baca membaca buku novel tilawah quran alquran ngaji mengaji',
    ],
    [
        'languages',
        'bahasa inggris jepang jepun korea mandarin arab jerman kosakata vocab kanji duolingo',
    ],
    ['notebook-pen', 'jurnal journal diari diary'],
    ['pen-line', 'tulis menulis nulis blog'],
    ['file-text', 'ujian tes$ skripsi dokumen'],
    ['graduation-cap', 'belajar kuliah sekolah kursus les$ wisuda tugas'],
    ['code', 'ngoding koding coding code programming'],
    ['footprints', 'lari jogging jalan$ langkah maraton marathon'],
    ['bike', 'sepeda bersepeda gowes'],
    ['dumbbell', 'gym olahraga workout push pushup plank angkat latihan'],
    ['heart-pulse', 'kardio senam yoga renang berenang peregangan stretching'],
    ['pill', 'obat vitamin suplemen'],
    ['coffee', 'kopi ngopi'],
    ['droplets', 'air$ minum'],
    ['bed', 'tidur begadang'],
    ['sun', 'bangun pagi'],
    ['brain', 'meditasi fokus'],
    ['hand-heart', 'sedekah syukur bersyukur donasi'],
    ['salad', 'sayur diet'],
    ['apple', 'buah makan sarapan'],
    ['shower-head', 'mandi skincare'],
    ['piggy-bank', 'nabung menabung tabung hemat uang investasi'],
    ['house', 'rumah beres bersih sapu menyapu cuci mencuci masak memasak'],
    ['guitar', 'gitar'],
    ['music', 'musik piano nyanyi bernyanyi'],
    ['palette', 'gambar menggambar lukis melukis desain'],
    ['camera', 'foto fotografi'],
    ['sprout', 'kebun berkebun tanaman siram menyiram'],
    ['cake', 'ultah ulang$'],
    ['plane', 'liburan pesawat terbang'],
    ['ticket', 'konser nonton menonton bioskop'],
    ['mic', 'presentasi pidato'],
    ['trophy', 'lomba juara turnamen'],
    ['phone', 'telepon telpon'],
    ['users', 'keluarga teman orang$'],
    ['briefcase', 'kerja rapat meeting'],
    ['car', 'servis motor mobil'],
];

export function suggestIcon(name: string): string | null {
    const words = name.toLowerCase().match(/[a-z]+/g) ?? [];

    const match = rules.find(([, starts]) =>
        starts
            .split(' ')
            .some((start) =>
                words.some((word) =>
                    start.endsWith('$')
                        ? word === start.slice(0, -1)
                        : word.startsWith(start),
                ),
            ),
    );

    return match?.[0] ?? null;
}
