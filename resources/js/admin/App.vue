<script setup>
import ConfirmDialog from './components/ConfirmDialog.vue';
import PasswordConfirmDialog from './components/PasswordConfirmDialog.vue';
import ToastStack from './components/ToastStack.vue';
</script>

<template>
    <RouterView v-slot="{ Component }">
        <Transition name="fade" mode="out-in">
            <component :is="Component" />
        </Transition>
    </RouterView>
    <ToastStack />
    <ConfirmDialog />
    <PasswordConfirmDialog />
</template>
