<script setup lang="ts">
import { Form } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';
import CalendarNoteController from '@/actions/App/Modules/Core/Http/Controllers/CalendarNoteController';
import { Button } from '@/components/ui/button';
import InputError from '@/components/InputError.vue';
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

const props = defineProps<{ date: string; note?: CalendarNote | null }>();
const open = defineModel<boolean>('open', { default: false });
const recurrence = ref('none');
const contacts = ref<{ name: string; email: string }[]>([]);
const colors = [
    '#3F7A64',
    '#C0772A',
    '#7B5C9C',
    '#3E6C9C',
    '#B4544A',
    '#5E7F2E',
    '#9A6B4F',
    '#2F7C86',
];
const selectedColor = ref(colors[0]);
const isEditing = computed(
    () => props.note !== null && props.note !== undefined,
);

const loadNote = (note: CalendarNote | null | undefined): void => {
    recurrence.value = note?.recurrence ?? 'none';
    selectedColor.value = note?.color ?? colors[0];
    contacts.value = note?.contacts.map((contact) => ({ ...contact })) ?? [];
};

watch(
    () => [props.note, open.value],
    () => loadNote(props.note),
    { immediate: true },
);

const addContact = (): void => {
    contacts.value.push({ name: '', email: '' });
};

const removeContact = (index: number): void => {
    contacts.value.splice(index, 1);
};
</script>

