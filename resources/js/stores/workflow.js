import { defineStore } from 'pinia';
import { ref } from 'vue';
import api from '@/lib/axios';

export const useWorkflowStore = defineStore('workflow', () => {
    const workflows = ref([]);
    const currentWorkflow = ref(null);
    const runs = ref([]);
    const pagination = ref({});
    const loading = ref(false);

    async function fetchWorkflows(params = {}) {
        loading.value = true;
        try {
            const response = await api.get('/workflows', { params });
            workflows.value = response.data.data;
            pagination.value = response.data;
        } finally {
            loading.value = false;
        }
    }

    async function fetchWorkflow(id) {
        loading.value = true;
        try {
            const response = await api.get(`/workflows/${id}`);
            currentWorkflow.value = response.data;
        } finally {
            loading.value = false;
        }
    }

    async function createWorkflow(data) {
        const response = await api.post('/workflows', data);
        workflows.value.unshift(response.data.workflow);
        return response.data.workflow;
    }

    async function triggerWorkflow(id) {
        const response = await api.post(`/workflows/${id}/trigger`);
        return response.data.run;
    }

    async function fetchRuns(workflowId, params = {}) {
        const response = await api.get(`/workflows/${workflowId}/runs`, { params });
        runs.value = response.data.data;
        return response.data;
    }

    async function deleteWorkflow(id) {
        await api.delete(`/workflows/${id}`);
        workflows.value = workflows.value.filter(w => w.id !== id);
    }

    return {
        workflows,
        currentWorkflow,
        runs,
        pagination,
        loading,
        fetchWorkflows,
        fetchWorkflow,
        createWorkflow,
        triggerWorkflow,
        fetchRuns,
        deleteWorkflow,
    };
});
