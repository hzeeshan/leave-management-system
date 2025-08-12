<template>
  <div id="app" class="min-h-screen bg-gray-50">
    <!-- Loading state -->
    <div v-if="!authStore.isInitialized" class="flex items-center justify-center min-h-screen">
      <div class="text-center">
        <div class="animate-spin rounded-full h-12 w-12 border-b-2 border-primary-600 mx-auto"></div>
        <p class="mt-4 text-gray-600">Loading...</p>
      </div>
    </div>

    <!-- Authenticated layout with sidebar -->
    <div v-else-if="authStore.isInitialized && authStore.isAuthenticated && !isLoginRoute" class="flex h-screen">
      <!-- Sidebar -->
      <div class="w-64 bg-white shadow-lg">
        <div class="flex flex-col h-full">
          <div class="flex items-center justify-center h-16 px-4 bg-primary-600">
            <h1 class="text-xl font-bold text-white">Leave Management</h1>
          </div>
          
          <nav class="flex-1 px-4 py-6 space-y-2">
            <router-link
              v-for="item in navigation"
              :key="item.name"
              :to="item.href"
              :class="[
                item.current ? 'bg-primary-50 text-primary-600' : 'text-gray-700 hover:bg-gray-50',
                'group flex items-center px-2 py-2 text-sm font-medium rounded-md'
              ]"
            >
              <component 
                :is="item.icon" 
                :class="[
                  item.current ? 'text-primary-600' : 'text-gray-400 group-hover:text-gray-500',
                  'mr-3 h-5 w-5'
                ]" 
              />
              {{ item.name }}
            </router-link>
          </nav>
          
          <div class="p-4 border-t">
            <div class="flex items-center">
              <!-- User Avatar with error handling -->
              <div v-if="authStore.user?.avatar && !avatarError" class="w-8 h-8 rounded-full overflow-hidden">
                <img 
                  class="w-full h-full object-cover" 
                  :src="authStore.user.avatar" 
                  :alt="authStore.user?.name"
                  @error="avatarError = true"
                >
              </div>
              <!-- Fallback: User Initials (shown when no avatar or avatar fails to load) -->
              <div v-else class="w-8 h-8 rounded-full bg-primary-600 flex items-center justify-center">
                <span class="text-xs font-medium text-white">
                  {{ getUserInitials(authStore.user?.name) }}
                </span>
              </div>
              <div class="ml-3">
                <p class="text-sm font-medium text-gray-700">{{ authStore.user?.name }}</p>
                <p class="text-xs text-gray-500 capitalize">{{ authStore.user?.role }}</p>
              </div>
            </div>
            <button
              @click="logout"
              class="mt-3 w-full text-left px-2 py-1 text-sm text-gray-700 hover:bg-gray-50 rounded"
            >
              Sign Out
            </button>
          </div>
        </div>
      </div>

      <!-- Main content -->
      <div class="flex-1 overflow-auto">
        <main class="p-6">
          <router-view />
        </main>
      </div>
    </div>

    <!-- Unauthenticated layout (login page, etc.) -->
    <div v-else-if="authStore.isInitialized">
      <router-view />
    </div>
  </div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { useAuthStore } from '../stores/auth';
import {
  HomeIcon,
  DocumentTextIcon,
  PlusIcon,
  ClockIcon,
  ChartBarIcon,
  UserIcon
} from '@heroicons/vue/24/outline';

const route = useRoute();
const router = useRouter();
const authStore = useAuthStore();

// Track if avatar image has failed to load
const avatarError = ref(false);

const navigationItems = [
  { name: 'Dashboard', href: '/dashboard', icon: HomeIcon },
  { name: 'My Requests', href: '/leave-requests', icon: DocumentTextIcon },
  { name: 'New Request', href: '/leave-requests/create', icon: PlusIcon },
];

const managerItems = [
  { name: 'Pending Approvals', href: '/pending-approvals', icon: ClockIcon },
  { name: 'Analytics', href: '/analytics', icon: ChartBarIcon },
];

const profileItems = [
  { name: 'Profile', href: '/profile', icon: UserIcon },
];

// Check if current route is login or other non-authenticated routes
const isLoginRoute = computed(() => {
  return route.path === '/login' || route.name === 'login';
});

const navigation = computed(() => {
  let items = [...navigationItems];
  
  if (authStore.user?.role === 'manager' || authStore.user?.role === 'admin' || authStore.user?.role === 'moderator') {
    items.push(...managerItems);
  }
  
  items.push(...profileItems);
  
  return items.map(item => ({
    ...item,
    current: route.path === item.href
  }));
});

const logout = async () => {
  await authStore.logout();
  router.push('/login');
};

// Helper function to get user initials for avatar fallback
const getUserInitials = (name) => {
  if (!name) return 'U';
  
  const parts = name.trim().split(' ');
  if (parts.length === 1) {
    return parts[0].charAt(0).toUpperCase();
  }
  
  return (parts[0].charAt(0) + parts[parts.length - 1].charAt(0)).toUpperCase();
};

onMounted(async () => {
  await authStore.initAuth();
});
</script>