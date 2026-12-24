<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';
import LeaveRequestController from '@/actions/App/Modules/Projects/Http/Controllers/LeaveRequestController';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogDescription,
    DialogHeader,
    DialogScrollContent,
    DialogTitle,
} from '@/components/ui/dialog';

type LeaveRequest = {
    id: number;
    project_id: number;
    project_name: string;
    user_name: string;
    starts_on: string;
    ends_on: string;
    /** Null when the reader is neither the requester nor a reviewer. */
    description: string | null;
    status: 'pending' | 'approved' | 'rejected';
    review_note: string | null;
    annual_balance: {
        year: number;
        allowance: number;
        approved_days: number;
        remaining_days: number;
    } | null;
    can_review?: boolean;
};

const props = defineProps<{ request: LeaveRequest | null }>();
const open = defineModel<boolean>('open', { default: false });
const reviewNote = ref('');
const processing = ref(false);
const statusLabels: Record<LeaveRequest['status'], string> = {
    pending: 'En attente de validation',
    approved: 'Validé',
    rejected: 'Refusé',
};
watch([open, () => props.request?.id], ([isOpen]) => {
    if (isOpen) {
        reviewNote.value = '';
    }
});
const requestedDays = computed(() => {
    if (!props.request) {
        return 0;
    }

    const start = props.request.starts_on.split('-').map(Number);
    const end = props.request.ends_on.split('-').map(Number);
    const startTime = Date.UTC(start[0], start[1] - 1, start[2]);
    const endTime = Date.UTC(end[0], end[1] - 1, end[2]);

    return Math.floor((endTime - startTime) / 86_400_000) + 1;
});
const formatDate = (date: string) =>
    new Date(`${date}T00:00:00`).toLocaleDateString('fr-FR', {
        weekday: 'long',
        day: 'numeric',
        month: 'long',
        year: 'numeric',
    });
const review = (status: 'approved' | 'rejected') => {
    if (!props.request || processing.value) {
        return;
    }

    const note = reviewNote.value.trim();

    router.patch(
        LeaveRequestController.review.url(props.request.id),
        {
            status,
            review_note: note !== '' ? note : null,
        },
        {
            preserveScroll: true,
            onStart: () => {
                processing.value = true;
            },
            onFinish: () => {
                processing.value = false;
            },
            onSuccess: () => {
                reviewNote.value = '';
                open.value = false;
            },
        },
    );
};
</script>

<template>
    <Dialog v-model:open="open">
        <DialogScrollContent class="sm:max-w-lg">
            <DialogHeader>
                <DialogTitle>Détail du congé</DialogTitle>
                <DialogDescription v-if="request">
                    Congé de {{ request.user_name }} pour le projet
                    {{ request.project_name }}.
                </DialogDescription>
            </DialogHeader>
            <div v-if="request" class="space-y-5">
                <dl
                    class="grid gap-4 rounded-xl border border-border bg-sunk/40 p-4 sm:grid-cols-2"
                >
                    <div class="space-y-1">
                        <dt class="text-xs font-medium text-muted-foreground">
                            Début
                        </dt>
                        <dd class="font-medium">
                            {{ formatDate(request.starts_on) }}
                        </dd>
                    </div>
                    <div class="space-y-1">
                        <dt class="text-xs font-medium text-muted-foreground">
                            Fin
                        </dt>
                        <dd class="font-medium">
                            {{ formatDate(request.ends_on) }}
                        </dd>
                    </div>
                    <div class="space-y-1">
                        <dt class="text-xs font-medium text-muted-foreground">
                            Statut
                        </dt>
                        <dd>
                            <span
                                :class="[
                                    'inline-flex rounded-full px-2.5 py-1 text-xs font-medium',
                                    request.status === 'approved' &&
                                        'bg-green-100 text-green-800',
                                    request.status === 'pending' &&
                                        'bg-amber-100 text-amber-800',
                                    request.status === 'rejected' &&
                                        'bg-red-100 text-red-800',
                                ]"
                                >{{ statusLabels[request.status] }}</span
                            >
                        </dd>
                    </div>
                    <div class="space-y-1">
                        <dt class="text-xs font-medium text-muted-foreground">
                            Durée demandée
                        </dt>
                        <dd class="font-medium">
                            {{ requestedDays }} jour{{
                                requestedDays > 1 ? 's' : ''
                            }}
                            calendaires
                        </dd>
                    </div>
                </dl>

                <section
                    v-if="request.annual_balance"
                    class="space-y-3 rounded-xl border border-primary/20 bg-primary/5 p-4"
                >
                    <div>
                        <h3 class="font-semibold">
                            Solde annuel {{ request.annual_balance.year }}
                        </h3>
                        <p class="text-sm text-muted-foreground">
                            {{ request.annual_balance.allowance }} jours
                            calendaires renouvelés chaque année.
                        </p>
                    </div>
                    <div class="grid grid-cols-2 gap-3 text-sm">
                        <p>
                            Validés :
                            <strong
                                >{{ request.annual_balance.approved_days }} /
                                {{ request.annual_balance.allowance }}
                                jours</strong
                            >
                        </p>
                        <p>
                            Restants :
                            <strong
                                >{{
                                    request.annual_balance.remaining_days
                                }}
                                jours</strong
                            >
                        </p>
                    </div>
                </section>
                <p v-else class="text-sm text-muted-foreground">
                    Le droit annuel est de 30 jours calendaires, renouvelé
                    chaque année.
                </p>

                <section v-if="request.description" class="space-y-1">
                    <h3 class="text-sm font-medium text-muted-foreground">
                        Motif
                    </h3>
                    <p class="text-sm whitespace-pre-wrap">
                        {{ request.description }}
                    </p>
                </section>
                <section v-if="request.review_note" class="space-y-1">
                    <h3 class="text-sm font-medium text-muted-foreground">
                        Réponse du responsable
                    </h3>
                    <p class="text-sm whitespace-pre-wrap">
                        {{ request.review_note }}
                    </p>
                </section>
                <div
                    v-if="request.can_review"
                    class="space-y-3 border-t border-border pt-4"
                >
                    <label class="grid gap-1.5 text-sm font-medium">
                        Commentaire de réponse (optionnel)
                        <textarea
                            v-model="reviewNote"
                            rows="2"
                            maxlength="2000"
                            placeholder="Précisez une remarque ou le motif du refus…"
                            class="rounded-md border border-input bg-background px-3 py-2 text-sm font-normal"
                        />
                    </label>
                    <div class="flex justify-end gap-2">
                        <Button
                            variant="outline"
                            class="border-red-300 text-red-700 hover:bg-red-50 dark:border-red-800 dark:text-red-300 dark:hover:bg-red-950/40"
                            :disabled="processing"
                            @click="review('rejected')"
                            >Refuser</Button
                        >
                        <Button
                            :disabled="processing"
                            @click="review('approved')"
                            >Valider</Button
                        >
                    </div>
                </div>
            </div>
        </DialogScrollContent>
    </Dialog>
</template>
