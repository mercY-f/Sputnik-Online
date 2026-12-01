<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head } from '@inertiajs/vue3';
</script>

<template>
    <Head title="Сводка" />

    <AuthenticatedLayout>
        <template #header>
            <h2
                class="text-xl font-semibold leading-tight text-ink"
            >
                Сводка
            </h2>
        </template>

        <div class="py-12">
            <div class="mx-auto max-w-7xl sm:px-6 lg:px-8">
                <div
                    class="overflow-hidden border border-ink bg-paper text-ink shadow-hard"
                >
                    <div class="p-6 text-ink">
                        Вы вошли в систему.
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
