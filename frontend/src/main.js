import { createApp } from 'vue'
import { createRouter, createWebHashHistory } from 'vue-router'
import App from './App.vue'
import './style.css'
import Home from './views/Home.vue'
import Files from './views/Files.vue'
import Chat from './views/Chat.vue'
import Exam from './views/Exam.vue'
import Admin from './views/Admin.vue'
import Buy from './views/Buy.vue'
import Usage from './views/Usage.vue'
import Login from './views/Login.vue'
import Register from './views/Register.vue'
import NotFound from './views/NotFound.vue'
import { state } from './store'

const router = createRouter({
  history: createWebHashHistory(),
  routes: [
    { path: '/', component: Home },
    { path: '/files', component: Files },
    { path: '/chat', component: Chat },
    { path: '/exam', component: Exam },
    { path: '/admin', component: Admin },
    { path: '/usage', component: Usage },
    { path: '/buy', component: Buy },
    { path: '/login', component: Login, meta: { bare: true, guest: true } },
    { path: '/register', component: Register, meta: { bare: true, guest: true } },
    { path: '/:pathMatch(.*)*', component: NotFound, meta: { bare: true } },
  ],
})

// لو مفيش token ودخل صفحة محمية يروح للـ login
router.beforeEach(to => {
  if (!to.meta.bare && !state.token) return '/login'
  if (to.meta.guest && state.token) return '/'
  if (state.isAdmin && !to.meta.bare && !to.path.startsWith('/admin')) return '/admin'
})
createApp(App).use(router).mount('#app')
