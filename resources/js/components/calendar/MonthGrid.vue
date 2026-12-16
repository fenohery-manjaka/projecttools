<script setup lang="ts">
import { Link, router } from '@inertiajs/vue3';
import { CalendarDays, CheckCircle2, Flag, FolderKanban } from '@lucide/vue';
import { ref } from 'vue';
import TaskScheduleController from '@/actions/App/Modules/Tasks/Http/Controllers/TaskScheduleController';

type AgendaItem = {
    date: string;
    type: 'task_due' | 'milestone' | 'project_end' | 'leave';
    label: string;
    url: string;
    color: string;
    is_late: boolean;
    is_done: boolean;
    project_name: string;
    task_id: number | null;
    can_schedule: boolean;
    leave_request_id: number | null;
    status: string | null;
    user_name: string | null;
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
const emit = defineEmits<{
    selectLeave: [leaveRequestId: number];
}>();
const expandedDate = ref<string | null>(null);
const typeLabels: Record<AgendaItem['type'], string> = {
    task_due: 'Échéance de tâche',
    milestone: 'Jalon',
    project_end: 'Fin de projet',
    leave: 'Congé',
};
const typeIcons = {
    task_due: CheckCircle2,
    milestone: Flag,
    project_end: FolderKanban,
    leave: CalendarDays,
};
const scheduleTask = (item: AgendaItem, event: Event) => {
    const dueOn = (event.target as HTMLInputElement).value;

    if (item.task_id !== null) {
        router.patch(
            TaskScheduleController.update.url(item.task_id),
            { due_on: dueOn || null },
            { preserveScroll: true },
        );
    }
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
                    <div
                        v-for="item in expandedDate === day.date
                            ? day.all_items
                            : day.items"
                        :key="`${item.url}-${item.type}-${item.label}`"
                        class="group"
                    >
                        <button
                            v-if="
                                item.type === 'leave' &&
                                item.leave_request_id !== null
                            "
                            type="button"
                            :title="`${typeLabels[item.type]} · ${item.project_name}`"
                            class="flex min-w-0 items-center gap-1 rounded px-1 py-0.5 text-left text-xs hover:bg-sunk"
                            :style="{ borderLeft: `3px solid ${item.color}` }"
                            @click="emit('selectLeave', item.leave_request_id)"
                        >
                            <component
                                :is="typeIcons[item.type]"
                                class="size-3 shrink-0"
                                aria-hidden="true"
                            /><span class="truncate">{{ item.label }}</span
                            ><span
                                v-if="item.status === 'pending'"
                                class="shrink-0 rounded bg-amber-100 px-1 text-[9px] text-amber-800"
                                >À valider</span
                            >
                        </button>
                        <Link
                            v-else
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
                            ><span
                                v-if="item.status === 'pending'"
                                class="shrink-0 rounded bg-amber-100 px-1 text-[9px] text-amber-800"
                                >À valider</span
                            ><span v-if="item.is_late" class="sr-only"
                                >, en retard</span
                            ></Link
                        >
                        <input
                            v-if="item.can_schedule"
                            type="date"
                            :value="item.date"
                            :aria-label="`Nouvelle date pour la tâche ${item.label}`"
                            class="mt-1 w-full rounded border border-input bg-background px-1 text-[10px] opacity-70 focus:opacity-100 sm:opacity-0 sm:group-hover:opacity-100 sm:focus:opacity-100"
                            @change="scheduleTask(item, $event)"
                        />
                    </div>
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
