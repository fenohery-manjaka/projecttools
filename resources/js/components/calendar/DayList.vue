<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { CheckCircle2, Flag, FolderKanban } from '@lucide/vue';

type AgendaItem = {
    date: string;
    type: 'task_due' | 'milestone' | 'project_end';
    label: string;
    url: string;
    color: string;
    is_late: boolean;
    is_done: boolean;
    project_name: string;
};
defineProps<{
    days: { date: string; is_today: boolean; all_items: AgendaItem[] }[];
}>();
const typeIcons = {
    task_due: CheckCircle2,
    milestone: Flag,
    project_end: FolderKanban,
};
const formatDay = (date: string) =>
    new Date(`${date}T00:00:00`).toLocaleDateString('fr-FR', {
        weekday: 'long',
        day: 'numeric',
        month: 'long',
    });
</script>

<template>
    <div class="space-y-3">
        <section
            v-for="day in days"
            :key="day.date"
            class="rounded-2xl border border-border bg-card p-4"
            :class="day.is_today && 'ring-2 ring-primary/30'"
        >
            <h3 class="mb-3 text-sm font-semibold capitalize">
                {{ formatDay(day.date)
                }}<span
                    v-if="day.is_today"
                    class="ml-2 text-xs font-normal text-primary"
                    >Aujourd’hui</span
                >
            </h3>
            <p
                v-if="day.all_items.length === 0"
                class="text-sm text-muted-foreground"
            >
                Rien de prévu.
            </p>
            <div v-else class="space-y-2">
                <Link
                    v-for="item in day.all_items"
                    :key="`${item.url}-${item.type}-${item.label}`"
                    :href="item.url"
                    :class="[
                        'flex items-center gap-2 rounded-md border-l-4 px-2 py-1 text-sm hover:bg-sunk',
                        item.is_late && 'text-red-600',
                        item.is_done && 'line-through opacity-60',
                    ]"
                    :style="{ borderLeftColor: item.color }"
                    ><component
                        :is="typeIcons[item.type]"
                        class="size-4 shrink-0"
                        aria-hidden="true"
                    /><span class="min-w-0 truncate">{{ item.label }}</span
                    ><span v-if="item.is_late" class="sr-only"
                        >, en retard</span
                    ></Link
                >
            </div>
        </section>
    </div>
</template>
