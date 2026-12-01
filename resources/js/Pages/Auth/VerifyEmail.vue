<script setup>
import { computed } from 'vue';
import GuestLayout from '@/Layouts/GuestLayout.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';

const props = defineProps({
    status: {
        type: String,
    },
});

const form = useForm({});

const submit = () => {
    form.post(route('verification.send'));
};

const verificationLinkSent = computed(
    () => props.status === 'verification-link-sent',
);
</script>

<template>
    <GuestLayout>
        <Head title="Подтверждение почты" />

        <div class="mb-4 text-sm text-ink-muted">
            Спасибо за регистрацию! Чтобы начать работу, подтвердите адрес
            электронной почты по ссылке из письма. Если письмо не пришло,
            мы отправим его повторно.
        </div>

        <div
            class="mb-4 border-l-2 border-ink pl-2 font-mono text-xs text-ink"
            v-if="verificationLinkSent"
        >
            Новое письмо со ссылкой для подтверждения отправлено на адрес,
            указанный при регистрации.
        </div>

        <form @submit.prevent="submit">
            <div class="mt-4 flex items-center justify-between">
                <PrimaryButton
                    :class="{ 'opacity-25': form.processing }"
                    :disabled="form.processing"
                >
                    Отправить письмо повторно
                </PrimaryButton>

                <Link
                    :href="route('logout')"
                    method="post"
                    as="button"
                    class="text-sm text-ink-muted underline underline-offset-2 hover:text-ink focus:outline-none"
                    >Выйти</Link
                >
            </div>
        </form>
    </GuestLayout>
</template>
