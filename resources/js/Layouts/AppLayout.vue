<template>
    <div class="min-h-screen bg-gray-950 text-white">
        <!-- Sidebar -->
        <aside class="fixed inset-y-0 left-0 w-64 bg-gray-900 border-r border-gray-800 flex flex-col">
            <!-- Logo -->
            <div class="h-16 flex items-center px-6 border-b border-gray-800">
                <span class="text-xl font-bold text-indigo-400">⚡ FlowForge</span>
            </div>

            <!-- Nav -->
            <nav class="flex-1 px-4 py-6 space-y-1">
                <Link href="/dashboard"
                    class="flex items-center gap-3 px-3 py-2 rounded-lg text-sm font-medium transition-colors"
                    :class="isActive('/dashboard') ? 'bg-indigo-600 text-white' : 'text-gray-400 hover:bg-gray-800 hover:text-white'">
                    <span>🏠</span> Dashboard
                </Link>
                <Link href="/workflows"
                    class="flex items-center gap-3 px-3 py-2 rounded-lg text-sm font-medium transition-colors"
                    :class="isActive('/workflows') ? 'bg-indigo-600 text-white' : 'text-gray-400 hover:bg-gray-800 hover:text-white'">
                    <span>⚙️</span> Workflows
                </Link>
            </nav>

            <!-- User info -->
            <div class="p-4 border-t border-gray-800">
                <div class="flex items-center gap-3 mb-3">
                    <div class="w-8 h-8 rounded-full bg-indigo-600 flex items-center justify-center text-sm font-bold">
                        {{ user?.name?.charAt(0) }}
                    </div>
                    <div class="flex-1 min-w-0">
                        <p class="text-sm font-medium truncate">{{ user?.name }}</p>
                        <p class="text-xs text-gray-500 capitalize">{{ user?.role }}</p>
                    </div>
                </div>
                <button @click="handleLogout"
                    class="w-full text-left px-3 py-2 text-sm text-gray-400 hover:text-white hover:bg-gray-800 rounded-lg transition-colors">
                    🚪 Logout
                </button>
            </div>
        </aside>

        <!-- Main content -->
        <main class="ml-64 min-h-screen">
            <!-- Top bar -->
            <header class="h-16 bg-gray-900 border-b border-gray-800 flex items-center px-8">
                <h1 class="text-lg font-semibold">{{ title }}</h1>
            </header>

            <!-- Page content -->
            <div class="p-8">
                <slot />
            </div>
        </main>
    </div>
</template>

<script setup>
import { Link, router } from '@inertiajs/vue3';
import { useAuthStore } from '@/stores/auth';
import { computed } from 'vue';

const props = defineProps({
    title: {
        type: String,
        default: 'FlowForge'
    }
});

const auth = useAuthStore();
const user = computed(() => auth.user);

function isActive(path) {
    return window.location.pathname.startsWith(path);
}

async function handleLogout() {
    await auth.logout();
    router.post(route('logout')); // destroys the web session, then redirects to /login
}
</script>
