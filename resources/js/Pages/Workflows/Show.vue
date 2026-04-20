<template>
    <AppLayout :title="workflow?.name || 'Workflow Detail'">
        <div v-if="loading" class="text-center text-gray-500 py-12">
            Loading workflow...
        </div>

        <div v-else-if="!workflow" class="text-center text-gray-500 py-12">
            Workflow not found.
        </div>

        <div v-else class="space-y-6">
            <!-- Header -->
            <div class="flex items-start justify-between">
                <div>
                    <div class="flex items-center gap-3 mb-1">
                        <Link href="/workflows" class="text-gray-500 hover:text-white text-sm">
                            ← Workflows
                        </Link>
                    </div>
                    <h2 class="text-2xl font-bold">{{ workflow.name }}</h2>
                    <p class="text-gray-500 text-sm mt-1">{{ workflow.description || 'No description' }}</p>
                </div>
                <div class="flex items-center gap-3">
                    <span class="text-xs text-gray-500">v{{ workflow.current_version }}</span>
                    <StatusBadge :status="workflow.status" />

                    <!-- Edit button — hanya Admin & Editor -->
                    <Link v-if="auth.isEditor" :href="`/workflows/${props.workflowId}/edit`"
                        class="px-4 py-2 bg-gray-700 hover:bg-gray-600 text-white text-sm font-medium rounded-lg transition-colors">
                        ✏️ Edit
                    </Link>

                    <button v-if="auth.isEditor" @click="triggerWorkflow" :disabled="triggering"
                        class="px-4 py-2 bg-indigo-600 hover:bg-indigo-500 disabled:opacity-50 text-white text-sm font-medium rounded-lg transition-colors">
                        {{ triggering ? 'Running...' : '▶ Run Now' }}
                    </button>
                </div>
            </div>

            <!-- Info Cards -->
            <div class="grid grid-cols-3 gap-4">
                <div class="bg-gray-900 border border-gray-800 rounded-xl p-4">
                    <p class="text-xs text-gray-500 mb-1">Trigger</p>
                    <p class="text-sm font-medium capitalize">{{ workflow.trigger_type }}</p>
                    <p v-if="workflow.cron_expression" class="text-xs text-gray-500 mt-1 font-mono">
                        {{ workflow.cron_expression }}
                    </p>
                </div>
                <div class="bg-gray-900 border border-gray-800 rounded-xl p-4">
                    <p class="text-xs text-gray-500 mb-1">Total Steps</p>
                    <p class="text-sm font-medium">{{ currentDefinition?.steps?.length || 0 }} steps</p>
                </div>
                <div class="bg-gray-900 border border-gray-800 rounded-xl p-4">
                    <p class="text-xs text-gray-500 mb-1">Created</p>
                    <p class="text-sm font-medium">{{ formatDate(workflow.created_at) }}</p>
                </div>
            </div>

            <!-- DAG Visualization -->
            <div class="bg-gray-900 border border-gray-800 rounded-xl p-6">
                <h3 class="font-semibold mb-4">Workflow DAG</h3>
                <div class="overflow-x-auto">
                    <div class="flex gap-8 items-start min-w-max">
                        <div v-for="(group, groupIndex) in parallelGroups" :key="groupIndex"
                            class="flex flex-col gap-3">
                            <div v-for="stepId in group" :key="stepId" class="relative">
                                <!-- Arrow between groups -->
                                <div v-if="groupIndex > 0"
                                    class="absolute -left-8 top-1/2 -translate-y-1/2 text-gray-600 text-lg">
                                    →
                                </div>

                                <!-- Step node -->
                                <div class="w-36 bg-gray-800 border border-gray-700 rounded-lg p-3">
                                    <p class="text-xs font-mono text-indigo-400 mb-1">{{ stepId }}</p>
                                    <p class="text-xs text-gray-500 capitalize">
                                        {{ getStep(stepId)?.type }}
                                    </p>
                                </div>
                            </div>

                            <!-- Parallel label -->
                            <div v-if="group.length > 1" class="text-center">
                                <span class="text-xs text-yellow-600 bg-yellow-900/20 px-2 py-0.5 rounded-full">
                                    parallel
                                </span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Version History -->
            <div class="bg-gray-900 border border-gray-800 rounded-xl">
                <div class="px-6 py-4 border-b border-gray-800">
                    <h3 class="font-semibold">Version History</h3>
                </div>
                <div class="divide-y divide-gray-800">
                    <div v-for="version in workflow.versions" :key="version.id"
                        class="px-6 py-4 flex items-center justify-between">
                        <div>
                            <div class="flex items-center gap-2">
                                <span class="text-sm font-medium">v{{ version.version_number }}</span>
                                <span v-if="version.version_number === workflow.current_version"
                                    class="text-xs bg-indigo-900/50 text-indigo-400 px-2 py-0.5 rounded-full">
                                    current
                                </span>
                            </div>
                            <p class="text-xs text-gray-500 mt-0.5">{{ version.change_notes }}</p>
                            <p class="text-xs text-gray-600 mt-0.5">{{ formatDate(version.created_at) }}</p>
                        </div>
                        <button v-if="version.version_number !== workflow.current_version"
                            @click="rollback(version.version_number)"
                            class="text-xs px-3 py-1.5 bg-gray-700 hover:bg-gray-600 text-white rounded-lg transition-colors">
                            Rollback
                        </button>
                    </div>
                </div>
            </div>

            <!-- Run History -->
            <div class="bg-gray-900 border border-gray-800 rounded-xl">
                <div class="px-6 py-4 border-b border-gray-800">
                    <h3 class="font-semibold">Run History</h3>
                </div>

                <div v-if="runs.length === 0" class="p-8 text-center text-gray-500 text-sm">
                    No runs yet. Click "Run Now" to trigger this workflow.
                </div>

                <div v-else class="divide-y divide-gray-800">
                    <div v-for="run in runs" :key="run.id" class="px-6 py-4">
                        <div class="flex items-center justify-between mb-2">
                            <div class="flex items-center gap-3">
                                <StatusBadge :status="run.status" />
                                <span class="text-xs text-gray-500">{{ formatDate(run.created_at) }}</span>
                                <span class="text-xs text-gray-600">{{ run.duration_ms }}ms</span>
                            </div>
                            <button @click="toggleRunDetail(run.id)" class="text-xs text-gray-500 hover:text-white">
                                {{ expandedRun === run.id ? 'Hide' : 'Show' }} details
                            </button>
                        </div>

                        <!-- Step results -->
                        <div v-if="expandedRun === run.id && run.output" class="mt-3 space-y-2">
                            <div v-for="step in run.output" :key="step.step_id"
                                class="flex items-center gap-3 bg-gray-800 rounded-lg px-3 py-2">
                                <StatusBadge :status="step.status" />
                                <span class="text-xs font-mono text-gray-300">{{ step.step_id }}</span>
                                <span class="text-xs text-gray-500">attempt {{ step.attempts }}</span>
                                <span v-if="step.error" class="text-xs text-red-400 ml-auto truncate max-w-xs">
                                    {{ step.error }}
                                </span>
                            </div>
                        </div>
                    </div>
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
import { useWorkflowStore } from '@/stores/workflow';
import api from '@/lib/axios';
import { useSSE } from '@/composables/useSSE';
import { useAuthStore } from '@/stores/auth';

