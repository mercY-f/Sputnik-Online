<script setup>
import { ref, computed, watch, onBeforeUnmount } from 'vue';
import axios from 'axios';
import { Head, useForm, router } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import TextInput from '@/Components/TextInput.vue';

defineProps({
    rules: {
        type: Array,
        required: true,
    },
    satellites: {
        type: Array,
        default: () => [],
    },
});

const form = useForm({
    satellite_id: '',
    latitude: '',
    longitude: '',
    radius_km: 100,
});

// --- Satellite search (1-bit combobox over /api/satellites?search=) ---
const satelliteQuery = ref('');
const satelliteResults = ref([]);
const searching = ref(false);
const showResults = ref(false);
const selectedSatellite = ref(null);
const selectionError = ref('');
let searchTimer = null;
let requestSeq = 0;

const canSearch = computed(() => {
    const q = satelliteQuery.value.trim();
    if (!q) {
        return false;
    }
    // Любые цифры — это NORAD ID, искать можно сразу.
    if (/^\d+$/.test(q)) {
        return true;
    }
    return q.length >= 2;
});

const runSearch = async () => {
    const q = satelliteQuery.value.trim();
    if (!canSearch.value) {
        satelliteResults.value = [];
        showResults.value = false;
        return;
    }
    const seq = ++requestSeq;
    searching.value = true;
    try {
        const { data } = await axios.get('/api/satellites', {
            params: { search: q },
        });
        if (seq !== requestSeq) {
            return;
        }
        satelliteResults.value = Array.isArray(data) ? data.slice(0, 25) : [];
        showResults.value = satelliteResults.value.length > 0;
    } catch (error) {
        if (seq === requestSeq) {
            satelliteResults.value = [];
            showResults.value = false;
        }
    } finally {
        if (seq === requestSeq) {
            searching.value = false;
        }
    }
};

watch(satelliteQuery, () => {
    if (searchTimer) {
        clearTimeout(searchTimer);
    }
    searchTimer = setTimeout(runSearch, 250);
});

onBeforeUnmount(() => {
    if (searchTimer) {
        clearTimeout(searchTimer);
    }
});

const chooseSatellite = (satellite) => {
    selectedSatellite.value = {
        id: satellite.id,
        name: satellite.name,
        catalog_number: satellite.catalog_number,
    };
    form.satellite_id = satellite.id;
    satelliteQuery.value = '';
    satelliteResults.value = [];
    showResults.value = false;
    selectionError.value = '';
    form.clearErrors('satellite_id');
};

const clearSatellite = () => {
    selectedSatellite.value = null;
    form.satellite_id = '';
    satelliteQuery.value = '';
    satelliteResults.value = [];
};

const submit = () => {
    if (!form.satellite_id) {
        selectionError.value = 'Выберите спутник из результатов поиска';
        showResults.value = false;
        return;
    }
    selectionError.value = '';
    form.post(route('alert-rules.store'), {
        preserveScroll: true,
        onSuccess: () => {
            form.reset();
            selectedSatellite.value = null;
            satelliteQuery.value = '';
        },
    });
};

const deleteRule = (id) => {
    if (confirm('Вы уверены, что хотите удалить это правило?')) {
        router.delete(route('alert-rules.destroy', id), {
            preserveScroll: true,
        });
    }
};

const toggleRule = (rule) => {
    router.put(route('alert-rules.update', rule.id), {
        satellite_id: rule.satellite_id,
        latitude: rule.latitude,
        longitude: rule.longitude,
        radius_km: rule.radius_km,
        is_active: !rule.is_active,
    }, {
        preserveScroll: true,
    });
};

// Help function: Get current location
const getCurrentLocation = () => {
    if (navigator.geolocation) {
        navigator.geolocation.getCurrentPosition(
            (position) => {
                form.latitude = position.coords.latitude.toFixed(6);
                form.longitude = position.coords.longitude.toFixed(6);
            },
            (error) => {
                alert('Не удалось получить ваше местоположение. Убедитесь, что вы дали разрешение.');
            }
        );
    } else {
        alert('Геолокация не поддерживается вашим браузером.');
    }
};
</script>

