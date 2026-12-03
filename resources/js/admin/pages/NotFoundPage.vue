<script setup>
import EmptyState from '../components/EmptyState.vue';
import Icon from '../components/Icon.vue';
</script>

<template>
    <div class="card mx-auto max-w-xl">
        <EmptyState icon="search" title="Page not found" message="The page you are looking for does not exist, or you do not have access to it.">
            <RouterLink :to="{ name: 'dashboard' }" class="btn btn-primary"><Icon name="home" :size="17" /> Back to dashboard</RouterLink>
        </EmptyState>
    </div>
</template>
