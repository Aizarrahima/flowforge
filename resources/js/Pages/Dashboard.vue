<template>
    <AppLayout title="Dashboard">
        <!-- Health Panel -->
        <div class="grid grid-cols-4 gap-6 mb-8">
            <div v-for="stat in stats" :key="stat.label" class="bg-gray-900 border border-gray-800 rounded-xl p-6">
                <p class="text-sm text-gray-500 mb-1">{{ stat.label }}</p>
                <p class="text-3xl font-bold" :class="stat.color">{{ stat.value }}</p>
                <p class="text-xs text-gray-600 mt-1">{{ stat.sub }}</p>
            </div>
        </div>

        <!-- Recent Runs -->
        <div class="bg-gray-900 border border-gray-800 rounded-xl">
            <div class="px-6 py-4 border-b border-gray-800 flex items-center justify-between">
                <h2 class="font-semibold">Recent Runs</h2>
                <Link href="/workflows" class="text-sm text-indigo-400 hover:text-indigo-300">
                    View all workflows →
                </Link>
            </div>

            <div v-if="loading" class="p-8 text-center text-gray-500">
                Loading...
            </div>

            <div v-else-if="recentRuns.length === 0" class="p-8 text-center text-gray-500">
                No runs yet. Trigger a workflow to get started!
            </div>

            <div v-else class="divide-y divide-gray-800">
                <div v-for="run in recentRuns" :key="run.id" class="px-6 py-4 flex items-center gap-4">
                    <StatusBadge :status="run.status" />
                    <div class="flex-1 min-w-0">
                        <p class="text-sm font-medium truncate">{{ run.workflow?.name }}</p>
                        <p class="text-xs text-gray-500">{{ formatDate(run.created_at) }}</p>
                    </div>
                    <span class="text-xs text-gray-500">{{ run.duration_ms }}ms</span>
                </div>
            </div>
        </div>
    </AppLayout>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue';
import { Link } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import api from '@/lib/axios';
import { useSSE } from '@/composables/useSSE';

const loading = ref(true);
const recentRuns = ref([]);
const healthData = ref({
    active_runs: 0,
    success_count: 0,
    failed_count: 0,
    avg_duration_ms: 0,
    total_runs: 0,
});

const stats = computed(() => [
    {
        label: 'Active Runs',
        value: healthData.value.active_runs,
        color: 'text-blue-400',
        sub: 'Currently running'
    },
    {
        label: 'Success (24h)',
        value: healthData.value.success_count,
        color: 'text-green-400',
        sub: 'Completed successfully'
    },
    {
        label: 'Failed (24h)',
        value: healthData.value.failed_count,
        color: 'text-red-400',
        sub: 'Needs attention'
    },
    {
        label: 'Avg Duration',
        value: healthData.value.avg_duration_ms + 'ms',
        color: 'text-indigo-400',
        sub: 'Last 24 hours'
    },
]);

function formatDate(date) {
    return new Date(date).toLocaleString();
}

const { connect, disconnect } = useSSE('/api/stream/runs', (data) => {
    // Update recent runs secara real-time
    if (Array.isArray(data)) {
        data.forEach(newRun => {
            const index = recentRuns.value.findIndex(r => r.id === newRun.id);
            if (index >= 0) {
                recentRuns.value[index] = newRun;
            } else {
                recentRuns.value.unshift(newRun);
                recentRuns.value = recentRuns.value.slice(0, 10);
            }
        });
    }
});

onMounted(async () => {
    try {
        const response = await api.get('/dashboard/health');
        healthData.value = response.data.health;
        recentRuns.value = response.data.recent_runs;
    } catch (e) {
        console.error(e);
    } finally {
        loading.value = false;
        connect(); // Start SSE
    }
});
</script>
