import { createApp } from 'vue';
import { createRouter, createWebHistory } from 'vue-router';
import { createPinia } from 'pinia';
import '../css/app.css';

import App from './components/App.vue';
import Login from './components/Login.vue';
import Dashboard from './components/Dashboard.vue';
import LeaveRequests from './components/LeaveRequests.vue';
import CreateLeaveRequest from './components/CreateLeaveRequest.vue';
import PendingApprovals from './components/PendingApprovals.vue';
import Analytics from './components/Analytics.vue';
import Profile from './components/Profile.vue';

import { useAuthStore } from './stores/auth';

const routes = [
    { path: '/', redirect: '/dashboard' },
    { path: '/login', name: 'login', component: Login },
    { 
        path: '/auth/callback', 
        name: 'auth-callback', 
        component: {
            template: '<div>Processing authentication...</div>',
            async created() {
                const token = this.$route.query.token;
                const error = this.$route.query.error;
                
                if (error) {
                    alert('Google authentication failed. Please try again.');
                    this.$router.push('/login');
                    return;
                }
                
                if (token) {
                    // Store the token correctly (consistent with auth store)
                    localStorage.setItem('auth_token', token);
                    
                    // Set up axios headers
                    const { default: axios } = await import('./utils/axios.js');
                    axios.defaults.headers.common['Authorization'] = `Bearer ${token}`;
                    
                    // Redirect to dashboard and let the auth store initialize naturally
                    this.$router.push('/dashboard');
                } else {
                    this.$router.push('/login');
                }
            }
        }
    },
    { 
        path: '/dashboard', 
        name: 'dashboard', 
        component: Dashboard,
        meta: { requiresAuth: true }
    },
    { 
        path: '/leave-requests', 
        name: 'leave-requests', 
        component: LeaveRequests,
        meta: { requiresAuth: true }
    },
    { 
        path: '/leave-requests/create', 
        name: 'create-leave-request', 
        component: CreateLeaveRequest,
        meta: { requiresAuth: true }
    },
    { 
        path: '/pending-approvals', 
        name: 'pending-approvals', 
        component: PendingApprovals,
        meta: { requiresAuth: true, requiresManager: true }
    },
    { 
        path: '/analytics', 
        name: 'analytics', 
        component: Analytics,
        meta: { requiresAuth: true, requiresManager: true }
    },
    { 
        path: '/profile', 
        name: 'profile', 
        component: Profile,
        meta: { requiresAuth: true }
    }
];

const router = createRouter({
    history: createWebHistory(),
    routes
});

router.beforeEach(async (to, from, next) => {
    const authStore = useAuthStore();
    
    // Special case: don't intercept OAuth routes
    if (to.path.startsWith('/auth/')) {
        next();
        return;
    }
    
    if (to.meta.requiresAuth && !authStore.isAuthenticated) {
        next('/login');
        return;
    }
    
    if (to.meta.requiresManager && !authStore.user?.can_approve_leaves) {
        next('/dashboard');
        return;
    }
    
    if (to.name === 'login' && authStore.isAuthenticated) {
        next('/dashboard');
        return;
    }
    
    next();
});

const app = createApp(App);
const pinia = createPinia();

app.use(router);
app.use(pinia);

app.mount('#app');