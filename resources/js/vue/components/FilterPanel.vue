<script setup>
/**
 * Search / category / availability filters.
 * Works on a local copy and emits a NEW filters object; it never mutates the prop.
 */
import { onBeforeUnmount, reactive, watch } from 'vue';

const props = defineProps({
    modelValue: {
        type: Object,
        required: true,
    },
    categories: {
        type: Array,
        default: () => [],
    },
    debounce: {
        type: Number,
        default: 350,
    },
});

const emit = defineEmits(['update:modelValue']);

const local = reactive({ q: '', category: '', availability: '' });

watch(
    () => props.modelValue,
    (value) => {
        local.q = value.q ?? '';
        local.category = value.category ?? '';
        local.availability = value.availability ?? '';
    },
    { immediate: true, deep: true },
);

let timer = null;

function emitNow() {
    clearTimeout(timer);
    emit('update:modelValue', {
        q: local.q.trim(),
        category: local.category,
        availability: local.availability,
        page: 1,
    });
}

function onSearchInput() {
    clearTimeout(timer);
    timer = setTimeout(emitNow, props.debounce);
}

function reset() {
    local.q = '';
    local.category = '';
    local.availability = '';
    emitNow();
}

onBeforeUnmount(() => clearTimeout(timer));
</script>

<template>
    <form class="row g-2 align-items-end mb-3" role="search" @submit.prevent="emitNow">
        <div class="col-md-5">
            <label for="explorer-q" class="form-label">Search title or venue</label>
            <input
                id="explorer-q"
                v-model="local.q"
                type="search"
                maxlength="100"
                class="form-control"
                data-test="q"
                @input="onSearchInput"
            >
        </div>
        <div class="col-sm-6 col-md-3">
            <label for="explorer-category" class="form-label">Category</label>
            <select id="explorer-category" v-model="local.category" class="form-select" data-test="category" @change="emitNow">
                <option value="">All categories</option>
                <option v-for="category in props.categories" :key="category" :value="category">{{ category }}</option>
            </select>
        </div>
        <div class="col-sm-6 col-md-2">
            <label for="explorer-availability" class="form-label">Seats</label>
            <select id="explorer-availability" v-model="local.availability" class="form-select" data-test="availability" @change="emitNow">
                <option value="">Any</option>
                <option value="available">Seats left</option>
                <option value="full">Full</option>
            </select>
        </div>
        <div class="col-md-2 d-flex gap-2">
            <button type="submit" class="btn btn-outline-success flex-fill">Search</button>
            <button type="button" class="btn btn-outline-secondary" @click="reset">Reset</button>
        </div>
    </form>
</template>