<template>
    <Dialog v-model:open="open">
        <DialogScrollContent class="sm:max-w-2xl">
            <DialogHeader>
                <DialogTitle>{{
                    isEditing ? 'Modifier l’événement' : 'Ajouter un événement'
                }}</DialogTitle>
                <DialogDescription>{{
                    isEditing
                        ? 'Modifiez les informations de cet événement.'
                        : 'Créez un événement personnel directement sur cette journée.'
                }}</DialogDescription>
            </DialogHeader>
            <Form
                v-bind="
                    isEditing && note
                        ? CalendarNoteController.update.form(note.id)
                        : CalendarNoteController.store.form()
                "
                class="space-y-5"
                v-slot="{ errors, processing }"
                @success="open = false"
            >
                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="grid gap-2">
                        <label
                            for="calendar-note-date"
                            class="text-sm font-medium"
                            >Date</label
                        >
                        <input
                            id="calendar-note-date"
                            name="date"
                            type="date"
                            :value="note?.date ?? date"
                            required
                            class="h-10 rounded-md border border-input bg-background px-3 text-sm"
                        />
                        <InputError :message="errors.date" />
                    </div>
                    <div class="grid gap-2">
                        <label
                            for="calendar-note-type"
                            class="text-sm font-medium"
                            >Type</label
                        >
                        <select
                            id="calendar-note-type"
                            name="type"
                            :value="note?.type ?? 'event'"
                            required
                            class="h-10 rounded-md border border-input bg-background px-3 text-sm"
                        >
                            <option value="event">Événement</option>
                            <option value="leave">Congé</option>
                            <option value="other">Autre</option>
                        </select>
                        <InputError :message="errors.type" />
                    </div>
                </div>
                <div class="grid gap-2">
                    <label for="calendar-note-title" class="text-sm font-medium"
                        >Titre</label
                    >
                    <input
                        id="calendar-note-title"
                        name="title"
                        :value="note?.title ?? ''"
                        required
                        maxlength="200"
                        class="h-10 rounded-md border border-input bg-background px-3 text-sm"
                        placeholder="Ex. Préparer la réunion"
                    />
                    <InputError :message="errors.title" />
                </div>
                <div class="grid gap-2">
                    <label for="calendar-note-body" class="text-sm font-medium"
                        >Description</label
                    >
                    <textarea
                        id="calendar-note-body"
                        name="body"
                        rows="4"
                        maxlength="5000"
                        class="rounded-md border border-input bg-background px-3 py-2 text-sm"
                        placeholder="Ajoutez une description…"
                        >{{ note?.body ?? '' }}</textarea>
                    <InputError :message="errors.body" />
                </div>
                <div class="grid gap-2">
                    <label class="text-sm font-medium">Couleur</label>
                    <div class="flex flex-wrap gap-2">
                        <label
                            v-for="color in colors"
                            :key="color"
                            class="cursor-pointer"
                        >
                            <input
                                v-model="selectedColor"
                                type="radio"
                                name="color"
                                :value="color"
                                class="peer sr-only"
                                required
                            />
                            <span
                                class="block size-8 rounded-full ring-offset-2 ring-offset-background peer-checked:ring-2 peer-checked:ring-foreground"
                                :style="{ backgroundColor: color }"
                            />
                            <span class="sr-only">{{ color }}</span>
                        </label>
                    </div>
                    <InputError :message="errors.color" />
                </div>
                <div
                    class="grid gap-4 rounded-xl border border-border bg-sunk/30 p-4 sm:grid-cols-2"
                >
                    <div class="grid gap-2">
                        <label
                            for="calendar-note-recurrence"
                            class="text-sm font-medium"
                            >Répétition</label
                        >
                        <select
                            id="calendar-note-recurrence"
                            v-model="recurrence"
                            name="recurrence"
                            required
                            class="h-10 rounded-md border border-input bg-background px-3 text-sm"
                        >
                            <option value="none">Ne se répète pas</option>
                            <option value="daily">Chaque jour</option>
                            <option value="every_two_days">
                                Tous les deux jours
                            </option>
                            <option value="weekly">Chaque semaine</option>
                            <option value="monthly">Chaque mois</option>
                            <option value="yearly">Chaque année</option>
                            <option value="custom_days">
                                Tous les X jours
                            </option>
                        </select>
                        <InputError :message="errors.recurrence" />
                    </div>
                    <div v-if="recurrence === 'custom_days'" class="grid gap-2">
                        <label
                            for="calendar-note-recurrence-days"
                            class="text-sm font-medium"
                            >Intervalle en jours</label
                        >
                        <input
                            id="calendar-note-recurrence-days"
                            name="recurrence_days"
                            type="number"
                            min="1"
                            max="365"
                            :value="note?.recurrence_days ?? ''"
                            required
                            class="h-10 rounded-md border border-input bg-background px-3 text-sm"
                        />
                        <InputError :message="errors.recurrence_days" />
                    </div>
                    <div v-if="recurrence !== 'none'" class="grid gap-2">
                        <label
                            for="calendar-note-recurrence-until"
                            class="text-sm font-medium"
                            >Répéter jusqu’au (optionnel)</label
                        >
                        <input
                            id="calendar-note-recurrence-until"
                            name="recurrence_until"
                            type="date"
                            :value="note?.recurrence_until ?? ''"
                            class="h-10 rounded-md border border-input bg-background px-3 text-sm"
                        />
                        <InputError :message="errors.recurrence_until" />
                    </div>
                </div>
                <div class="grid gap-2">
                    <label
                        for="calendar-note-reminder"
                        class="text-sm font-medium"
                        >Rappel</label
                    >
                    <select
                        id="calendar-note-reminder"
                        name="reminder_minutes"
                        :value="note?.reminder_minutes ?? ''"
                        class="h-10 rounded-md border border-input bg-background px-3 text-sm"
                    >
                        <option value="">Aucun rappel</option>
                        <option value="0">Le jour même</option>
                        <option value="5">5 minutes avant</option>
                        <option value="15">15 minutes avant</option>
                        <option value="30">30 minutes avant</option>
                        <option value="60">1 heure avant</option>
                        <option value="1440">1 jour avant</option>
                        <option value="2880">2 jours avant</option>
                    </select>
                    <p class="text-xs text-muted-foreground">
                        Le rappel sera envoyé dans l’application et par e-mail.
                    </p>
                    <InputError :message="errors.reminder_minutes" />
                </div>
                <div class="space-y-3">
                    <div class="flex items-center justify-between gap-2">
                        <div>
                            <h3 class="text-sm font-medium">Contacts</h3>
                            <p class="text-xs text-muted-foreground">
                                Les contacts recevront aussi les rappels par
                                e-mail.
                            </p>
                        </div>
                        <Button
                            type="button"
                            variant="outline"
                            size="sm"
                            @click="addContact"
                            >Ajouter un contact</Button
                        >
                    </div>
                    <div
                        v-for="(contact, index) in contacts"
                        :key="index"
                        class="grid gap-2 rounded-lg border border-border p-3 sm:grid-cols-[1fr_1fr_auto]"
                    >
                        <input
                            v-model="contact.name"
                            :name="`contacts[${index}][name]`"
                            required
                            placeholder="Nom"
                            class="h-10 rounded-md border border-input bg-background px-3 text-sm"
                        />
                        <input
                            v-model="contact.email"
                            :name="`contacts[${index}][email]`"
                            required
                            type="email"
                            placeholder="E-mail"
                            class="h-10 rounded-md border border-input bg-background px-3 text-sm"
                        />
                        <Button
                            type="button"
                            variant="ghost"
                            size="sm"
                            @click="removeContact(index)"
                            >Retirer</Button
                        >
                    </div>
                    <InputError :message="errors.contacts" />
                </div>
                <div class="flex justify-end gap-2">
                    <Button
                        type="button"
                        variant="outline"
                        @click="open = false"
                        >Annuler</Button
                    >
                    <Button type="submit" :disabled="processing">{{
                        isEditing ? 'Enregistrer' : 'Ajouter l’événement'
                    }}</Button>
                </div>
            </Form>
        </DialogScrollContent>
    </Dialog>
</template>