<template>
    <Head title="Географические Уведомления" />

    <AuthenticatedLayout>
        <template #header>
            <h2 class="text-xl font-semibold leading-tight text-ink">
                Мои уведомления о спутниках
            </h2>
        </template>

        <div class="py-12">
            <div class="mx-auto max-w-7xl space-y-6 sm:px-6 lg:px-8">

                <!-- Information Card -->
                <div class="border border-ink bg-surface text-ink p-6 sm:p-8 flex items-start gap-4">
                    <div class="text-ink">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-8 h-8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M14.857 17.082a23.848 23.848 0 005.454-1.31A8.967 8.967 0 0118 9.75v-.7V9A6 6 0 006 9v.75a8.967 8.967 0 01-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 01-5.714 0m5.714 0a3 3 0 11-5.714 0" />
                        </svg>
                    </div>
                    <div>
                        <h3 class="text-lg font-medium text-ink">Система гео-оповещений Telegram</h3>
                        <p class="mt-1 text-sm text-ink-muted">
                            Здесь вы можете настроить правила, чтобы наш робот присылал вам уведомления в Telegram, когда выбранный спутник будет пролетать над указанными вами координатами (в заданном радиусе).
                            Широту и долготу можно указать вручную, либо нажать кнопку для авто-определения. Убедитесь, что вы привязали свой Telegram аккаунт в настройках профиля.
                        </p>
                    </div>
                </div>

                <!-- Create Form -->
                <div class="border border-ink bg-paper p-4 text-ink shadow-hard sm:p-8">
                    <section>
                        <header>
                            <h2 class="text-lg font-medium text-ink">Добавить новое правило</h2>
                            <p class="mt-1 text-sm text-ink-muted">Выберите спутник и укажите зону наблюдения.</p>
                        </header>

                        <form @submit.prevent="submit" class="mt-6 space-y-6 max-w-xl">
                            <div>
                                <InputLabel for="satellite_id" value="Спутник" />

                                <!-- Selected satellite -->
                                <div
                                    v-if="selectedSatellite"
                                    class="mt-1 flex items-center justify-between border border-ink bg-surface px-3 py-2"
                                >
                                    <span class="text-sm text-ink">
                                        {{ selectedSatellite.name }}
                                        <span class="text-ink-muted">(NORAD: {{ selectedSatellite.catalog_number }})</span>
                                    </span>
                                    <button
                                        type="button"
                                        @click="clearSatellite"
                                        class="ml-4 text-ink hover:text-ink-muted"
                                        title="Сбросить выбор"
                                        aria-label="Сбросить выбор спутника"
                                    >
                                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-4 h-4">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                                        </svg>
                                    </button>
                                </div>

                                <!-- Search input -->
                                <div v-else class="relative mt-1">
                                    <TextInput
                                        id="satellite_id"
                                        type="text"
                                        class="block w-full"
                                        v-model="satelliteQuery"
                                        placeholder="Название или NORAD ID"
                                        autocomplete="off"
                                        @focus="showResults = satelliteResults.length > 0"
                                    />

                                    <p v-if="searching" class="mt-1 text-xs text-ink-muted">Поиск...</p>
                                    <p
                                        v-else-if="satelliteQuery.trim() && !canSearch"
                                        class="mt-1 text-xs text-ink-muted"
                                    >
                                        Введите минимум 2 символа названия или номер NORAD.
                                    </p>

                                    <ul
                                        v-if="showResults"
                                        class="absolute z-20 mt-1 max-h-64 w-full overflow-y-auto border border-ink bg-paper shadow-hard"
                                        role="listbox"
                                    >
                                        <li v-for="satellite in satelliteResults" :key="satellite.id">
                                            <button
                                                type="button"
                                                class="flex w-full items-center justify-between gap-3 px-3 py-2 text-left text-sm text-ink hover:bg-surface"
                                                @click="chooseSatellite(satellite)"
                                            >
                                                <span>{{ satellite.name }}</span>
                                                <span class="font-mono text-xs text-ink-muted">NORAD {{ satellite.catalog_number }}</span>
                                            </button>
                                        </li>
                                    </ul>
                                </div>

                                <p v-if="selectionError" class="mt-2 text-sm text-ink">
                                    {{ selectionError }}
                                </p>
                                <InputError class="mt-2" :message="form.errors.satellite_id" />
                            </div>

                            <div class="grid grid-cols-2 gap-4">
                                <div>
                                    <InputLabel for="latitude" value="Широта (Lat)" />
                                    <TextInput
                                        id="latitude"
                                        type="number"
                                        step="0.000001"
                                        class="mt-1 block w-full"
                                        v-model="form.latitude"
                                        required
                                    />
                                    <InputError class="mt-2" :message="form.errors.latitude" />
                                </div>
                                <div>
                                    <InputLabel for="longitude" value="Долгота (Lng)" />
                                    <TextInput
                                        id="longitude"
                                        type="number"
                                        step="0.000001"
                                        class="mt-1 block w-full"
                                        v-model="form.longitude"
                                        required
                                    />
                                    <InputError class="mt-2" :message="form.errors.longitude" />
                                </div>
                            </div>

                            <button type="button" @click="getCurrentLocation" class="text-sm text-ink underline hover:text-ink-muted flex items-center gap-1">
                                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-4 h-4">
                                  <path stroke-linecap="round" stroke-linejoin="round" d="M15 10.5a3 3 0 11-6 0 3 3 0 016 0z" />
                                  <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1115 0z" />
                                </svg>
                                Определить мои координаты
                            </button>

                            <div>
                                <InputLabel for="radius_km" value="Радиус зоны (км)" />
                                <div class="flex items-center gap-4 mt-1">
                                    <input
                                        type="range"
                                        id="radius_km"
                                        min="10"
                                        max="15000"
                                        step="100"
                                        v-model="form.radius_km"
                                        class="w-full h-2 bg-surface border border-ink accent-ink appearance-none cursor-pointer"
                                    >
                                    <span class="text-ink font-medium whitespace-nowrap w-16 text-right">{{ form.radius_km }} км</span>
                                </div>
                                <InputError class="mt-2" :message="form.errors.radius_km" />
                            </div>

                            <div class="flex items-center gap-4">
                                <PrimaryButton :disabled="form.processing">Сохранить правило</PrimaryButton>

                                <Transition
                                    enter-active-class="transition ease-in-out"
                                    enter-from-class="opacity-0"
                                    leave-active-class="transition ease-in-out"
                                    leave-to-class="opacity-0"
                                >
                                    <p v-if="form.recentlySuccessful" class="text-sm text-ink-muted">Сохранено.</p>
                                </Transition>
                            </div>
                        </form>
                    </section>
                </div>

                <!-- Existing Rules List -->
                <div class="border border-ink bg-paper p-4 text-ink shadow-hard sm:p-8">
                    <section>
                        <header class="flex justify-between items-center mb-6">
                            <div>
                                <h2 class="text-lg font-medium text-ink">Ваши активные правила</h2>
                                <p class="mt-1 text-sm text-ink-muted">Список спутников, за которыми вы следите.</p>
                            </div>
                        </header>

                        <div v-if="rules.length === 0" class="text-ink-muted text-center py-8 bg-surface border border-dashed border-ink">
                            У вас пока нет созданных правил для уведомлений.
                        </div>

                        <div v-else class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div v-for="rule in rules" :key="rule.id"
                                class="border p-4 relative"
                                :class="rule.is_active ? 'border-ink bg-paper' : 'border-ink bg-surface'"
                            >
                                <div class="absolute top-4 right-4 flex items-center gap-3">
                                    <button
                                        @click="toggleRule(rule)"
                                        :class="rule.is_active ? 'text-ink' : 'text-ink-muted'"
                                        class="hover:opacity-75 transition"
                                        :title="rule.is_active ? 'Отключить' : 'Включить'"
                                    >
                                        <svg v-if="rule.is_active" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-6 h-6">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M14.25 9v6m-4.5 0V9M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                        </svg>
                                        <svg v-else xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-6 h-6">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M15.91 11.672a.375.375 0 010 .656l-5.603 3.113a.375.375 0 01-.557-.328V8.887c0-.286.307-.466.557-.327l5.603 3.112z" />
                                        </svg>
                                    </button>
                                    <button @click="deleteRule(rule.id)" class="text-ink hover:text-ink-muted transition" title="Удалить">
                                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-5 h-5">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M14.74 9l-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 01-2.244 2.077H8.084a2.25 2.25 0 01-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 00-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 013.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 00-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 00-7.5 0" />
                                        </svg>
                                    </button>
                                </div>

                                <h3 class="font-bold text-ink flex items-center gap-2" :class="{ 'opacity-50': !rule.is_active }">
                                    {{ rule.satellite.name }}
                                </h3>
                                <div class="mt-2 text-sm text-ink-muted space-y-1" :class="{ 'opacity-50': !rule.is_active }">
                                    <p><strong>NORAD:</strong> {{ rule.satellite.catalog_number }}</p>
                                    <p><strong>Координаты:</strong> {{ rule.latitude }}, {{ rule.longitude }}</p>
                                    <p><strong>Радиус:</strong> {{ rule.radius_km }} км</p>
                                </div>

                                <div class="mt-3 inline-block border border-ink px-2 py-0.5 font-mono text-xs uppercase"
                                    :class="rule.is_active ? 'bg-ink text-paper' : 'bg-surface text-ink-muted'">
                                    {{ rule.is_active ? 'Активно' : 'На паузе' }}
                                </div>
                            </div>
                        </div>
                    </section>
                </div>

            </div>
        </div>
    </AuthenticatedLayout>
</template>
