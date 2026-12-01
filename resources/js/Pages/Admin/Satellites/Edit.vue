<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import TextInput from '@/Components/TextInput.vue';

const props = defineProps({
    satellite: {
        type: Object,
        required: true,
    },
    categories: {
        type: Array,
        required: true,
    }
});

const form = useForm({
    name: props.satellite.name,
    catalog_number: props.satellite.catalog_number,
    category: props.satellite.category || '',
    tle1: props.satellite.tle1,
    tle2: props.satellite.tle2,
});

const submit = () => {
    form.put(route('admin.satellites.update', props.satellite.id));
};
</script>

<template>
    <Head title="Редактирование спутника" />

    <AuthenticatedLayout>
        <template #header>
            <h2 class="font-semibold text-xl text-ink leading-tight">Редактирование спутника: {{ satellite.name }}</h2>
        </template>

        <div class="py-12">
            <div class="max-w-4xl mx-auto sm:px-6 lg:px-8">
                <div class="p-4 sm:p-8 border border-ink bg-paper text-ink shadow-hard">
                    <section class="max-w-xl">
                        <header>
                            <h2 class="text-lg font-medium text-ink">Информация о спутнике</h2>
                            <p class="mt-1 text-sm text-ink-muted">
                                Обновите основные данные и орбитальные параметры (TLE).
                            </p>
                        </header>

                        <form @submit.prevent="submit" class="mt-6 space-y-6">
                            
                            <!-- Name -->
                            <div>
                                <InputLabel for="name" value="Название" />
                                <TextInput
                                    id="name"
                                    type="text"
                                    class="mt-1 block w-full"
                                    v-model="form.name"
                                    required
                                    autofocus
                                />
                                <InputError class="mt-2" :message="form.errors.name" />
                            </div>
                            
                            <!-- Catalog Number (NORAD) -->
                            <div>
                                <InputLabel for="catalog_number" value="Каталожный номер (NORAD ID)" />
                                <TextInput
                                    id="catalog_number"
                                    type="number"
                                    class="mt-1 block w-full"
                                    v-model="form.catalog_number"
                                    required
                                />
                                <InputError class="mt-2" :message="form.errors.catalog_number" />
                            </div>

                            <!-- Category -->
                            <div>
                                <InputLabel for="category" value="Категория" />
                                <select
                                    id="category"
                                    v-model="form.category"
                                    class="mt-1 block w-full border-ink bg-paper text-ink focus:border-ink focus:ring-ink"
                                    required
                                >
                                    <option value="" disabled>Выберите категорию</option>
                                    <option v-for="category in categories" :key="category.name" :value="category.name">
                                        {{ category.name }}
                                    </option>
                                </select>
                                <InputError class="mt-2" :message="form.errors.category" />
                            </div>
                            
                            <!-- TLE Line 1 -->
                            <div>
                                <InputLabel for="tle1" value="Строка TLE 1" />
                                <TextInput
                                    id="tle1"
                                    type="text"
                                    class="mt-1 block w-full font-mono text-sm"
                                    v-model="form.tle1"
                                    required
                                />
                                <InputError class="mt-2" :message="form.errors.tle1" />
                            </div>

                            <!-- TLE Line 2 -->
                            <div>
                                <InputLabel for="tle2" value="Строка TLE 2" />
                                <TextInput
                                    id="tle2"
                                    type="text"
                                    class="mt-1 block w-full font-mono text-sm"
                                    v-model="form.tle2"
                                    required
                                />
                                <InputError class="mt-2" :message="form.errors.tle2" />
                            </div>

                            <div class="flex items-center gap-4">
                                <PrimaryButton :disabled="form.processing">Сохранить</PrimaryButton>
                                
                                <Link 
                                    :href="route('admin.satellites.index')" 
                                    class="inline-flex items-center border border-ink bg-paper px-4 py-2 font-mono font-semibold text-xs text-ink uppercase tracking-widest hover:bg-surface focus:outline-none transition ease-in-out duration-150"
                                >
                                    Отмена
                                </Link>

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
            </div>
        </div>
    </AuthenticatedLayout>
</template>
