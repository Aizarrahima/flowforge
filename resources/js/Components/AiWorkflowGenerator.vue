<template>
    <div class="bg-gray-900 border border-indigo-800 rounded-xl p-6">
        <!-- Header -->
        <div class="flex items-center gap-3 mb-4">
            <span class="text-2xl">🤖</span>
            <div>
                <h3 class="font-semibold text-indigo-400">AI Workflow Generator</h3>
                <p class="text-xs text-gray-500">Describe your workflow in plain English</p>
            </div>
        </div>

        <!-- Input -->
        <div class="space-y-3">
            <textarea v-model="description"
                placeholder="e.g. When a new order comes in, check inventory, then charge the customer and send a confirmation email at the same time, finally notify the warehouse team"
                rows="3" :disabled="loading"
                class="w-full bg-gray-800 border border-gray-700 rounded-lg px-4 py-3 text-sm text-white placeholder-gray-500 focus:outline-none focus:border-indigo-500 disabled:opacity-50 resize-none" />

            <button @click="generate" :disabled="loading || description.length < 10"
                class="w-full py-2.5 bg-indigo-600 hover:bg-indigo-500 disabled:opacity-50 text-white text-sm font-medium rounded-lg transition-colors flex items-center justify-center gap-2">
                <span v-if="loading" class="animate-spin">⟳</span>
                <span>{{ loading ? 'Generating...' : '✨ Generate Workflow' }}</span>
            </button>
        </div>

        <!-- Error -->
        <div v-if="error" class="mt-3 bg-red-900/30 border border-red-800 rounded-lg px-4 py-3 text-sm text-red-400">
            {{ error }}
        </div>

        <!-- Result Preview -->
        <div v-if="result" class="mt-4 space-y-3">
            <div class="flex items-center justify-between">
                <p class="text-sm font-medium text-green-400">✅ Workflow Generated!</p>
                <button @click="useResult"
                    class="text-xs px-3 py-1.5 bg-green-700 hover:bg-green-600 text-white rounded-lg transition-colors">
                    Use This Workflow
                </button>
            </div>

            <!-- Steps preview -->
            <div class="space-y-2">
                <div v-for="step in result.steps" :key="step.id"
                    class="bg-gray-800 rounded-lg px-3 py-2 flex items-center gap-3">
                    <span class="text-xs px-2 py-0.5 rounded-full bg-indigo-900/50 text-indigo-400 capitalize">
                        {{ step.type }}
                    </span>
                    <span class="text-sm font-mono text-gray-300">{{ step.id }}</span>
                    <span v-if="step.depends_on.length > 0" class="text-xs text-gray-500 ml-auto">
                        depends on: {{ step.depends_on.join(', ') }}
                    </span>
                </div>
            </div>
        </div>
    </div>
</template>

<script setup>
import { ref } from 'vue';
import api from '@/lib/axios';

const emit = defineEmits(['use-definition']);

const description = ref('');
const loading = ref(false);
const error = ref(null);
const result = ref(null);

async function generate() {
    error.value = null;
    result.value = null;
    loading.value = true;

    try {
        const response = await api.post('/ai/generate-workflow', {
            description: description.value,
        });
        result.value = response.data.definition;
    } catch (e) {
        error.value = e.response?.data?.message || 'Failed to generate workflow. Please try again.';
    } finally {
        loading.value = false;
    }
}

function useResult() {
    if (result.value) {
        emit('use-definition', result.value);
        result.value = null;
        description.value = '';
    }
}
</script>
