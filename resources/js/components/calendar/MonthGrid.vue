<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { CalendarDays, CheckCircle2, Flag, FolderKanban } from '@lucide/vue';
import { ref } from 'vue';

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
type CalendarDay = {
    date: string;
    is_current_month: boolean;
    is_today: boolean;
    is_busy: boolean;
    items: AgendaItem[];
    all_items: AgendaItem[];
};
defineProps<{ days: CalendarDay[] }>();
const expandedDate = ref<string | null>(null);
const typeLabels: Record<AgendaItem['type'], string> = {
    task_due: 'Échéance',
    milestone: 'Jalon',
    project_end: 'Fin de projet',
};
const typeIcons = {
    task_due: CheckCircle2,
    milestone: Flag,
    project_end: FolderKanban,
};
const dayLabel = (date: string) =>
    new Date(`${date}T00:00:00`).toLocaleDateString('fr-FR', {
        day: 'numeric',
    });
const monthLabel = (date: string) =>
    new Date(`${date}T00:00:00`).toLocaleDateString('fr-FR', {
        month: 'short',
    });
</script>

<template>
    <div class="overflow-hidden rounded-2xl border border-border bg-card">
        <div
            class="grid grid-cols-7 border-b border-border bg-sunk text-center text-xs font-medium text-muted-foreground"
        >
            <div
                v-for="day in ['Lun', 'Mar', 'Mer', 'Jeu', 'Ven', 'Sam', 'Dim']"
                :key="day"
                class="py-3"
            >
                {{ day }}
            </div>
        </div>
        <div class="grid grid-cols-7">
            <div
                v-for="day in days"
                :key="day.date"
                :class="[
                    'min-h-32 border-r border-b border-border p-2 last:border-r-0 sm:min-h-36',
                    !day.is_current_month && 'bg-sunk/40 text-muted-foreground',
                ]"
            >
                <div class="mb-2 flex items-center justify-between gap-1">
                    <time
                        :datetime="day.date"
                        :class="[
                            'text-sm font-semibold',
                            day.is_today &&
                                'rounded-full bg-primary px-2 py-1 text-primary-foreground',
                        ]"
                        >{{ dayLabel(day.date)
                        }}<span
                            v-if="day.date.endsWith('-01')"
                            class="ml-1 text-[10px] font-normal uppercase"
                            >{{ monthLabel(day.date) }}</span
                        ></time
                    >
                    <span
                        v-if="day.is_busy"
                        class="inline-flex items-center gap-1 text-[10px] font-medium text-orange-600"
                        :aria-label="`Journée chargée : ${day.all_items.length} éléments ouverts`"
                        ><span
                            aria-hidden="true"
                            class="size-1.5 rounded-full bg-orange-500"
                        /><span class="sr-only">Journée chargée</span></span
                    >
                </div>
                <div class="space-y-1">
                    <Link
                        v-for="item in expandedDate === day.date
                            ? day.all_items
                            : day.items"
                        :key="`${item.url}-${item.type}-${item.label}`"
                        :href="item.url"
                        :title="`${typeLabels[item.type]} · ${item.project_name}`"
                        :class="[
                            'flex min-w-0 items-center gap-1 rounded px-1 py-0.5 text-left text-xs hover:bg-sunk',
                            item.is_late && 'text-red-600',
                            item.is_done && 'line-through opacity-60',
                        ]"
                        :style="{ borderLeft: `3px solid ${item.color}` }"
                        ><component
                            :is="typeIcons[item.type]"
                            class="size-3 shrink-0"
                            aria-hidden="true"
                        /><span class="truncate">{{ item.label }}</span
                        ><span v-if="item.is_late" class="sr-only"
                            >, en retard</span
                        ></Link
                    >
                    <button
                        v-if="day.all_items.length > 3"
                        type="button"
                        class="text-xs font-medium text-muted-foreground hover:text-foreground"
                        @click="
                            expandedDate =
                                expandedDate === day.date ? null : day.date
                        "
                    >
                        {{
                            expandedDate === day.date
                                ? 'Réduire'
                                : `+${day.all_items.length - 3} autres`
                        }}
                    </button>
                </div>
                <CalendarDays
                    v-if="day.all_items.length === 0"
                    class="mt-5 hidden size-4 text-muted-foreground/40 sm:block"
                    aria-hidden="true"
                />
            </div>
        </div>
    </div>
</template>
