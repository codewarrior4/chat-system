<script setup>
import { ref } from 'vue';
import { useSession } from './composables/useSession.js';
import ChatPage from './pages/ChatPage.vue';
import SignInPage from './pages/SignInPage.vue';

defineProps({ reverb: { type: Object, required: true } });

const { session, api, authenticate, logout } = useSession();
const logoutError = ref('');

async function signOut() {
    logoutError.value = '';
    try {
        await logout();
    } catch (failure) {
        if (session.value) logoutError.value = failure.message;
    }
}
</script>

<template>
    <SignInPage v-if="!session" :authenticate="authenticate" />
    <ChatPage
        v-else
        :api="api"
        :reverb="reverb"
        :user="session.user"
        :logout-error="logoutError"
        @sign-out="signOut"
    />
</template>
