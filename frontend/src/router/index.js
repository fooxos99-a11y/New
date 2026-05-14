import Vue from 'vue';
import Router from 'vue-router';
import HomeView from '../views/HomeView.vue';
import LoginView from '../views/LoginView.vue';
import DashboardView from '../views/DashboardView.vue';
import AdminAssessmentView from '../views/AdminAssessmentView.vue';
import AdminFinalExamView from '../views/AdminFinalExamView.vue';
import AdminPeopleView from '../views/AdminPeopleView.vue';
import AdminCommunicationsView from '../views/AdminCommunicationsView.vue';
import AdminResultsView from '../views/AdminResultsView.vue';
import CourseView from '../views/CourseView.vue';
import FinalExamView from '../views/FinalExamView.vue';
import TasksView from '../views/TasksView.vue';
import StudentView from '../views/StudentView.vue';
import TraineeView from '../views/TraineeView.vue';
import ReciterView from '../views/ReciterView.vue';
import NotFoundView from '../views/NotFoundView.vue';
import store from '../store';

Vue.use(Router);

const router = new Router({
  mode: 'history',
  routes: [
    {
      path: '/',
      name: 'home',
      component: HomeView,
    },
    {
      path: '/login',
      name: 'login',
      component: LoginView,
      meta: { guestOnly: true },
    },
    {
      path: '/dashboard',
      name: 'dashboard',
      component: DashboardView,
      meta: { requiresAuth: true },
    },
    {
      path: '/courses',
      name: 'courses',
      component: CourseView,
      meta: { requiresAuth: true },
    },
    {
      path: '/tasks',
      name: 'tasks',
      component: TasksView,
      meta: { requiresAuth: true },
    },
    {
      path: '/student',
      name: 'student',
      component: StudentView,
      meta: { requiresAuth: true },
    },
    {
      path: '/trainee',
      name: 'trainee',
      component: TraineeView,
      meta: { requiresAuth: true },
    },
    {
      path: '/reciter',
      name: 'reciter',
      component: ReciterView,
      meta: { requiresAuth: true },
    },
    {
      path: '/final-exam',
      name: 'final-exam',
      component: FinalExamView,
      meta: { requiresAuth: true },
    },
    {
      path: '/admin/assessments/:assessmentType',
      name: 'admin-assessment',
      component: AdminAssessmentView,
      meta: { requiresAuth: true },
    },
    {
      path: '/admin/final-exam',
      name: 'admin-final-exam',
      component: AdminFinalExamView,
      meta: { requiresAuth: true },
    },
    {
      path: '/admin/people',
      name: 'admin-people',
      component: AdminPeopleView,
      meta: { requiresAuth: true },
    },
    {
      path: '/admin/communications',
      name: 'admin-communications',
      component: AdminCommunicationsView,
      meta: { requiresAuth: true },
    },
    {
      path: '/admin/results',
      name: 'admin-results',
      component: AdminResultsView,
      meta: { requiresAuth: true },
    },
    {
      path: '*',
      name: 'not-found',
      component: NotFoundView,
    },
  ],
});

router.beforeEach(async (to, from, next) => {
  if (!store.state.authChecked) {
    await store.dispatch('bootstrapAuth');
  }

  if (to.name === 'login' && !store.getters.isAuthenticated) {
    next({ name: 'home', query: { ...to.query, login: '1' } });
    return;
  }

  if (to.matched.some((record) => record.meta.requiresAuth) && !store.getters.isAuthenticated) {
    next({ name: 'home', query: { login: '1' } });
    return;
  }

  if (to.matched.some((record) => record.meta.guestOnly) && store.getters.isAuthenticated) {
    next({ name: 'home' });
    return;
  }

  next();
});

export default router;