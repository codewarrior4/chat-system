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
    <main class="entry">
        <section class="auth-card">
            <ChatBrand />
            <h1>{{ register ? 'Create an account' : 'Sign in' }}</h1>
            <form class="stack" @submit.prevent="submit">
                <label v-if="register">
                    Name
                    <input v-model="credentials.name" required maxlength="100" autocomplete="name">
                </label>
                <label>
                    Email
                    <input v-model.trim="credentials.email" required type="email" autocomplete="email">
                </label>
                <label>
                    Password
                    <input
                        v-model="credentials.password"
                        required
                        type="password"
                        :autocomplete="register ? 'new-password' : 'current-password'"
                    >
                </label>
                <p v-if="error" class="error" role="alert">{{ error }}</p>
                <button class="primary" :disabled="busy">
                    {{ register ? 'Create account' : 'Sign in' }}
                </button>
            </form>
            <button class="text-button" :disabled="busy" @click="switchMode">
                {{ register ? 'Back to sign in' : 'Create an account' }}
            </button>
        </section>
    </main>
</template>

<style scoped>
.entry { min-height: 100dvh; display: grid; place-items: center; padding: 24px; }
.auth-card { width: min(100%, 410px); padding: 32px; background: white; border: 1px solid var(--line); border-radius: 18px; }
.auth-card h1 { margin: 24px 0 18px; }
.auth-card > .text-button { margin-top: 14px; }
</style>
