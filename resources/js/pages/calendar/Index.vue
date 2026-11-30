<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { ChevronLeft, ChevronRight } from '@lucide/vue';
import { computed } from 'vue';
import DayList from '@/components/calendar/DayList.vue';
import MonthGrid from '@/components/calendar/MonthGrid.vue';
import Heading from '@/components/Heading.vue';
import { Button } from '@/components/ui/button';
import { index } from '@/routes/calendar';

type AgendaItem = {
    date: string;
    time: string | null;
    type: 'task_due' | 'milestone' | 'project_end';
    label: string;
    url: string;
    color: string;
    is_late: boolean;
    is_done: boolean;
    project_name: string;
};
type Day = {
    date: string;
    is_current_month: boolean;
    is_today: boolean;
    is_busy: boolean;
    items: AgendaItem[];
    all_items: AgendaItem[];
};
const props = defineProps<{
    month: string;
    month_label: string;
    days: Day[];
    late: AgendaItem[];
    upcoming: AgendaItem[];
}>();
defineOptions({
    layout: { breadcrumbs: [{ title: 'Calendrier', href: index() }] },
});
const date = computed(() => new Date(`${props.month}-01T00:00:00`));
const monthUrl = (offset: number) => {
    const next = new Date(date.value);
    next.setMonth(next.getMonth() + offset);
    return index({ query: { month: next.toISOString().slice(0, 7) } });
};
const todayUrl = () =>
    index({ query: { month: new Date().toISOString().slice(0, 7) } });
</script>

<template>
    <Head title="Calendrier" />
    <div class="space-y-6">
        <header class="flex flex-wrap items-end justify-between gap-4">
            <Heading
                title="Calendrier"
                description="Toutes les échéances, jalons et fins de projet."
            />
            <div class="flex items-center gap-2">
                <Button variant="outline" size="icon" as-child
                    ><Link :href="monthUrl(-1)" aria-label="Mois précédent"
                        ><ChevronLeft /></Link
                ></Button>
                <Button variant="outline" as-child
                    ><Link :href="todayUrl()">Aujourd’hui</Link></Button
                >
                <Button variant="outline" size="icon" as-child
                    ><Link :href="monthUrl(1)" aria-label="Mois suivant"
                        ><ChevronRight /></Link
                ></Button>
            </div>
        </header>
        <h2 class="text-center text-xl font-semibold capitalize">
            {{ month_label }}
        </h2>
        <div class="hidden sm:block"><MonthGrid :days="days" /></div>
        <div class="sm:hidden"><DayList :days="days" /></div>
        <div class="grid gap-6 lg:grid-cols-2">
            <section class="rounded-2xl border border-border bg-card p-5">
                <h2 class="mb-4 text-lg font-semibold">En retard</h2>
                <p v-if="late.length === 0" class="empty-state">
                    Aucun élément en retard.
                </p>
                <ul v-else class="divide-y divide-border">
                    <li
                        v-for="item in late"
                        :key="`${item.url}-${item.date}`"
                        class="flex items-center justify-between gap-3 py-3 first:pt-0 last:pb-0"
                    >
                        <Link
                            :href="item.url"
                            class="min-w-0 truncate text-sm font-medium text-red-600 hover:underline"
                            >{{ item.label }}</Link
                        ><time
                            :datetime="item.date"
                            class="shrink-0 text-xs text-muted-foreground"
                            >{{ item.date }}</time
                        >
                    </li>
                </ul>
            </section>
            <section class="rounded-2xl border border-border bg-card p-5">
                <h2 class="mb-4 text-lg font-semibold">14 prochains jours</h2>
                <p v-if="upcoming.length === 0" class="empty-state">
                    Rien de prévu.
                </p>
                <ul v-else class="divide-y divide-border">
                    <li
                        v-for="item in upcoming"
                        :key="`${item.url}-${item.date}`"
                        class="flex items-center justify-between gap-3 py-3 first:pt-0 last:pb-0"
                    >
                        <Link
                            :href="item.url"
                            class="min-w-0 truncate text-sm font-medium hover:underline"
                            >{{ item.label }}</Link
                        ><time
                            :datetime="item.date"
                            class="shrink-0 text-xs text-muted-foreground"
                            >{{ item.date }}</time
                        >
                    </li>
                </ul>
            </section>
        </div>
    </div>
</template>