const props = defineProps({
    workflowId: String,
});

const auth = useAuthStore();
const store = useWorkflowStore();
const loading = ref(true);
const triggering = ref(false);
const expandedRun = ref(null);
const runs = ref([]);

const workflow = computed(() => store.currentWorkflow);

const currentDefinition = computed(() => {
    if (!workflow.value) return null;
    const version = workflow.value.versions?.find(
        v => parseInt(v.version_number) === parseInt(workflow.value.current_version)
    );
    return version?.definition || null;
});

const parallelGroups = computed(() => {
    if (!currentDefinition.value?.steps) return [];

    const steps = currentDefinition.value.steps;
    const inDegree = {};
    const graph = {};

    steps.forEach(step => {
        inDegree[step.id] = 0;
        graph[step.id] = [];
    });

    steps.forEach(step => {
        (step.depends_on || []).forEach(dep => {
            graph[dep].push(step.id);
            inDegree[step.id]++;
        });
    });

    const groups = [];
    const remaining = { ...inDegree };

    while (Object.keys(remaining).length > 0) {
        const ready = Object.keys(remaining).filter(id => remaining[id] === 0);
        if (ready.length === 0) break;
        groups.push(ready);
        ready.forEach(id => {
            delete remaining[id];
            graph[id].forEach(neighbor => {
                if (remaining[neighbor] !== undefined) remaining[neighbor]--;
            });
        });
    }

    return groups;
});

function getStep(id) {
    return currentDefinition.value?.steps?.find(s => s.id === id);
}

function formatDate(date) {
    return new Date(date).toLocaleString();
}

function toggleRunDetail(id) {
    expandedRun.value = expandedRun.value === id ? null : id;
}


// SSE untuk monitor run terbaru
const activeRunId = ref(null);
let sseDisconnect = null;

async function triggerWorkflow() {
    triggering.value = true;
    try {
        const run = await store.triggerWorkflow(props.workflowId);
        runs.value.unshift(run);
        activeRunId.value = run.id;

        // Start SSE untuk monitor run ini
        const { connect, disconnect } = useSSE(
            `/api/stream/runs/${run.id}`,
            (updatedRun) => {
                const index = runs.value.findIndex(r => r.id === updatedRun.id);
                if (index >= 0) {
                    runs.value[index] = updatedRun;
                }
                // Stop SSE kalau sudah selesai
                if (['success', 'failed', 'timeout'].includes(updatedRun.status)) {
                    disconnect();
                    activeRunId.value = null;
                }
            }
        );
        sseDisconnect = disconnect;
        connect();
    } catch (e) {
        alert('Failed to trigger workflow.');
    } finally {
        triggering.value = false;
    }
}

async function rollback(versionNumber) {
    if (!confirm(`Rollback to version ${versionNumber}?`)) return;
    await api.post(`/workflows/${props.workflowId}/rollback`, {
        version_number: versionNumber,
    });
    await store.fetchWorkflow(props.workflowId);
}

onMounted(async () => {
    try {
        await store.fetchWorkflow(props.workflowId);
        const response = await store.fetchRuns(props.workflowId);
        runs.value = store.runs;
    } finally {
        loading.value = false;
    }
});
</script>
