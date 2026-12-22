export type Habit = {
    id: number;
    name: string;
    description: string | null;
    icon: string;
    frequency_type: 'daily' | 'weekly';
    target_per_week: number | null;
    start_date: string;
    archived_at: string | null;
};

export type TodayHabit = {
    id: number;
    name: string;
    icon: string;
    /** null untuk habit harian */
    target_per_week: number | null;
    week_count: number;
    streak: number;
    done: boolean;
    note: string | null;
    days: (boolean | null)[];
};

export type DayNote = { date: string; note: string | null };

export type Activity = {
    id: number;
    title: string;
    description: string | null;
    activity_date: string;
    activity_time: string | null;
    icon: string;
    is_highlight: boolean;
    completed_at: string | null;
};

export type BestMonth = { month: number; count: number; days: number };

export type HabitYear = {
    id: number;
    name: string;
    icon: string;
    archived: boolean;
    rate: number | null;
    total: number;
    longest_streak: number;
    unit: 'hari' | 'minggu';
    per_week: number;
    dates: string[];
};

export type YearSummary = {
    total: number;
    average_rate: number | null;
    best_streak: HabitYear | null;
    most_consistent: HabitYear | null;
    best_month: BestMonth | null;
    habits: HabitYear[];
    heatmap: {
        counts: Record<string, number>;
        active: Record<string, number>;
        markers: Record<string, string[]>;
    };
};
