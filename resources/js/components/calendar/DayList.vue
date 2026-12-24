<script setup lang="ts">
import { Link, router } from '@inertiajs/vue3';
import { CheckCircle2, Flag, FolderKanban, StickyNote } from '@lucide/vue';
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
defineProps<{
    days: { date: string; is_today: boolean; all_items: AgendaItem[] }[];
}>();
const emit = defineEmits<{
    selectLeave: [leaveRequestId: number];
    selectDate: [date: string];
    selectNote: [note: CalendarNoteData];
}>();
const typeIcons = {
    task_due: CheckCircle2,
    milestone: Flag,
    project_end: FolderKanban,
    leave: FolderKanban,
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
const formatDay = (date: string) =>
    new Date(`${date}T00:00:00`)
        .toLocaleDateString('fr-FR', {
            weekday: 'long',
            day: 'numeric',
            month: 'long',
        })
        .replace(
            /^(\S+)/u,
            (day) => day.charAt(0).toUpperCase() + day.slice(1),
        );
</script>

<template>
    <div class="space-y-3">
        <section
            v-for="day in days.filter(
                (day) => day.all_items.length > 0 || day.is_today,
            )"
            :key="day.date"
            class="rounded-2xl border border-border bg-card p-4"
            :class="day.is_today && 'ring-2 ring-primary/30'"
            @click="emit('selectDate', day.date)"
        >
            <div class="mb-3 flex items-center justify-between gap-2">
                <h3 class="text-sm font-semibold capitalize">
                    {{ formatDay(day.date)
                    }}<span
                        v-if="day.is_today"
                        class="ml-2 text-xs font-normal text-primary"
                        >Aujourd’hui</span
                    >
                </h3>
            </div>
            <p
                v-if="day.all_items.length === 0"
                class="text-sm text-muted-foreground"
            >
                Rien de prévu.
            </p>
            <div v-else class="space-y-2">
                <div
                    v-for="item in day.all_items"
                    :key="`${item.url}-${item.type}-${item.label}`"
                    class="flex items-center gap-2 rounded-md border-l-4 px-2 py-1 text-sm hover:bg-sunk"
                    :style="{ borderLeftColor: item.color }"
                >
                    <button
                        v-if="item.noteId !== null && item.noteData !== null"
                        type="button"
                        class="flex min-w-0 flex-1 cursor-pointer items-center gap-2 text-left"
                        @click.stop="emit('selectNote', item.noteData)"
                    >
                        <component
                            :is="typeIcons[item.type]"
                            class="size-4 shrink-0"
                            aria-hidden="true"
                        />
                        <span class="min-w-0 truncate">{{ item.label }}</span>
                    </button>
                    <button
                        v-else-if="
                            item.type === 'leave' &&
                            item.leaveRequestId !== null
                        "
                        type="button"
                        :class="[
                            'flex min-w-0 flex-1 items-center gap-2 text-left',
                            item.isLate && 'text-red-600',
                            item.isDone && 'line-through opacity-60',
                        ]"
                        @click.stop="emit('selectLeave', item.leaveRequestId)"
                    >
                        <component
                            :is="typeIcons[item.type]"
                            class="size-4 shrink-0"
                            aria-hidden="true"
                        />
                        <span class="min-w-0 truncate">{{ item.label }}</span>
                        <span
                            v-if="item.status === 'pending'"
                            class="shrink-0 text-xs text-amber-700"
                            >En attente</span
                        >
                    </button>
                    <Link
                        v-else
                        :href="item.url"
                        :class="[
                            'flex min-w-0 flex-1 items-center gap-2',
                            item.isLate && 'text-red-600',
                            item.isDone && 'line-through opacity-60',
                        ]"
                        @click.stop
                    >
                        <component
                            :is="typeIcons[item.type]"
                            class="size-4 shrink-0"
                            aria-hidden="true"
                        />
                        <span class="min-w-0 truncate">{{ item.label }}</span>
                        <span
                            v-if="item.status === 'pending'"
                            class="shrink-0 text-xs text-amber-700"
                            >En attente</span
                        >
                        <span v-if="item.isLate" class="text-xs text-red-600"
                            >En retard</span
                        >
                    </Link>
                    <input
                        v-if="item.canSchedule"
                        type="date"
                        :value="item.date"
                        :aria-label="`Nouvelle date pour la tâche ${item.label}`"
                        class="w-32 rounded border border-input bg-background px-1 text-xs"
                        @change.stop="scheduleTask(item, $event)"
                    />
                </div>
            </div>
        </section>
    </div>
</template>
