<template>
    <AppLayout title="Create Workflow">
        <div class="max-w-2xl">
            <div class="mb-6">
                <h2 class="text-2xl font-bold">Create Workflow</h2>
                <p class="text-gray-500 text-sm mt-1">Define a new automated workflow</p>
            </div>

            <!-- AI Generator -->
            <AiWorkflowGenerator class="mb-6" @use-definition="applyAiDefinition" />

            <form @submit.prevent="submit" class="space-y-6">
                <!-- Basic Info -->
                <div class="bg-gray-900 border border-gray-800 rounded-xl p-6 space-y-4">
                    <h3 class="font-semibold text-gray-300">Basic Information</h3>

                    <div>
                        <label class="block text-sm text-gray-400 mb-1">Workflow Name *</label>
                        <input v-model="form.name" type="text" placeholder="e.g. Process New Order"
                            class="w-full bg-gray-800 border border-gray-700 rounded-lg px-4 py-2 text-sm text-white placeholder-gray-500 focus:outline-none focus:border-indigo-500"
                            required />
                    </div>

                    <div>
                        <label class="block text-sm text-gray-400 mb-1">Description</label>
                        <textarea v-model="form.description" placeholder="What does this workflow do?" rows="3"
                            class="w-full bg-gray-800 border border-gray-700 rounded-lg px-4 py-2 text-sm text-white placeholder-gray-500 focus:outline-none focus:border-indigo-500" />
                    </div>

                    <div>
                        <label class="block text-sm text-gray-400 mb-1">Trigger Type *</label>
                        <select v-model="form.trigger_type"
                            class="w-full bg-gray-800 border border-gray-700 rounded-lg px-4 py-2 text-sm text-white focus:outline-none focus:border-indigo-500">
                            <option value="manual">Manual</option>
                            <option value="schedule">Schedule (Cron)</option>
                            <option value="webhook">Webhook</option>
                        </select>
                    </div>

                    <div v-if="form.trigger_type === 'schedule'">
                        <label class="block text-sm text-gray-400 mb-1">Cron Expression *</label>
                        <input v-model="form.cron_expression" type="text"
                            placeholder="e.g. 0 9 * * 1-5 (weekdays at 9am)"
                            class="w-full bg-gray-800 border border-gray-700 rounded-lg px-4 py-2 text-sm text-white placeholder-gray-500 focus:outline-none focus:border-indigo-500" />
                    </div>
                </div>

                <!-- Steps Definition -->
                <div class="bg-gray-900 border border-gray-800 rounded-xl p-6 space-y-4">
                    <div class="flex items-center justify-between">
                        <h3 class="font-semibold text-gray-300">Workflow Steps</h3>
                        <button type="button" @click="addStep"
                            class="text-xs px-3 py-1.5 bg-indigo-600 hover:bg-indigo-500 text-white rounded-lg transition-colors">
                            + Add Step
                        </button>
                    </div>

                    <div v-for="(step, index) in form.steps" :key="index"
                        class="bg-gray-800 border border-gray-700 rounded-lg p-4 space-y-3">
                        <div class="flex items-center justify-between">
                            <span class="text-sm font-medium text-indigo-400">Step {{ index + 1 }}</span>
                            <button type="button" @click="removeStep(index)"
                                class="text-xs text-red-400 hover:text-red-300">
                                Remove
                            </button>
                        </div>

                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs text-gray-500 mb-1">Step ID *</label>
                                <input v-model="step.id" type="text" placeholder="e.g. send-email"
                                    class="w-full bg-gray-700 border border-gray-600 rounded-lg px-3 py-1.5 text-sm text-white placeholder-gray-500 focus:outline-none focus:border-indigo-500" />
                            </div>
                            <div>
                                <label class="block text-xs text-gray-500 mb-1">Type *</label>
                                <select v-model="step.type"
                                    class="w-full bg-gray-700 border border-gray-600 rounded-lg px-3 py-1.5 text-sm text-white focus:outline-none focus:border-indigo-500">
                                    <option value="http">HTTP Request</option>
                                    <option value="script">Script</option>
                                    <option value="delay">Delay</option>
                                    <option value="condition">Condition</option>
                                </select>
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs text-gray-500 mb-1">Depends On (comma separated IDs)</label>
                            <input v-model="step.depends_on_raw" type="text" placeholder="e.g. step-1, step-2"
                                class="w-full bg-gray-700 border border-gray-600 rounded-lg px-3 py-1.5 text-sm text-white placeholder-gray-500 focus:outline-none focus:border-indigo-500" />
                        </div>

                        <!-- Config per type -->
                        <div v-if="step.type === 'http'" class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs text-gray-500 mb-1">Method</label>
                                <select v-model="step.config.method"
                                    class="w-full bg-gray-700 border border-gray-600 rounded-lg px-3 py-1.5 text-sm text-white focus:outline-none focus:border-indigo-500">
                                    <option>GET</option>
                                    <option>POST</option>
                                    <option>PUT</option>
                                    <option>DELETE</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs text-gray-500 mb-1">URL</label>
                                <input v-model="step.config.url" type="text" placeholder="https://api.example.com"
                                    class="w-full bg-gray-700 border border-gray-600 rounded-lg px-3 py-1.5 text-sm text-white placeholder-gray-500 focus:outline-none focus:border-indigo-500" />
                            </div>
                        </div>

                        <div v-if="step.type === 'script'">
                            <label class="block text-xs text-gray-500 mb-1">Command</label>
                            <input v-model="step.config.command" type="text" placeholder="e.g. python script.py"
                                class="w-full bg-gray-700 border border-gray-600 rounded-lg px-3 py-1.5 text-sm text-white placeholder-gray-500 focus:outline-none focus:border-indigo-500" />
                        </div>

                        <div v-if="step.type === 'delay'">
                            <label class="block text-xs text-gray-500 mb-1">Delay (seconds)</label>
                            <input v-model.number="step.config.seconds" type="number" min="0" placeholder="5"
                                class="w-full bg-gray-700 border border-gray-600 rounded-lg px-3 py-1.5 text-sm text-white placeholder-gray-500 focus:outline-none focus:border-indigo-500" />
                        </div>

                        <div v-if="step.type === 'condition'" class="space-y-2">
                            <div>
                                <label class="block text-xs text-gray-500 mb-1">Expression</label>
                                <input v-model="step.config.expression" type="text"
                                    placeholder="e.g. true, false, value == expected"
                                    class="w-full bg-gray-700 border border-gray-600 rounded-lg px-3 py-1.5 text-sm text-white placeholder-gray-500 focus:outline-none focus:border-indigo-500" />
                            </div>
                            <div class="grid grid-cols-2 gap-3">
                                <div>
                                    <label class="block text-xs text-gray-500 mb-1">On True (step ID)</label>
                                    <input v-model="step.config.on_true" type="text" placeholder="step-id-if-true"
                                        class="w-full bg-gray-700 border border-gray-600 rounded-lg px-3 py-1.5 text-sm text-white placeholder-gray-500 focus:outline-none focus:border-indigo-500" />
                                </div>
                                <div>
                                    <label class="block text-xs text-gray-500 mb-1">On False (step ID)</label>
                                    <input v-model="step.config.on_false" type="text" placeholder="step-id-if-false"
                                        class="w-full bg-gray-700 border border-gray-600 rounded-lg px-3 py-1.5 text-sm text-white placeholder-gray-500 focus:outline-none focus:border-indigo-500" />
                                </div>
                            </div>
                        </div>
                    </div>

                    <p v-if="form.steps.length === 0" class="text-sm text-gray-500 text-center py-4">
                        No steps yet. Click "Add Step" to get started.
                    </p>
                </div>

                <!-- Error -->
                <div v-if="error" class="bg-red-900/30 border border-red-800 rounded-lg px-4 py-3 text-sm text-red-400">
                    {{ error }}
                </div>

                <!-- Submit -->
                <div class="flex gap-3">
                    <button type="submit" :disabled="submitting"
                        class="px-6 py-2 bg-indigo-600 hover:bg-indigo-500 disabled:opacity-50 text-white text-sm font-medium rounded-lg transition-colors">
                        {{ submitting ? 'Creating...' : 'Create Workflow' }}
                    </button>
                    <Link href="/workflows"
                        class="px-6 py-2 bg-gray-800 hover:bg-gray-700 text-white text-sm font-medium rounded-lg transition-colors">
                        Cancel
                    </Link>
                </div>
            </form>
        </div>
    </AppLayout>
