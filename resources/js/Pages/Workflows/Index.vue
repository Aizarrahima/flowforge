<template>
    <AppLayout title="Workflows">
        <!-- Header -->
        <div class="flex items-center justify-between mb-6">
            <div>
                <h2 class="text-2xl font-bold">Workflows</h2>
                <p class="text-gray-500 text-sm mt-1">Manage and monitor your automated workflows</p>
            </div>
            <Link v-if="auth.isEditor" href="/workflows/create"
                class="px-4 py-2 bg-indigo-600 hover:bg-indigo-500 text-white text-sm font-medium rounded-lg transition-colors">
                + New Workflow
            </Link>
        </div>

        <!-- Filters -->
        <div class="flex gap-3 mb-6">
            <input v-model="search" type="text" placeholder="Search workflows..."
                class="flex-1 bg-gray-900 border border-gray-700 rounded-lg px-4 py-2 text-sm text-white placeholder-gray-500 focus:outline-none focus:border-indigo-500"
                @input="debouncedFetch" />
            <select v-model="statusFilter"
                class="bg-gray-900 border border-gray-700 rounded-lg px-4 py-2 text-sm text-white focus:outline-none focus:border-indigo-500"
                @change="fetchData">
                <option value="">All Status</option>
                <option value="active">Active</option>
                <option value="archived">Archived</option>
            </select>
            <select v-model="triggerFilter"
                class="bg-gray-900 border border-gray-700 rounded-lg px-4 py-2 text-sm text-white focus:outline-none focus:border-indigo-500"
                @change="fetchData">
                <option value="">All Triggers</option>
                <option value="manual">Manual</option>
                <option value="schedule">Schedule</option>
                <option value="webhook">Webhook</option>
            </select>
        </div>

        <!-- Table -->
        <div class="bg-gray-900 border border-gray-800 rounded-xl overflow-hidden">
            <div v-if="loading" class="p-8 text-center text-gray-500">
                Loading workflows...
            </div>

            <div v-else-if="workflows.length === 0" class="p-12 text-center">
                <p class="text-gray-500 mb-4">No workflows found.</p>
                <Link href="/workflows/create" class="text-indigo-400 hover:text-indigo-300 text-sm">
                    Create your first workflow →
                </Link>
            </div>

            <table v-else class="w-full">
                <thead>
                    <tr class="border-b border-gray-800 text-left">
                        <th class="px-6 py-3 text-xs font-medium text-gray-500 uppercase">Name</th>
                        <th class="px-6 py-3 text-xs font-medium text-gray-500 uppercase">Trigger</th>
                        <th class="px-6 py-3 text-xs font-medium text-gray-500 uppercase">Status</th>
                        <th class="px-6 py-3 text-xs font-medium text-gray-500 uppercase">Version</th>
                        <th class="px-6 py-3 text-xs font-medium text-gray-500 uppercase">Created</th>
                        <th class="px-6 py-3 text-xs font-medium text-gray-500 uppercase">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-800">
                    <tr v-for="workflow in workflows" :key="workflow.id" class="hover:bg-gray-800/50 transition-colors">
                        <td class="px-6 py-4">
                            <Link :href="`/workflows/${workflow.id}`"
                                class="font-medium hover:text-indigo-400 transition-colors">
                                {{ workflow.name }}
                            </Link>
                            <p class="text-xs text-gray-500 mt-0.5 truncate max-w-xs">
                                {{ workflow.description || 'No description' }}
                            </p>
                        </td>
                        <td class="px-6 py-4">
                            <span class="text-xs px-2 py-1 rounded-full bg-gray-800 text-gray-300 capitalize">
                                {{ workflow.trigger_type }}
                            </span>
                        </td>
                        <td class="px-6 py-4">
                            <StatusBadge :status="workflow.status" />
                        </td>
                        <td class="px-6 py-4 text-sm text-gray-400">
                            v{{ workflow.current_version }}
                        </td>
                        <td class="px-6 py-4 text-sm text-gray-500">
                            {{ formatDate(workflow.created_at) }}
                        </td>
                        <!-- Actions -->
                        <td class="px-6 py-4">
                            <div class="flex items-center gap-2">
                                <!-- Hanya Admin & Editor yang bisa Run -->
                                <button v-if="auth.isEditor" @click="trigger(workflow.id)"
                                    :disabled="triggering === workflow.id"
                                    class="px-3 py-1 bg-indigo-600 hover:bg-indigo-500 disabled:opacity-50 text-white text-xs rounded-lg transition-colors">
                                    {{ triggering === workflow.id ? 'Running...' : '▶ Run' }}
                                </button>

                                <Link :href="`/workflows/${workflow.id}`"
                                    class="px-3 py-1 bg-gray-700 hover:bg-gray-600 text-white text-xs rounded-lg transition-colors">
                                    View
                                </Link>

                                <!-- Hanya Admin & Editor yang bisa Delete -->
                                <button v-if="auth.isEditor" @click="remove(workflow.id)"
                                    class="px-3 py-1 bg-red-900/50 hover:bg-red-900 text-red-400 text-xs rounded-lg transition-colors">
                                    Delete
                                </button>
                            </div>
                        </td>
                    </tr>
                </tbody>
            </table>

            <!-- Pagination -->
            <div v-if="pagination.last_page > 1"
                class="px-6 py-4 border-t border-gray-800 flex items-center justify-between">
                <p class="text-sm text-gray-500">
                    Showing {{ pagination.from }}–{{ pagination.to }} of {{ pagination.total }}
                </p>
                <div class="flex gap-2">
                    <button v-for="page in pagination.last_page" :key="page" @click="changePage(page)"
                        class="w-8 h-8 text-sm rounded-lg transition-colors" :class="page === pagination.current_page
                            ? 'bg-indigo-600 text-white'
                            : 'bg-gray-800 text-gray-400 hover:bg-gray-700'">
                        {{ page }}
                    </button>
                </div>
            </div>
        </div>
    </AppLayout>
</template>

<script setup>
import { ref, onMounted } from 'vue';
import { Link } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import { useWorkflowStore } from '@/stores/workflow';
import { useAuthStore } from '@/stores/auth';

const auth = useAuthStore();
const store = useWorkflowStore();
const workflows = ref([]);
const pagination = ref({});
const loading = ref(true);
const triggering = ref(null);
const search = ref('');
const statusFilter = ref('');
const triggerFilter = ref('');
const currentPage = ref(1);


let debounceTimer = null;

function debouncedFetch() {
    clearTimeout(debounceTimer);
    debounceTimer = setTimeout(fetchData, 400);
}

async function fetchData() {
    loading.value = true;
    try {
        await store.fetchWorkflows({
            page: currentPage.value,
            search: search.value,
            status: statusFilter.value,
            trigger_type: triggerFilter.value,
        });
        workflows.value = store.workflows;
        pagination.value = store.pagination;
    } finally {
        loading.value = false;
    }
}

async function trigger(id) {
    triggering.value = id;
    try {
        await store.triggerWorkflow(id);
        alert('Workflow triggered successfully!');
    } catch (e) {
        alert('Failed to trigger workflow.');
    } finally {
        triggering.value = null;
    }
}

async function remove(id) {
    if (!confirm('Are you sure you want to delete this workflow?')) return;
    await store.deleteWorkflow(id);
    workflows.value = workflows.value.filter(w => w.id !== id);
}

function changePage(page) {
    currentPage.value = page;
    fetchData();
}

function formatDate(date) {
    return new Date(date).toLocaleDateString();
}

onMounted(fetchData);
</script>
