<script setup>
/**
 * One event card. Receives data through typed props and never changes them;
 * it only emits `select` and `register` upward to EventExplorer.
 */
const props = defineProps({
    event: {
        type: Object,
        required: true,
        validator: (event) => Number.isInteger(event?.id) && typeof event?.title === 'string',
    },
    selected: {
        type: Boolean,
        default: false,
    },
});

const emit = defineEmits(['select', 'register']);

const dateFormatter = new Intl.DateTimeFormat('en-MY', { dateStyle: 'medium', timeStyle: 'short' });

function formatDate(iso) {
    return iso ? dateFormatter.format(new Date(iso)) : '';
}
</script>

<template>
    <article
        class="card h-100 event-card"
        :class="{ 'border-success border-2': props.selected }"
        :aria-current="props.selected ? 'true' : undefined"
        data-test="event-card"
    >
        <div class="card-body d-flex flex-column">
            <div class="d-flex gap-2 mb-2">
                <span class="badge text-bg-secondary">{{ props.event.category }}</span>
                <span v-if="props.event.is_full" class="badge text-bg-danger">Full</span>
                <span v-else class="badge text-bg-success" data-test="seats">{{ props.event.remaining }} seats left</span>
            </div>
            <h3 class="card-title h5">{{ props.event.title }}</h3>
            <p class="card-text small text-body-secondary mb-3">
                {{ formatDate(props.event.starts_at) }}<br>{{ props.event.venue }}
            </p>
            <div class="mt-auto d-flex gap-2">
                <button type="button" class="btn btn-outline-success btn-sm" data-test="select" @click="emit('select', props.event.id)">
                    Details<span class="visually-hidden"> for {{ props.event.title }}</span>
                </button>
                <button
                    type="button"
                    class="btn btn-brand btn-sm"
                    data-test="register"
                    :disabled="props.event.is_full"
                    @click="emit('register', props.event.id)"
                >
                    {{ props.event.is_full ? 'Full' : 'Register' }}<span class="visually-hidden"> for {{ props.event.title }}</span>
                </button>
            </div>
        </div>
    </article>
</template>
