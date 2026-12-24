<script setup lang="ts">
import { Link, router } from '@inertiajs/vue3';
import {
    CalendarDays,
    CheckCircle2,
    Flag,
    FolderKanban,
    StickyNote,
} from '@lucide/vue';
import { ref } from 'vue';
import TaskScheduleController from '@/actions/App/Modules/Tasks/Http/Controllers/TaskScheduleController';

type AgendaItem = {
    date: string;
    type: 'task_due' | 'milestone' | 'project_end' | 'leave' | 'note';
    label: string;
    url: string;
    color: string;
    isLate: boolean;
    isDone: boolean;
    projectName: string;
    taskId: number | null;
    canSchedule: boolean;
    leaveRequestId: number | null;
    noteId: number | null;
    eventType: 'event' | 'leave' | 'other' | null;
    noteData: CalendarNoteData | null;
    status: string | null;
    userName: string | null;
};
type CalendarNoteData = {
    id: number;
    date: string;
    type: 'event' | 'leave' | 'other';
    title: string;
    body: string | null;
    color: string;
    recurrence: string;
    recurrence_days: number | null;
    recurrence_until: string | null;
    reminder_minutes: number | null;
    contacts: { name: string; email: string }[];
};
type CalendarDay = {
    date: string;
    is_current_month: boolean;
    is_today: boolean;
    is_busy: boolean;
    all_items: AgendaItem[];
};
defineProps<{ days: CalendarDay[] }>();
const emit = defineEmits<{
    selectLeave: [leaveRequestId: number];
    selectDate: [date: string];
    selectNote: [note: CalendarNoteData];
}>();
const expandedDate = ref<string | null>(null);
const typeLabels: Record<AgendaItem['type'], string> = {
    task_due: 'Échéance de tâche',
    milestone: 'Jalon',
    project_end: 'Fin de projet',
    leave: 'Congé',
    note: 'Note personnelle',
};
const eventTypeLabels: Record<NonNullable<AgendaItem['eventType']>, string> = {
    event: 'Événement',
    leave: 'Congé',
    other: 'Autre',
};
const itemTypeLabel = (item: AgendaItem): string =>
    item.type === 'note' && item.eventType !== null
        ? eventTypeLabels[item.eventType]
        : typeLabels[item.type];
const typeIcons = {
    task_due: CheckCircle2,
    milestone: Flag,
    project_end: FolderKanban,
    leave: CalendarDays,
    note: StickyNote,
};
const scheduleTask = (item: AgendaItem, event: Event) => {
    const dueOn = (event.target as HTMLInputElement).value;

    if (item.taskId !== null) {
        router.patch(
            TaskScheduleController.update.url(item.taskId),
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
                    'min-h-32 cursor-pointer border-r border-b border-border p-2 last:border-r-0 sm:min-h-36',
                    !day.is_current_month && 'bg-sunk/40 text-muted-foreground',
                ]"
                @click="emit('selectDate', day.date)"
            >
                <div class="mb-2 flex items-center justify-between gap-1">
                    <time
                        :datetime="day.date"
                        :class="[
                            'text-sm font-semibold',
                            day.is_today &&
                                'rounded-full bg-primary px-2 py-1 text-primary-foreground',
                        ]"
                    >
                        {{ dayLabel(day.date) }}
                        <span
                            v-if="day.date.endsWith('-01')"
                            class="ml-1 text-[10px] font-normal uppercase"
                        >
                            {{ monthLabel(day.date) }}
                        </span>
                    </time>
                    <span
                        v-if="day.is_busy"
                        class="inline-flex items-center gap-1 text-[10px] font-medium text-orange-600"
                        :aria-label="`Journée chargée : ${day.all_items.length} éléments ouverts`"
                    >
                        <span
                            aria-hidden="true"
                            class="size-1.5 rounded-full bg-orange-500"
                        ></span>
                        <span class="sr-only">Journée chargée</span>
                    </span>
                </div>
                <div class="space-y-1">
                    <div
                        v-for="item in expandedDate === day.date
                            ? day.all_items
                            : day.all_items.slice(0, 3)"
                        :key="`${item.url}-${item.type}-${item.label}-${item.noteId ?? item.taskId ?? item.leaveRequestId ?? ''}`"
                        class="group"
                    >
                        <button
                            v-if="
                                item.noteId !== null && item.noteData !== null
                            "
                            type="button"
                            :title="`${item.label} · ${itemTypeLabel(item)} · ${item.projectName}`"
                            class="flex w-full min-w-0 items-center gap-1 rounded px-1 py-0.5 text-left text-xs hover:bg-sunk"
                            :style="{ borderLeft: `3px solid ${item.color}` }"
                            @click.stop="emit('selectNote', item.noteData)"
                        >
                            <component
                                :is="typeIcons[item.type]"
                                class="size-3 shrink-0"
                                aria-hidden="true"
                            />
                            <span class="truncate">{{ item.label }}</span>
                        </button>
                        <button
                            v-else-if="
                                item.type === 'leave' &&
                                item.leaveRequestId !== null
                            "
                            type="button"
                            :title="`${item.label} · ${itemTypeLabel(item)} · ${item.projectName}`"
                            class="flex w-full min-w-0 items-center gap-1 rounded px-1 py-0.5 text-left text-xs hover:bg-sunk"
                            :style="{ borderLeft: `3px solid ${item.color}` }"
                            @click.stop="
                                emit('selectLeave', item.leaveRequestId)
                            "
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
                            :title="`${item.label} · ${itemTypeLabel(item)} · ${item.projectName}`"
                            :class="[
                                'flex min-w-0 items-center gap-1 rounded px-1 py-0.5 text-left text-xs hover:bg-sunk',
                                item.isLate && 'text-red-600',
                                item.isDone && 'line-through opacity-60',
                            ]"
                            :style="{ borderLeft: `3px solid ${item.color}` }"
                            @click.stop
                            ><component
                                :is="typeIcons[item.type]"
                                class="size-3 shrink-0"
                                aria-hidden="true"
                            /><span class="truncate">{{ item.label }}</span
                            ><span
                                v-if="item.status === 'pending'"
                                class="shrink-0 rounded bg-amber-100 px-1 text-[9px] text-amber-800"
                                >À valider</span
                            ><span
                                v-if="item.isLate"
                                class="text-xs text-red-600"
                                >En retard</span
                            ></Link
                        >
                        <input
                            v-if="item.canSchedule"
                            type="date"
                            :value="item.date"
                            :aria-label="`Nouvelle date pour la tâche ${item.label}`"
                            class="mt-1 w-full rounded border border-input bg-background px-1 text-[10px] opacity-70 focus:opacity-100 sm:opacity-0 sm:group-hover:opacity-100 sm:focus:opacity-100"
                            @change.stop="scheduleTask(item, $event)"
                        />
                    </div>
                    <button
                        v-if="day.all_items.length > 3"
                        type="button"
                        class="text-xs font-medium text-muted-foreground hover:text-foreground"
                        @click.stop="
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