</template>

<script setup>
import { ref } from 'vue';
import { Link, router } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import { useWorkflowStore } from '@/stores/workflow';
import AiWorkflowGenerator from '@/Components/AiWorkflowGenerator.vue';

const store = useWorkflowStore();
const submitting = ref(false);
const error = ref(null);

const form = ref({
    name: '',
    description: '',
    trigger_type: 'manual',
    cron_expression: '',
    steps: [],
});

function addStep() {
    form.value.steps.push({
        id: '',
        type: 'http',
        depends_on_raw: '',
        config: { method: 'GET', url: '' },
    });
}

function removeStep(index) {
    form.value.steps.splice(index, 1);
}

async function submit() {
    error.value = null;
    submitting.value = true;

    try {
        const definition = {
            steps: form.value.steps.map(step => ({
                id: step.id,
                type: step.type,
                depends_on: step.depends_on_raw
                    ? step.depends_on_raw.split(',').map(s => s.trim()).filter(Boolean)
                    : [],
                config: step.config,
            }))
        };

        await store.createWorkflow({
            name: form.value.name,
            description: form.value.description,
            trigger_type: form.value.trigger_type,
            cron_expression: form.value.cron_expression || null,
            definition,
        });

        router.visit('/workflows');
    } catch (e) {
        error.value = e.response?.data?.message || 'Failed to create workflow.';
    } finally {
        submitting.value = false;
    }
}

function applyAiDefinition(definition) {
    form.value.steps = definition.steps.map(step => ({
        id: step.id,
        type: step.type,
        depends_on_raw: step.depends_on.join(', '),
        config: step.config,
    }));
}
</script>
