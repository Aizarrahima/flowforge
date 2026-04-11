<template>
    <span class="inline-flex items-center gap-1 px-2 py-1 rounded-full text-xs font-medium"
        :class="styles[status] || styles.default">
        <span class="w-1.5 h-1.5 rounded-full" :class="dotStyles[status] || dotStyles.default"></span>
        {{ status }}
    </span>
</template>

<script setup>
defineProps({
    status: {
        type: String,
        required: true
    }
});

const styles = {
    success: 'bg-green-900/50 text-green-400',
    failed: 'bg-red-900/50 text-red-400',
    running: 'bg-blue-900/50 text-blue-400',
    pending: 'bg-yellow-900/50 text-yellow-400',
    timeout: 'bg-orange-900/50 text-orange-400',
    default: 'bg-gray-800 text-gray-400',
};

const dotStyles = {
    success: 'bg-green-400',
    failed: 'bg-red-400',
    running: 'bg-blue-400 animate-pulse',
    pending: 'bg-yellow-400',
    timeout: 'bg-orange-400',
    default: 'bg-gray-400',
};
</script>
