<script setup>
/**
 * EventExplorer — the state owner of the Vue explorer (Lab 6).
 *
 * Component tree:
 *   EventExplorer            owns filters, events, pagination, loading/error state, selection
 *   ├─ FilterPanel           emits update:modelValue with a new filters object
 *   ├─ EventCard (v-for)     receives one event via props, emits select / register
 *   └─ RegistrationPanel     posts the registration, emits registered with the updated event
 *
 * Filters are mirrored in the URL query (?q=&category=&availability=&page=)
 * so reload and the browser Back button bring the same view back.
 */
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import EventCard from './components/EventCard.vue';
import FilterPanel from './components/FilterPanel.vue';
import RegistrationPanel from './components/RegistrationPanel.vue';
import { createEventsApi, toQueryString } from './services/events-api.js';

const props = defineProps({
    apiBase: {
        type: String,
        default: '',
    },
    csrfToken: {
        type: String,
        default: '',
    },
    categories: {
        type: Array,
        default: () => [],
    },
    // Tests can pass a fake API; the real app builds one from apiBase + csrfToken.
    api: {
        type: Object,
        default: null,
    },
});

const api = props.api ?? createEventsApi({ baseUrl: props.apiBase, csrfToken: props.csrfToken });

function readFiltersFromUrl() {
    const params = new URLSearchParams(window.location.search);
    return {
        q: params.get('q') ?? '',
        category: params.get('category') ?? '',
        availability: params.get('availability') ?? '',
        page: Math.max(1, Number.parseInt(params.get('page') ?? '1', 10) || 1),
    };
}

function writeFiltersToUrl() {
    const qs = toQueryString(filters.value);
    const next = `${window.location.pathname}${qs ? `?${qs}` : ''}`;
    const current = `${window.location.pathname}${window.location.search}`;
    if (next !== current) {
        window.history.pushState(null, '', next);
    }
}

const filters = ref(readFiltersFromUrl());
const events = ref([]);
const meta = ref({ current_page: 1, last_page: 1, total: 0 });
const status = ref('loading'); // loading | ready | error
const errorMessage = ref('');
const selectedId = ref(null);
const registering = ref(false);

const selectedEvent = computed(() => events.value.find((event) => event.id === selectedId.value) ?? null);

const announcement = computed(() => {
    if (status.value === 'loading') {
        return 'Loading events…';
    }
    if (status.value === 'error') {
        return errorMessage.value;
    }
    return `${meta.value.total} ${meta.value.total === 1 ? 'event' : 'events'} found.`;
});

let controller = null;

async function load() {
    controller?.abort();
    controller = new AbortController();
    status.value = 'loading';
    errorMessage.value = '';

    try {
        const response = await api.listEvents(filters.value, { signal: controller.signal });
        events.value = Array.isArray(response?.data) ? response.data : [];
        meta.value = response?.meta ?? { current_page: 1, last_page: 1, total: events.value.length };
        status.value = 'ready';
    } catch (error) {
        if (error?.name === 'AbortError') {
            return;
        }
        errorMessage.value = error?.message || 'Could not load events.';
        status.value = 'error';
    }
}

function applyFilters(next) {
    filters.value = { ...next, page: next.page ?? 1 };
    writeFiltersToUrl();
    load();
}

function goToPage(page) {
    applyFilters({ ...filters.value, page });
}

function selectEvent(id) {
    selectedId.value = id;
    registering.value = false;
}

function startRegistration(id) {
    selectedId.value = id;
    registering.value = true;
}

function onRegistered(updated) {
    if (!updated?.id) {
        return;
    }
    // Replace the event object (never mutate a prop) so every card updates.
    events.value = events.value.map((event) => (event.id === updated.id ? { ...event, ...updated } : event));
}

function onPopState() {
    filters.value = readFiltersFromUrl();
    load();
}

const dateFormatter = new Intl.DateTimeFormat('en-MY', { dateStyle: 'full', timeStyle: 'short' });

onMounted(() => {
    window.addEventListener('popstate', onPopState);
    load();
});

onBeforeUnmount(() => {
    window.removeEventListener('popstate', onPopState);
    controller?.abort();
});
</script>

<template>
    <div class="event-explorer">
        <FilterPanel :model-value="filters" :categories="props.categories" @update:model-value="applyFilters" />

        <p class="visually-hidden" role="status" aria-live="polite" data-test="announcement">{{ announcement }}</p>

        <div class="row g-4">
            <div class="col-lg-8">
                <div v-if="status === 'loading'" class="d-flex align-items-center gap-2 py-4" data-test="loading">
                    <span class="spinner-border spinner-border-sm" aria-hidden="true"></span>
                    <span>Loading events…</span>
                </div>

                <div v-else-if="status === 'error'" class="alert alert-danger d-flex flex-wrap align-items-center gap-3" role="alert" data-test="error">
                    <span>{{ errorMessage }}</span>
                    <button type="button" class="btn btn-sm btn-outline-danger" data-test="retry" @click="load">Try again</button>
                </div>

                <div v-else-if="events.length === 0" class="alert alert-info" data-test="empty">
                    No events match these filters.
                </div>

                <template v-else>
                    <div class="row row-cols-1 row-cols-md-2 g-3">
                        <div v-for="event in events" :key="event.id" class="col">
                            <EventCard
                                :event="event"
                                :selected="event.id === selectedId"
                                @select="selectEvent"
                                @register="startRegistration"
                            />
                        </div>
                    </div>

                    <nav v-if="meta.last_page > 1" class="d-flex justify-content-between align-items-center mt-3" aria-label="Event pages">
                        <button type="button" class="btn btn-outline-secondary btn-sm" :disabled="meta.current_page <= 1" data-test="prev" @click="goToPage(meta.current_page - 1)">
                            Previous
                        </button>
                        <span class="small">Page {{ meta.current_page }} of {{ meta.last_page }}</span>
                        <button type="button" class="btn btn-outline-secondary btn-sm" :disabled="meta.current_page >= meta.last_page" data-test="next" @click="goToPage(meta.current_page + 1)">
                            Next
                        </button>
                    </nav>
                </template>
            </div>

            <aside class="col-lg-4" aria-label="Selected event">
                <div v-if="selectedEvent" class="card" data-test="details">
                    <div class="card-body">
                        <span class="badge text-bg-secondary mb-2">{{ selectedEvent.category }}</span>
                        <h2 class="h5">{{ selectedEvent.title }}</h2>
                        <p class="small text-body-secondary mb-2">
                            {{ selectedEvent.starts_at ? dateFormatter.format(new Date(selectedEvent.starts_at)) : '' }}<br>
                            {{ selectedEvent.venue }}
                        </p>
                        <p class="small text-break">{{ selectedEvent.description }}</p>
                        <p class="small mb-2" data-test="details-seats">
                            {{ selectedEvent.registered_count }} of {{ selectedEvent.capacity }} seats taken
                        </p>
                        <button
                            v-if="!registering"
                            type="button"
                            class="btn btn-brand btn-sm"
                            :disabled="selectedEvent.is_full"
                            @click="registering = true"
                        >
                            {{ selectedEvent.is_full ? 'Event is full' : 'Register' }}
                        </button>

                        <RegistrationPanel
                            v-if="registering"
                            :event="selectedEvent"
                            :api="api"
                            @registered="onRegistered"
                            @close="registering = false"
                        />
                    </div>
                </div>
                <p v-else class="text-body-secondary">Choose an event to see details and register.</p>
            </aside>
        </div>
    </div>
</template>
