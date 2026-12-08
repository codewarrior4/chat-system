<script setup>
import { ref } from 'vue';
import ChatBrand from '../components/ChatBrand.vue';

const props = defineProps({ authenticate: { type: Function, required: true } });
const credentials = ref({ name: '', email: '', password: '' });
const register = ref(false);
const busy = ref(false);
const error = ref('');

function switchMode() {
    register.value = !register.value;
    error.value = '';
}

async function submit() {
    busy.value = true;
    error.value = '';
    const { name, email, password } = credentials.value;

    try {
        if (register.value) await props.authenticate('register', { name, email, password });
        else await props.authenticate('login', { email, password });
    } catch (failure) {
        error.value = failure.message;
    } finally {
        busy.value = false;
    }
}
</script>

<template>
    <main class="grid min-h-dvh place-items-center p-6">
        <section class="w-full max-w-[410px] rounded-2xl border border-chat-line bg-white p-8">
            <ChatBrand />
            <h1 class="mt-6 mb-4 text-2xl font-bold">{{ register ? 'Create an account' : 'Sign in' }}</h1>
            <form class="grid gap-3" @submit.prevent="submit">
                <label class="field-label" v-if="register">
                    Name
                    <input class="field-control" v-model="credentials.name" required maxlength="100" autocomplete="name">
                </label>
                <label class="field-label">
                    Email
                    <input class="field-control" v-model.trim="credentials.email" required type="email" autocomplete="email">
                </label>
                <label class="field-label">
                    Password
                    <input
                        class="field-control"
                        v-model="credentials.password"
                        required
                        type="password"
                        :autocomplete="register ? 'new-password' : 'current-password'"
                    >
                </label>
                <p v-if="error" class="text-sm text-chat-error" role="alert">{{ error }}</p>
                <button class="button-primary" :disabled="busy">
                    {{ register ? 'Create account' : 'Sign in' }}
                </button>
            </form>
            <button class="button-text mt-3" :disabled="busy" @click="switchMode">
                {{ register ? 'Back to sign in' : 'Create an account' }}
            </button>
        </section>
    </main>
</template>
