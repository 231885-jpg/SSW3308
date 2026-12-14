<script setup>
/**
 * Registration form for the selected event.
 * - controlled fields with v-model and friendly client hints (not authoritative)
 * - POSTs JSON to Laravel with the CSRF token (via the events API service)
 * - maps 422 error keys to their fields and announces a summary
 * - on success emits the updated event so seats change without a reload
 */
import { computed, nextTick, reactive, ref, watch } from 'vue';

const props = defineProps({
    event: {
        type: Object,
        required: true,
        validator: (event) => Number.isInteger(event?.id),
    },
    api: {
        type: Object,
        required: true,
    },
});

const emit = defineEmits(['registered', 'close']);

const NAME_MAX = 100;
const form = reactive({ name: '', email: '', attendance_mode: '', terms: false });
const errors = ref({});
const summary = ref('');
const success = ref('');
const submitting = ref(false);
const summaryEl = ref(null);

const nameLeft = computed(() => NAME_MAX - form.name.length);
const emailHint = computed(() =>
    form.email && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(form.email)
        ? 'This does not look like an email address yet.'
        : '',
);
const allMessages = computed(() => Object.values(errors.value).flat());

watch(
    () => props.event.id,
    () => {
        errors.value = {};
        summary.value = '';
        success.value = '';
    },
);

function fieldError(field) {
    return errors.value[field]?.[0] ?? '';
}

function describedBy(field, extra = '') {
    return [extra, fieldError(field) ? `reg-${field}-error` : ''].filter(Boolean).join(' ') || undefined;
}

async function submit() {
    if (submitting.value) {
        return;
    }

    submitting.value = true;
    errors.value = {};
    summary.value = '';
    success.value = '';

    try {
        const response = await props.api.register({
            name: form.name,
            email: form.email,
            event_id: props.event.id,
            attendance_mode: form.attendance_mode,
            terms: form.terms,
        });

        success.value = `Registration received — your reference is #${response.data.id}.`;
        emit('registered', response.data.event);
        Object.assign(form, { name: '', email: '', attendance_mode: '', terms: false });
    } catch (error) {
        if (error?.status === 422 && error.data?.errors) {
            errors.value = error.data.errors;
            const count = Object.keys(error.data.errors).length;
            summary.value = `Please correct ${count} ${count === 1 ? 'problem' : 'problems'}:`;
        } else {
            summary.value = error?.message || 'Something went wrong. Please try again.';
        }

        await nextTick();
        summaryEl.value?.focus();
    } finally {
        submitting.value = false;
    }
}
</script>

<template>
    <section class="mt-3" aria-labelledby="reg-title" data-test="registration-panel">
        <div class="d-flex justify-content-between align-items-start">
            <h3 id="reg-title" class="h6">Register for {{ props.event.title }}</h3>
            <button type="button" class="btn-close" aria-label="Close registration form" @click="emit('close')"></button>
        </div>

        <div v-if="success" class="alert alert-success" role="status" data-test="success">{{ success }}</div>

        <div
            v-if="summary"
            ref="summaryEl"
            class="alert alert-danger"
            role="alert"
            tabindex="-1"
            data-test="summary"
        >
            <p class="mb-1">{{ summary }}</p>
            <ul v-if="allMessages.length" class="mb-0">
                <li v-for="(message, index) in allMessages" :key="index">{{ message }}</li>
            </ul>
        </div>

        <form novalidate @submit.prevent="submit">
            <div class="mb-2">
                <label for="reg-name" class="form-label">Full name</label>
                <input
                    id="reg-name"
                    v-model="form.name"
                    type="text"
                    class="form-control"
                    :class="{ 'is-invalid': fieldError('name') }"
                    :maxlength="NAME_MAX"
                    autocomplete="name"
                    required
                    :aria-invalid="fieldError('name') ? 'true' : undefined"
                    :aria-describedby="describedBy('name', 'reg-name-count')"
                    data-test="name"
                >
                <div id="reg-name-count" class="form-text">{{ nameLeft }} characters left</div>
                <div v-if="fieldError('name')" id="reg-name-error" class="invalid-feedback" data-test="name-error">{{ fieldError('name') }}</div>
            </div>

            <div class="mb-2">
                <label for="reg-email" class="form-label">Email</label>
                <input
                    id="reg-email"
                    v-model="form.email"
                    type="email"
                    class="form-control"
                    :class="{ 'is-invalid': fieldError('email') }"
                    autocomplete="email"
                    required
                    :aria-invalid="fieldError('email') ? 'true' : undefined"
                    :aria-describedby="describedBy('email', emailHint ? 'reg-email-hint' : '')"
                    data-test="email"
                >
                <div v-if="emailHint" id="reg-email-hint" class="form-text text-danger">{{ emailHint }}</div>
                <div v-if="fieldError('email')" id="reg-email-error" class="invalid-feedback" data-test="email-error">{{ fieldError('email') }}</div>
            </div>

            <fieldset class="mb-2">
                <legend class="form-label fs-6">Attendance mode</legend>
                <div class="form-check form-check-inline">
                    <input id="reg-mode-in" v-model="form.attendance_mode" class="form-check-input" :class="{ 'is-invalid': fieldError('attendance_mode') }" type="radio" value="in_person" data-test="mode-in">
                    <label class="form-check-label" for="reg-mode-in">In person</label>
                </div>
                <div class="form-check form-check-inline">
                    <input id="reg-mode-online" v-model="form.attendance_mode" class="form-check-input" :class="{ 'is-invalid': fieldError('attendance_mode') }" type="radio" value="online">
                    <label class="form-check-label" for="reg-mode-online">Online</label>
                </div>
                <div v-if="fieldError('attendance_mode')" id="reg-attendance_mode-error" class="invalid-feedback d-block">{{ fieldError('attendance_mode') }}</div>
            </fieldset>

            <div class="form-check mb-3">
                <input id="reg-terms" v-model="form.terms" class="form-check-input" :class="{ 'is-invalid': fieldError('terms') }" type="checkbox" data-test="terms">
                <label class="form-check-label" for="reg-terms">I agree that my details are used only for this event.</label>
                <div v-if="fieldError('terms')" id="reg-terms-error" class="invalid-feedback">{{ fieldError('terms') }}</div>
            </div>

            <button type="submit" class="btn btn-brand" :disabled="submitting" data-test="submit">
                {{ submitting ? 'Sending…' : 'Submit registration' }}
            </button>
        </form>
    </section>
</template>
