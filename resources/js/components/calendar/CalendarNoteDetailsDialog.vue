<script setup lang="ts">
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogDescription,
    DialogHeader,
    DialogScrollContent,
    DialogTitle,
} from '@/components/ui/dialog';

type CalendarNote = {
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

const props = defineProps<{ note: CalendarNote | null }>();
const open = defineModel<boolean>('open', { default: false });
const emit = defineEmits<{
    edit: [note: CalendarNote];
    delete: [note: CalendarNote];
}>();

const typeLabels: Record<CalendarNote['type'], string> = {
    event: 'Événement',
    leave: 'Congé',
    other: 'Autre',
};

const recurrenceLabels: Record<string, string> = {
    none: 'Ne se répète pas',
    daily: 'Chaque jour',
    every_two_days: 'Tous les deux jours',
    weekly: 'Chaque semaine',
    monthly: 'Chaque mois',
    yearly: 'Chaque année',
    custom_days: 'Tous les X jours',
};

const reminderLabel = (minutes: number | null): string => {
    if (minutes === null) {
        return 'Aucun rappel';
    }

    if (minutes === 0) {
        return 'Le jour même';
    }

    if (minutes < 60) {
        return `${minutes} minutes avant`;
    }

    if (minutes < 1440) {
        return `${minutes / 60} heure${minutes > 60 ? 's' : ''} avant`;
    }

    return `${minutes / 1440} jour${minutes > 1440 ? 's' : ''} avant`;
};

const editNote = (): void => {
    if (props.note !== null) {
        emit('edit', props.note);
        open.value = false;
    }
};

const requestDelete = (): void => {
    if (props.note !== null) {
        emit('delete', props.note);
        open.value = false;
    }
};
</script>

<template>
    <Dialog v-model:open="open">
        <DialogScrollContent v-if="note" class="sm:max-w-lg">
            <DialogHeader>
                <DialogTitle class="flex items-center gap-2 pr-6">
                    <span
                        class="size-3 shrink-0 rounded-full"
                        :style="{ backgroundColor: note.color }"
                    />
                    {{ note.title }}
                </DialogTitle>
                <DialogDescription>
                    {{ typeLabels[note.type] }} · {{ note.date }}
                </DialogDescription>
            </DialogHeader>
            <div class="space-y-4 text-sm">
                <p v-if="note.body" class="whitespace-pre-wrap">
                    {{ note.body }}
                </p>
                <dl
                    class="grid gap-3 rounded-xl border border-border bg-sunk/30 p-4 sm:grid-cols-2"
                >
                    <div>
                        <dt class="text-xs text-muted-foreground">
                            Répétition
                        </dt>
                        <dd>
                            {{
                                recurrenceLabels[note.recurrence] ??
                                note.recurrence
                            }}
                        </dd>
                        <dd
                            v-if="
                                note.recurrence === 'custom_days' &&
                                note.recurrence_days
                            "
                        >
                            Intervalle : {{ note.recurrence_days }} jours
                        </dd>
                    </div>
                    <div>
                        <dt class="text-xs text-muted-foreground">
                            Répéter jusqu’au
                        </dt>
                        <dd>
                            {{ note.recurrence_until ?? 'Sans date de fin' }}
                        </dd>
                    </div>
                    <div>
                        <dt class="text-xs text-muted-foreground">Rappel</dt>
                        <dd>{{ reminderLabel(note.reminder_minutes) }}</dd>
                    </div>
                </dl>
                <div v-if="note.contacts.length > 0">
                    <h3 class="mb-2 font-medium">Contacts</h3>
                    <ul class="space-y-1 text-muted-foreground">
                        <li
                            v-for="contact in note.contacts"
                            :key="contact.email"
                        >
                            {{ contact.name }} · {{ contact.email }}
                        </li>
                    </ul>
                </div>
                <div class="flex justify-end gap-2">
                    <Button variant="outline" @click="open = false"
                        >Fermer</Button
                    >
                    <Button variant="destructive" @click="requestDelete"
                        >Supprimer</Button
                    >
                    <Button @click="editNote">Modifier</Button>
                </div>
            </div>
        </DialogScrollContent>
    </Dialog>
</template>
