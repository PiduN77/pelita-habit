const STEPS = {
    hari: [3, 7, 14, 30, 50, 75, 100, 150, 200, 250, 300, 365],
    minggu: [2, 4, 8, 12, 26, 40, 52],
};

export type StreakUnit = keyof typeof STEPS;

export function nextMilestone(streak: number, unit: StreakUnit): number {
    const steps = STEPS[unit];
    const last = steps[steps.length - 1];

    return (
        steps.find((step) => step > streak) ??
        (Math.floor(streak / last) + 1) * last
    );
}
